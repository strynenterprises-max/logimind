<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\Organization;
use App\Models\SafetyIncident;
use App\Models\TransitException;
use App\Models\Truck;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class OperationsDashboardService
{
    /**
     * @var array<string, array{label: string, statuses: list<string>}>
     */
    private const PIPELINE_STAGES = [
        'planning' => [
            'label' => 'Planning',
            'statuses' => [
                Load::STATUS_DRAFT,
                Load::STATUS_QUOTED,
                Load::STATUS_BOOKED,
                Load::STATUS_PLANNED,
            ],
        ],
        'assigned' => [
            'label' => 'Assigned',
            'statuses' => [
                Load::STATUS_ASSIGNED,
                Load::STATUS_DISPATCHED,
            ],
        ],
        'in_motion' => [
            'label' => 'In motion',
            'statuses' => [
                Load::STATUS_EN_ROUTE_TO_PICKUP,
                Load::STATUS_AT_PICKUP,
                Load::STATUS_LOADED,
                Load::STATUS_IN_TRANSIT,
                Load::STATUS_AT_DELIVERY,
            ],
        ],
        'closing' => [
            'label' => 'Closing',
            'statuses' => [
                Load::STATUS_DELIVERED,
                Load::STATUS_POD_PENDING,
                Load::STATUS_POD_RECEIVED,
                Load::STATUS_POD_VERIFIED,
                Load::STATUS_READY_TO_INVOICE,
                Load::STATUS_INVOICED,
            ],
        ],
        'exception' => [
            'label' => 'Exception',
            'statuses' => [
                Load::STATUS_EXCEPTION,
            ],
        ],
    ];

    /**
     * Assemble the operations command center payload for the authenticated user.
     *
     * @return array{
     *     greeting: string,
     *     operator: array{name: string, first_name: string, role: string},
     *     workspace: array{name: string, mode: string},
     *     as_of: Carbon,
     *     is_super_admin: bool,
     *     kpis: list<array{key: string, label: string, display: string, hint: string, href: string|null, tone: string}>,
     *     volume: list<array{label: string, count: int}>,
     *     pipeline: list<array{key: string, label: string, count: int, share: int}>,
     *     live_loads: list<array<string, mixed>>,
     *     exceptions: list<array<string, mixed>>,
     *     attention: list<array{label: string, count: int, href: string, detail: string}>,
     *     fleet: array<string, mixed>,
     *     receivables: array<string, mixed>,
     *     activity: list<array<string, mixed>>,
     *     organizations: Collection
     * }
     */
    public function forUser(User $user): array
    {
        $user->loadMissing('roles', 'organization');

        $isSuperAdmin = (bool) $user->is_super_admin;
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        $workspaceName = app()->bound('current_tenant')
            ? app('current_tenant')->name
            : ($isSuperAdmin ? 'Platform overview' : ($user->organization?->name ?? 'Workspace'));

        $statusCounts = $this->loadStatusCounts();
        $activeLoadCount = (int) collect($statusCounts)->sum();
        $inMotionCount = $this->sumStatuses($statusCounts, self::PIPELINE_STAGES['in_motion']['statuses']);
        $exceptionLoadCount = $this->sumStatuses($statusCounts, self::PIPELINE_STAGES['exception']['statuses']);

        $openExceptionCount = TransitException::query()
            ->whereIn('status', [TransitException::STATUS_OPEN, TransitException::STATUS_IN_PROGRESS])
            ->count();

        $openReceivables = Invoice::query()
            ->whereNotIn('status', [Invoice::STATUS_PAID, Invoice::STATUS_VOID])
            ->where('balance_due', '>', 0);

        $openAr = (float) (clone $openReceivables)->sum('balance_due');
        $overdueInvoices = (clone $openReceivables)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString());
        $overdueCount = (clone $overdueInvoices)->count();
        $overdueBalance = (float) (clone $overdueInvoices)->sum('balance_due');

        $dueSoonCount = (clone $openReceivables)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', now()->toDateString())
            ->whereDate('due_date', '<=', now()->addDays(7)->toDateString())
            ->count();

        $trucks = Truck::query()
            ->selectRaw('status, COUNT(*) as total')
            ->where('status', '!=', 'retired')
            ->groupBy('status')
            ->pluck('total', 'status');

        $trucksTotal = (int) $trucks->sum();
        $trucksAvailable = (int) $trucks->get('available', 0);
        $trucksOos = (int) $trucks->get('out_of_service', 0);
        $trucksWorking = (int) $trucks->get('assigned', 0) + (int) $trucks->get('in_service', 0);
        $utilization = $trucksTotal > 0 ? (int) round(($trucksWorking / $trucksTotal) * 100) : 0;

        $driversActive = Driver::query()->where('status', 'active')->count();
        $openWorkOrders = WorkOrder::query()
            ->whereIn('status', [
                WorkOrder::STATUS_OPEN,
                WorkOrder::STATUS_IN_PROGRESS,
                WorkOrder::STATUS_WAITING_FOR_PARTS,
            ])
            ->count();
        $openIncidents = SafetyIncident::query()
            ->whereIn('status', [SafetyIncident::STATUS_OPEN, SafetyIncident::STATUS_UNDER_INVESTIGATION])
            ->count();
        $expiringCdls = Driver::query()
            ->where('status', 'active')
            ->whereNotNull('cdl_expiration_date')
            ->whereDate('cdl_expiration_date', '<=', now()->addDays(30)->toDateString())
            ->count();

        $pipeline = $this->buildPipeline($statusCounts, $activeLoadCount);
        $attention = $this->buildAttention(
            $openExceptionCount,
            $overdueCount,
            $overdueBalance,
            $trucksOos,
            $openWorkOrders,
            $openIncidents,
            $expiringCdls,
        );

        return [
            'greeting' => $greeting,
            'operator' => [
                'name' => $user->name,
                'first_name' => $user->first_name ?: Str::of($user->name)->before(' ')->toString(),
                'role' => $isSuperAdmin
                    ? 'Platform administrator'
                    : ($user->roles->first()?->name ?? 'Operator'),
            ],
            'workspace' => [
                'name' => $workspaceName,
                'mode' => $isSuperAdmin && ! session()->has('break_glass_organization_id') ? 'platform' : 'tenant',
            ],
            'as_of' => now(),
            'is_super_admin' => $isSuperAdmin,
            'kpis' => [
                [
                    'key' => 'active_loads',
                    'label' => 'Active loads',
                    'display' => number_format($activeLoadCount),
                    'hint' => 'Open across the lifecycle',
                    'href' => route('loads.index'),
                    'tone' => 'default',
                ],
                [
                    'key' => 'in_motion',
                    'label' => 'In motion',
                    'display' => number_format($inMotionCount),
                    'hint' => 'Pickup through delivery',
                    'href' => route('dispatch.map'),
                    'tone' => 'default',
                ],
                [
                    'key' => 'open_ar',
                    'label' => 'Open A/R',
                    'display' => $this->money($openAr),
                    'hint' => $overdueCount > 0
                        ? $overdueCount.' overdue · '.$this->money($overdueBalance)
                        : 'No overdue balances',
                    'href' => route('invoices.index'),
                    'tone' => $overdueCount > 0 ? 'attention' : 'default',
                ],
                [
                    'key' => 'exceptions',
                    'label' => 'Exceptions',
                    'display' => number_format($openExceptionCount + $exceptionLoadCount),
                    'hint' => $openExceptionCount > 0 ? 'Requires dispatcher review' : 'Network is clear',
                    'href' => route('dispatch.exceptions.index'),
                    'tone' => ($openExceptionCount + $exceptionLoadCount) > 0 ? 'attention' : 'default',
                ],
            ],
            'volume' => $this->weeklyVolume(),
            'pipeline' => $pipeline,
            'live_loads' => $this->liveLoads(),
            'exceptions' => $this->openExceptions(),
            'attention' => $attention,
            'fleet' => [
                'trucks_total' => $trucksTotal,
                'trucks_available' => $trucksAvailable,
                'trucks_working' => $trucksWorking,
                'trucks_oos' => $trucksOos,
                'drivers_active' => $driversActive,
                'utilization_pct' => $utilization,
                'open_work_orders' => $openWorkOrders,
                'status_mix' => $trucks
                    ->map(fn ($count, $status) => [
                        'status' => $this->labelStatus((string) $status),
                        'count' => (int) $count,
                        'share' => $trucksTotal > 0 ? (int) round(((int) $count / $trucksTotal) * 100) : 0,
                    ])
                    ->values()
                    ->all(),
            ],
            'receivables' => [
                'open_balance' => $openAr,
                'overdue_count' => $overdueCount,
                'overdue_balance' => $overdueBalance,
                'due_soon_count' => $dueSoonCount,
            ],
            'activity' => $this->recentActivity($user, $isSuperAdmin),
            'organizations' => $isSuperAdmin
                ? Organization::query()->withCount('users')->latest()->take(8)->get()
                : collect(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function loadStatusCounts(): array
    {
        return Load::query()
            ->selectRaw('status, COUNT(*) as total')
            ->whereNotIn('status', [Load::STATUS_PAID, Load::STATUS_CANCELLED])
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    /**
     * @param  array<string, int>  $counts
     * @param  list<string>  $statuses
     */
    private function sumStatuses(array $counts, array $statuses): int
    {
        return (int) collect($statuses)->sum(fn (string $status) => $counts[$status] ?? 0);
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array{key: string, label: string, count: int, share: int}>
     */
    private function buildPipeline(array $counts, int $activeLoadCount): array
    {
        return collect(self::PIPELINE_STAGES)
            ->map(function (array $stage, string $key) use ($counts, $activeLoadCount) {
                $count = $this->sumStatuses($counts, $stage['statuses']);

                return [
                    'key' => $key,
                    'label' => $stage['label'],
                    'count' => $count,
                    'share' => $activeLoadCount > 0 ? (int) round(($count / $activeLoadCount) * 100) : 0,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{label: string, count: int}>
     */
    private function weeklyVolume(): array
    {
        $start = now()->subDays(6)->startOfDay();

        $raw = Load::query()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->where('created_at', '>=', $start)
            ->groupBy('day')
            ->get()
            ->mapWithKeys(fn ($row) => [
                Carbon::parse($row->day)->toDateString() => (int) $row->total,
            ]);

        return collect(range(0, 6))
            ->map(function (int $offset) use ($start, $raw) {
                $day = $start->copy()->addDays($offset);

                return [
                    'label' => $day->format('D'),
                    'count' => (int) $raw->get($day->toDateString(), 0),
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function liveLoads(): array
    {
        return Load::query()
            ->with(['customer', 'driver', 'stops'])
            ->whereNotIn('status', [Load::STATUS_PAID, Load::STATUS_CANCELLED])
            ->latest('updated_at')
            ->take(8)
            ->get()
            ->map(function (Load $load) {
                $pickup = $load->stops->firstWhere('stop_type', 'pickup') ?? $load->stops->sortBy('stop_sequence')->first();
                $delivery = $load->stops->where('stop_type', 'delivery')->sortByDesc('stop_sequence')->first();

                return [
                    'id' => $load->id,
                    'number' => $load->load_number,
                    'customer' => $load->customer?->name ?? 'Unassigned customer',
                    'origin' => $pickup ? trim($pickup->city.', '.$pickup->state, ', ') : '—',
                    'destination' => $delivery ? trim($delivery->city.', '.$delivery->state, ', ') : '—',
                    'status' => $this->labelStatus($load->status),
                    'status_key' => $load->status,
                    'driver' => $load->driver
                        ? trim($load->driver->first_name.' '.$load->driver->last_name)
                        : null,
                    'rate' => $this->money((float) $load->total_rate),
                    'href' => route('loads.show', $load),
                    'tone' => $load->status === Load::STATUS_EXCEPTION ? 'attention' : 'default',
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function openExceptions(): array
    {
        return TransitException::query()
            ->with('freightLoad')
            ->whereIn('status', [TransitException::STATUS_OPEN, TransitException::STATUS_IN_PROGRESS])
            ->latest()
            ->take(6)
            ->get()
            ->map(function (TransitException $exception) {
                $load = $exception->freightLoad;

                return [
                    'id' => $exception->id,
                    'type' => $this->labelStatus($exception->exception_type),
                    'severity' => $this->labelStatus($exception->severity),
                    'severity_key' => $exception->severity,
                    'description' => Str::limit($exception->description ?: 'Transit exception', 72),
                    'delay' => $exception->estimated_delay_minutes
                        ? $exception->estimated_delay_minutes.' min delay'
                        : null,
                    'load_number' => $load?->load_number,
                    'href' => $load ? route('loads.show', $load) : route('dispatch.exceptions.index'),
                    'when' => optional($exception->created_at)->diffForHumans(),
                ];
            })
            ->all();
    }

    /**
     * @return list<array{label: string, count: int, href: string, detail: string}>
     */
    private function buildAttention(
        int $openExceptionCount,
        int $overdueCount,
        float $overdueBalance,
        int $trucksOos,
        int $openWorkOrders,
        int $openIncidents,
        int $expiringCdls,
    ): array {
        return collect([
            [
                'label' => 'Open exceptions',
                'count' => $openExceptionCount,
                'href' => route('dispatch.exceptions.index'),
                'detail' => 'Delays, breakdowns, missed appointments',
            ],
            [
                'label' => 'Overdue invoices',
                'count' => $overdueCount,
                'href' => route('invoices.index'),
                'detail' => $overdueCount > 0 ? $this->money($overdueBalance).' past due' : 'All current',
            ],
            [
                'label' => 'Out of service',
                'count' => $trucksOos,
                'href' => route('fleet.index'),
                'detail' => 'Assets locked from dispatch',
            ],
            [
                'label' => 'Open work orders',
                'count' => $openWorkOrders,
                'href' => route('maintenance.work_orders.index'),
                'detail' => 'Shop and roadside repairs',
            ],
            [
                'label' => 'Safety incidents',
                'count' => $openIncidents,
                'href' => route('safety.index'),
                'detail' => 'Open or under investigation',
            ],
            [
                'label' => 'CDLs expiring',
                'count' => $expiringCdls,
                'href' => route('drivers.index'),
                'detail' => 'Within the next 30 days',
            ],
        ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentActivity(User $user, bool $isSuperAdmin): array
    {
        $tenantId = app()->bound('current_tenant_id') ? app('current_tenant_id') : $user->organization_id;

        return AuditLog::query()
            ->with('actor')
            ->when(! $isSuperAdmin, fn ($query) => $query->where('organization_id', $tenantId))
            ->latest('created_at')
            ->take(8)
            ->get()
            ->map(function (AuditLog $log) {
                $flags = is_array($log->flags) ? $log->flags : [];

                return [
                    'action' => $this->labelStatus((string) $log->action),
                    'actor' => $log->actor?->name ?? 'System',
                    'ip' => $log->ip_address,
                    'when' => optional($log->created_at)->diffForHumans(),
                    'is_alert' => (bool) ($flags['is_security_alert'] ?? false),
                ];
            })
            ->all();
    }

    private function labelStatus(string $value): string
    {
        return Str::of($value)->replace(['_', '.'], ' ')->title()->toString();
    }

    private function money(float $amount): string
    {
        return '$'.number_format($amount, 2);
    }
}
