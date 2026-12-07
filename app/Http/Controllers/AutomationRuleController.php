<?php

namespace App\Http\Controllers;

use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Services\AuditService;
use App\Services\EnterpriseAutomationEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AutomationRuleController extends Controller
{
    public function __construct(
        protected EnterpriseAutomationEngine $automationEngine,
        protected AuditService $auditService
    ) {}

    /**
     * AUT-01 & SCR-160: Visual Automation Rule Builder & Rules Registry.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = AutomationRule::with('creator')->latest();

        if ($trigger = $request->input('trigger_event')) {
            $query->where('trigger_event', $trigger);
        }

        $rules = $query->paginate(10, ['*'], 'rules_page');

        $recentLogs = AutomationLog::with('rule')
            ->latest('created_at')
            ->paginate(15, ['*'], 'logs_page');

        $metrics = [
            'total_rules' => AutomationRule::count(),
            'active_rules' => AutomationRule::where('is_active', true)->count(),
            'total_executions' => AutomationRule::sum('execution_count'),
            'successful_logs' => AutomationLog::where('execution_status', AutomationLog::STATUS_SUCCESS)->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'rules' => $rules,
                'recent_logs' => $recentLogs,
                'metrics' => $metrics,
            ]);
        }

        return view('admin.automation.index', compact('rules', 'recentLogs', 'metrics'));
    }

    /**
     * Create automation rule form.
     */
    public function create(): View
    {
        return view('admin.automation.create');
    }

    /**
     * AUT-01: Store new automation rule.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'trigger_event' => ['required', 'string', 'max:100'],
            'conditions' => ['nullable', 'array'],
            'conditions.*.field' => ['required_with:conditions', 'string'],
            'conditions.*.operator' => ['required_with:conditions', 'string', 'in:=,!=,>,>=,<,<=,contains,in'],
            'conditions.*.value' => ['nullable'],
            'actions' => ['required', 'array', 'min:1'],
            'actions.*.action_type' => ['required', 'string', 'in:auto_generate_invoice,send_webhook,update_load_status,flag_equipment_maintenance'],
            'actions.*.payload' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $rule = AutomationRule::create([
            'organization_id' => auth()->user()->organization_id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'trigger_event' => $validated['trigger_event'],
            'conditions' => $validated['conditions'] ?? [],
            'actions' => $validated['actions'],
            'is_active' => $request->boolean('is_active', true),
            'created_by' => auth()->id(),
        ]);

        $this->auditService->log(
            action: 'automation.rule_created',
            auditableType: AutomationRule::class,
            auditableId: $rule->id,
            oldValues: null,
            newValues: ['name' => $rule->name, 'trigger_event' => $rule->trigger_event]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Automation rule created successfully.',
                'rule' => $rule,
            ], 201);
        }

        return redirect()->route('admin.automation.index')->with('success', "Automation rule [{$rule->name}] created.");
    }

    /**
     * View automation rule and execution logs.
     */
    public function show(Request $request, AutomationRule $rule): View|JsonResponse
    {
        $this->authorizeTenantAccess($rule);

        $rule->load('creator');
        $logs = $rule->logs()->latest('created_at')->paginate(20);

        if ($request->wantsJson()) {
            return response()->json([
                'rule' => $rule,
                'logs' => $logs,
            ]);
        }

        return view('admin.automation.show', compact('rule', 'logs'));
    }

    /**
     * Toggle rule active status.
     */
    public function toggle(Request $request, AutomationRule $rule): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($rule);

        $rule->update(['is_active' => ! $rule->is_active]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Rule status changed to '.($rule->is_active ? 'active' : 'inactive'),
                'is_active' => $rule->is_active,
            ]);
        }

        return back()->with('success', "Rule [{$rule->name}] is now ".($rule->is_active ? 'active' : 'inactive').'.');
    }

    /**
     * Delete automation rule.
     */
    public function destroy(Request $request, AutomationRule $rule): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($rule);

        $rule->delete();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Rule deleted successfully.']);
        }

        return redirect()->route('admin.automation.index')->with('success', "Rule [{$rule->name}] deleted.");
    }

    /**
     * Test trigger an automation rule on demand.
     */
    public function testTrigger(Request $request, AutomationRule $rule): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($rule);

        $testPayload = $request->input('payload', ['test_mode' => true]);

        $output = $this->automationEngine->evaluateAndExecute(
            organizationId: $rule->organization_id,
            triggerEvent: $rule->trigger_event,
            payload: $testPayload
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Rule test evaluation complete.',
                'result' => $output,
            ]);
        }

        return back()->with('success', "Automation rule evaluated. Rules evaluated: {$output['rules_evaluated']}. Total time: {$output['total_time_ms']} ms.");
    }

    protected function authorizeTenantAccess(AutomationRule $rule): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $rule->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
