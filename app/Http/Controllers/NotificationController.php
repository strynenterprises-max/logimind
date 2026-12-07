<?php

namespace App\Http\Controllers;

use App\Models\AiRecommendation;
use App\Models\AuditLog;
use App\Models\OcrExtraction;
use App\Models\TransitException;
use App\Models\Truck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class NotificationController extends Controller
{
    /**
     * Return tenant-scoped (or platform-wide for SuperAdmin) live operational notifications.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);
        $orgId = $isSuperAdmin ? null : $user?->organization_id;

        $clearedAtRaw = session('notifications_cleared_at');
        $clearedAt = $clearedAtRaw ? Carbon::parse($clearedAtRaw) : null;

        $items = [];

        // 1. Open Transit Exceptions
        $exceptions = TransitException::with('load')
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->where('status', 'open')
            ->latest()
            ->take(5)
            ->get();

        foreach ($exceptions as $exc) {
            $items[] = [
                'id' => 'exc-'.$exc->id,
                'category' => 'alerts',
                'severity' => 'danger',
                'icon' => 'fa-triangle-exclamation',
                'title' => 'Transit Exception: '.ucwords(str_replace('_', ' ', (string) $exc->exception_type)),
                'message' => 'Load '.($exc->load?->load_number ?? 'N/A').' requires dispatch attention.',
                'url' => $exc->load_id ? route('loads.show', $exc->load_id) : route('dispatch.board'),
                'time' => $exc->created_at?->diffForHumans() ?? 'Just now',
                'timestamp' => $exc->created_at?->timestamp ?? time(),
                'unread' => ! $clearedAt || ($exc->created_at && $exc->created_at->greaterThan($clearedAt)),
            ];
        }

        // 2. Pending AI Approvals & Low-Confidence OCR (for authorized users / SuperAdmin)
        if ($isSuperAdmin || $user?->hasPermission('ai.action.approve') || $user?->hasPermission('documents.pod.verify')) {
            $pendingRecs = AiRecommendation::with('load')
                ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
                ->where('status', AiRecommendation::STATUS_PENDING)
                ->latest()
                ->take(4)
                ->get();

            foreach ($pendingRecs as $rec) {
                $items[] = [
                    'id' => 'rec-'.$rec->id,
                    'category' => 'ai',
                    'severity' => 'info',
                    'icon' => 'fa-robot',
                    'title' => 'AI Approval Required',
                    'message' => $rec->summary ?? ('Action recommended for load '.($rec->load?->load_number ?? 'pipeline')),
                    'url' => route('ai.review_queue'),
                    'time' => $rec->created_at?->diffForHumans() ?? 'Recently',
                    'timestamp' => $rec->created_at?->timestamp ?? time(),
                    'unread' => ! $clearedAt || ($rec->created_at && $rec->created_at->greaterThan($clearedAt)),
                ];
            }

            $pendingOcrCount = OcrExtraction::when($orgId, fn ($q) => $q->where('organization_id', $orgId))
                ->where('review_status', OcrExtraction::STATUS_PENDING)
                ->count();

            if ($pendingOcrCount > 0) {
                $items[] = [
                    'id' => 'ocr-pending-summary',
                    'category' => 'ai',
                    'severity' => 'warning',
                    'icon' => 'fa-file-shield',
                    'title' => "{$pendingOcrCount} OCR Document(s) Pending Review",
                    'message' => 'Low-confidence POD / Rate Con extractions awaiting human verification.',
                    'url' => route('ai.review_queue'),
                    'time' => 'Active Queue',
                    'timestamp' => now()->timestamp - 60,
                    'unread' => ! $clearedAt,
                ];
            }
        }

        // 3. Fleet DOT Inspection / Registration Alerts (within 30 days or expired)
        if ($isSuperAdmin || $user?->hasPermission('fleet.truck.view')) {
            $expiringTrucksCount = Truck::when($orgId, fn ($q) => $q->where('organization_id', $orgId))
                ->where('status', '!=', 'retired')
                ->where(function ($q) {
                    $threshold = now()->addDays(30)->endOfDay();
                    $q->whereNull('annual_inspection_expiration_date')
                        ->orWhere('annual_inspection_expiration_date', '<=', $threshold);
                })
                ->count();

            if ($expiringTrucksCount > 0) {
                $items[] = [
                    'id' => 'fleet-compliance-alert',
                    'category' => 'alerts',
                    'severity' => 'warning',
                    'icon' => 'fa-truck-front',
                    'title' => "{$expiringTrucksCount} Power Unit Compliance Alert(s)",
                    'message' => 'Trucks have missing, expired, or upcoming (<30d) DOT annual inspections.',
                    'url' => route('fleet.index'),
                    'time' => 'Fleet Monitor',
                    'timestamp' => now()->timestamp - 120,
                    'unread' => ! $clearedAt,
                ];
            }
        }

        // 4. Recent Security / Audit Events (for SuperAdmin or audit viewers)
        if ($isSuperAdmin || $user?->hasPermission('audit.log.view')) {
            $recentAudits = AuditLog::with('actor')
                ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
                ->latest('created_at')
                ->take(4)
                ->get();

            foreach ($recentAudits as $log) {
                $isAlert = (bool) ($log->flags['is_security_alert'] ?? false);
                $items[] = [
                    'id' => 'audit-'.$log->id,
                    'category' => 'system',
                    'severity' => $isAlert ? 'danger' : 'neutral',
                    'icon' => $isAlert ? 'fa-shield-exclamation' : 'fa-clock-rotate-left',
                    'title' => ($isAlert ? 'Security Event: ' : 'Audit: ').$log->action,
                    'message' => ($log->actor?->name ?? 'System').' performed '.$log->action,
                    'url' => $isSuperAdmin ? route('superadmin.audit_logs') : route('settings.audit_logs'),
                    'time' => $log->created_at?->diffForHumans() ?? 'Recently',
                    'timestamp' => $log->created_at?->timestamp ?? time(),
                    'unread' => ! $clearedAt || ($log->created_at && $log->created_at->greaterThan($clearedAt)),
                ];
            }
        }

        usort($items, fn (array $a, array $b) => $b['timestamp'] <=> $a['timestamp']);
        $items = array_slice($items, 0, 15);
        $unreadCount = collect($items)->where('unread', true)->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $items,
        ]);
    }

    /**
     * Mark all current notifications as read in the user's session.
     */
    public function markAllRead(): JsonResponse
    {
        session(['notifications_cleared_at' => now()->toIso8601String()]);

        return response()->json([
            'status' => 'ok',
            'unread_count' => 0,
        ]);
    }
}
