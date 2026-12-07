<?php

use App\Http\Controllers\AiAgentController;
use App\Http\Controllers\AiCommandCenterController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AutomationRuleController;
use App\Http\Controllers\BrokerPortalController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\DriverMobileController;
use App\Http\Controllers\EdiController;
use App\Http\Controllers\EldController;
use App\Http\Controllers\ExecutiveReportController;
use App\Http\Controllers\FleetController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LoadController;
use App\Http\Controllers\LoadStopController;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PodReviewController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SafetyController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShipperPortalController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\SuperAdmin\BreakGlassAuditController;
use App\Http\Controllers\SuperAdmin\TenantOrganizationController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\TransitExceptionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleInspectionController;
use App\Http\Controllers\VoiceCallController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Auth endpoints (20 req/min limit)
    Route::prefix('auth')->middleware('throttle:20,1')->group(function (): void {
        Route::post('/login', [AuthController::class, 'apiLogin'])->name('api.auth.login');
        Route::post('/mfa-verify', [AuthController::class, 'apiVerifyMfa'])->name('api.auth.mfa_verify');
    });

    // Authenticated API Endpoints
    Route::middleware(['auth:sanctum', 'mfa.verified', 'tenant', 'throttle:120,1'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'apiLogout'])->name('api.auth.logout');

        // LOD-01, LOD-02, LOD-03: Loads API
        Route::prefix('loads')->group(function (): void {
            Route::get('/', [LoadController::class, 'index'])->middleware('permission:loads.load.view');
            Route::post('/', [LoadController::class, 'store'])->middleware('permission:loads.load.create');
            Route::get('/{load}', [LoadController::class, 'show'])->middleware('permission:loads.load.view');
            Route::put('/{load}', [LoadController::class, 'update'])->middleware('permission:loads.load.edit');
            Route::delete('/{load}', [LoadController::class, 'destroy'])->middleware('permission:loads.load.delete');
            Route::post('/{load}/status', [LoadController::class, 'updateStatus'])->middleware('permission:loads.status.update');

            // STP-01: Stops
            Route::post('/{load}/stops', [LoadStopController::class, 'store'])->middleware('permission:loads.load.edit');
            Route::put('/{load}/stops/{stop}', [LoadStopController::class, 'update'])->middleware('permission:loads.load.edit');
            Route::delete('/{load}/stops/{stop}', [LoadStopController::class, 'destroy'])->middleware('permission:loads.load.edit');
        });

        // CUS-01: Customers API
        Route::prefix('customers')->group(function (): void {
            Route::get('/', [CustomerController::class, 'index'])->middleware('permission:customers.customer.view');
            Route::post('/', [CustomerController::class, 'store'])->middleware('permission:customers.customer.create');
            Route::get('/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.customer.view');
            Route::put('/{customer}', [CustomerController::class, 'update'])->middleware('permission:customers.customer.edit');
            Route::delete('/{customer}', [CustomerController::class, 'destroy'])->middleware('permission:customers.customer.delete');
            Route::post('/{customer}/contacts', [CustomerController::class, 'storeContact'])->middleware('permission:customers.customer.edit');
            Route::post('/{customer}/locations', [CustomerController::class, 'storeLocation'])->middleware('permission:customers.customer.edit');
            Route::post('/{customer}/rate-agreements', [CustomerController::class, 'storeRateAgreement'])->middleware('permission:customers.customer.edit');
        });

        // DRV-01: Drivers API
        Route::prefix('drivers')->group(function (): void {
            Route::get('/', [DriverController::class, 'index'])->middleware('permission:drivers.driver.view');
            Route::post('/', [DriverController::class, 'store'])->middleware('permission:drivers.driver.create');
            Route::get('/{driver}', [DriverController::class, 'show'])->middleware('permission:drivers.driver.view');
            Route::put('/{driver}', [DriverController::class, 'update'])->middleware('permission:drivers.driver.edit');
            Route::delete('/{driver}', [DriverController::class, 'destroy'])->middleware('permission:drivers.driver.delete');
            Route::post('/{driver}/qualifications', [DriverController::class, 'storeQualification'])->middleware('permission:drivers.driver.edit');
        });

        // TRK-01: Fleet API
        Route::prefix('fleet')->group(function (): void {
            Route::get('/trucks', [FleetController::class, 'index'])->middleware('permission:fleet.truck.view');
            Route::post('/trucks', [FleetController::class, 'truckStore'])->middleware('permission:fleet.truck.create');
            Route::get('/trucks/{truck}', [FleetController::class, 'truckShow'])->middleware('permission:fleet.truck.view');
            Route::put('/trucks/{truck}', [FleetController::class, 'truckUpdate'])->middleware('permission:fleet.truck.edit');
            Route::delete('/trucks/{truck}', [FleetController::class, 'truckDestroy'])->middleware('permission:fleet.truck.delete');

            Route::post('/trailers', [FleetController::class, 'trailerStore'])->middleware('permission:fleet.trailer.create');
            Route::get('/trailers/{trailer}', [FleetController::class, 'trailerShow'])->middleware('permission:fleet.trailer.view');
            Route::put('/trailers/{trailer}', [FleetController::class, 'trailerUpdate'])->middleware('permission:fleet.trailer.edit');
            Route::delete('/trailers/{trailer}', [FleetController::class, 'trailerDestroy'])->middleware('permission:fleet.trailer.delete');
        });

        // DOC-01: Documents API
        Route::prefix('documents')->group(function (): void {
            Route::post('/upload', [DocumentController::class, 'upload'])->middleware('permission:documents.document.upload');
            Route::get('/{document}/signed-url', [DocumentController::class, 'getSignedUrl'])->middleware('permission:documents.document.view');
            Route::post('/{document}/verify-pod', [DocumentController::class, 'verifyPod'])->middleware('permission:documents.pod.verify');
        });

        // Phase 3: Dispatch & Real-Time Tracking APIs
        // DSP-01, DSP-02: Dispatch API
        Route::prefix('dispatch')->group(function (): void {
            Route::get('/board', [DispatchController::class, 'index'])->middleware('permission:dispatch.board.view');
            Route::post('/assign', [DispatchController::class, 'assign'])->middleware('permission:dispatch.assignment.execute');
            Route::post('/{load}/revert', [DispatchController::class, 'revert'])->middleware('permission:dispatch.assignment.execute');
            Route::get('/map-data', [DispatchController::class, 'map'])->middleware('permission:tracking.location.view');
        });

        // TRC-01, TRC-02: Tracking API
        Route::prefix('tracking')->group(function (): void {
            Route::post('/ping', [TrackingController::class, 'ping'])->middleware('permission:tracking.location.update');
            Route::get('/loads/{load}/breadcrumbs', [TrackingController::class, 'breadcrumbs'])->middleware('permission:tracking.location.view');
        });

        // EXC-01: Exceptions API
        Route::prefix('exceptions')->group(function (): void {
            Route::get('/', [TransitExceptionController::class, 'index'])->middleware('permission:dispatch.board.view');
            Route::post('/', [TransitExceptionController::class, 'store'])->middleware('permission:dispatch.assignment.execute');
            Route::post('/{exception}/resolve', [TransitExceptionController::class, 'resolve'])->middleware('permission:dispatch.assignment.execute');
        });

        // Phase 4: Accounting, Invoicing & Payroll APIs
        // INV-01, INV-02, INV-03: Invoices API
        Route::prefix('invoices')->group(function (): void {
            Route::get('/', [InvoiceController::class, 'index'])->middleware('permission:invoices.invoice.view');
            Route::post('/', [InvoiceController::class, 'store'])->middleware('permission:invoices.invoice.create');
            Route::get('/{invoice}', [InvoiceController::class, 'show'])->middleware('permission:invoices.invoice.view');
            Route::put('/{invoice}', [InvoiceController::class, 'update'])->middleware('permission:invoices.invoice.create');
            Route::post('/{invoice}/approve', [InvoiceController::class, 'approve'])->middleware('permission:invoices.invoice.approve');
            Route::post('/{invoice}/send', [InvoiceController::class, 'send'])->middleware('permission:invoices.invoice.send');
            Route::post('/{invoice}/void', [InvoiceController::class, 'void'])->middleware('permission:invoices.invoice.void');
        });

        // PAY-01, PAY-02: Payments API (with Idempotency-Key support)
        Route::prefix('payments')->group(function (): void {
            Route::get('/', [PaymentController::class, 'index'])->middleware('permission:payments.payment.view');
            Route::post('/', [PaymentController::class, 'store'])->middleware('permission:payments.payment.record');
            Route::post('/{payment}/allocate', [PaymentController::class, 'allocate'])->middleware('permission:payments.allocation.execute');
        });

        // PRL-01, PRL-02: Payroll Settlements API
        Route::prefix('payroll/settlements')->group(function (): void {
            Route::get('/', [PayrollController::class, 'index'])->middleware('permission:payroll.settlement.view');
            Route::post('/', [PayrollController::class, 'store'])->middleware('permission:payroll.settlement.generate');
            Route::get('/{settlement}', [PayrollController::class, 'show'])->middleware('permission:payroll.settlement.view');
            Route::post('/{settlement}/approve', [PayrollController::class, 'approve'])->middleware('permission:payroll.settlement.approve');
            Route::post('/{settlement}/finalize', [PayrollController::class, 'finalize'])->middleware('permission:payroll.settlement.approve');
        });

        // Billing & POD Queue API
        Route::prefix('billing')->group(function (): void {
            Route::get('/pod-queue', [PodReviewController::class, 'index'])->middleware('permission:documents.pod.verify');
            Route::post('/loads/{load}/verify-pod', [PodReviewController::class, 'verifyPod'])->middleware('permission:documents.pod.verify');
        });

        // Phase 5: Fleet, Safety & Maintenance APIs
        // MNT-01, MNT-02: Work Orders API
        Route::prefix('maintenance')->group(function (): void {
            Route::get('/schedules', [MaintenanceScheduleController::class, 'index'])->middleware('permission:fleet.maintenance.manage');
            Route::post('/schedules', [MaintenanceScheduleController::class, 'store'])->middleware('permission:fleet.maintenance.manage');
            Route::post('/schedules/scan', [MaintenanceScheduleController::class, 'checkOverdue'])->middleware('permission:fleet.maintenance.manage');

            Route::get('/work-orders', [WorkOrderController::class, 'index'])->middleware('permission:fleet.maintenance.manage');
            Route::post('/work-orders', [WorkOrderController::class, 'store'])->middleware('permission:fleet.maintenance.manage');
            Route::get('/work-orders/{workOrder}', [WorkOrderController::class, 'show'])->middleware('permission:fleet.maintenance.manage');
            Route::put('/work-orders/{workOrder}', [WorkOrderController::class, 'update'])->middleware('permission:fleet.maintenance.manage');
            Route::post('/work-orders/{workOrder}/complete', [WorkOrderController::class, 'complete'])->middleware('permission:fleet.maintenance.manage');
            Route::post('/work-orders/{workOrder}/items', [WorkOrderController::class, 'addItem'])->middleware('permission:fleet.maintenance.manage');
        });

        // SAF-01, INS-01: Safety & Inspections API
        Route::prefix('safety')->group(function (): void {
            Route::get('/incidents', [SafetyController::class, 'index'])->middleware('permission:safety.incident.view');
            Route::post('/incidents', [SafetyController::class, 'storeIncident'])->middleware('permission:safety.incident.create');
            Route::get('/incidents/{incident}', [SafetyController::class, 'showIncident'])->middleware('permission:safety.incident.view');
            Route::put('/incidents/{incident}', [SafetyController::class, 'updateIncident'])->middleware('permission:safety.incident.create');

            // INS-01: Vehicle Inspections (DVIR)
            Route::get('/dvir', [VehicleInspectionController::class, 'index'])->middleware('permission:safety.incident.view');
            Route::post('/dvir', [VehicleInspectionController::class, 'store'])->middleware('permission:safety.incident.create');
            Route::get('/dvir/{inspection}', [VehicleInspectionController::class, 'show'])->middleware('permission:safety.incident.view');
            Route::post('/dvir/defects/{defect}/correct', [VehicleInspectionController::class, 'correctDefect'])->middleware('permission:fleet.maintenance.manage');

            // Drug & Alcohol Screening Register
            Route::get('/drug-tests', [SafetyController::class, 'drugTestsIndex'])->middleware('permission:safety.incident.view');
            Route::post('/drug-tests', [SafetyController::class, 'storeDrugTest'])->middleware('permission:safety.incident.create');
        });

        // SuperAdmin Platform Operations
        Route::prefix('superadmin')->middleware('superadmin')->group(function (): void {
            Route::get('/organizations', [TenantOrganizationController::class, 'index']);
            Route::post('/organizations', [TenantOrganizationController::class, 'store']);
            Route::post('/break-glass/start', [BreakGlassAuditController::class, 'start']);
            Route::post('/break-glass/terminate', [BreakGlassAuditController::class, 'terminate']);
        });

        // Admin & Provisioning (Backward Compatibility & Tenant Admin)
        Route::prefix('admin')->group(function (): void {
            Route::get('/organizations', [TenantOrganizationController::class, 'index'])->middleware('superadmin');
            Route::post('/organizations', [TenantOrganizationController::class, 'store'])->middleware('superadmin');
            Route::post('/break-glass/start', [BreakGlassAuditController::class, 'start'])->middleware('superadmin');
            Route::post('/break-glass/terminate', [BreakGlassAuditController::class, 'terminate'])->middleware('superadmin');

            // USR-01 & ROL-01
            Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.user.view');
            Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.user.create');
            Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users.user.edit');
            Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.role.view');
            Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.role.create');
        });

        // Settings & Audit Logs
        Route::prefix('settings')->group(function (): void {
            Route::get('/', [SettingsController::class, 'index'])->middleware('permission:settings.organization.view');
            Route::post('/', [SettingsController::class, 'update'])->middleware('permission:settings.organization.edit');
            Route::get('/audit-logs', [SettingsController::class, 'auditLogs'])->middleware('permission:audit.log.view');
        });

        // Phase 6: Driver Mobile Subsystem APIs (DRV-M01, DRV-M02, DRV-M03)
        Route::prefix('driver')->group(function (): void {
            Route::get('/app', [DriverMobileController::class, 'app']);
            Route::post('/loads/{load}/stop-action', [DriverMobileController::class, 'stopAction']);
            Route::post('/loads/{load}/upload-pod', [DriverMobileController::class, 'uploadPod']);
            Route::post('/sync-offline', [DriverMobileController::class, 'syncOffline']);
            Route::post('/heartbeat', [DriverMobileController::class, 'heartbeat']);
        });

        // Phase 7: Integrations & EDI Gateway APIs
        // EDI-02: EDI Transactions & Partners API
        Route::prefix('edi')->group(function (): void {
            Route::get('/transactions', [EdiController::class, 'index'])->middleware('permission:settings.organization.view');
            Route::get('/transactions/{transaction}', [EdiController::class, 'show'])->middleware('permission:settings.organization.view');
            Route::get('/partners', [EdiController::class, 'partnersIndex'])->middleware('permission:settings.organization.view');
            Route::post('/partners', [EdiController::class, 'storePartner'])->middleware('permission:settings.organization.edit');
        });

        // Outbound Webhooks API
        Route::prefix('integrations/webhooks')->group(function (): void {
            Route::get('/', [WebhookController::class, 'index'])->middleware('permission:settings.organization.view');
            Route::post('/', [WebhookController::class, 'storeEndpoint'])->middleware('permission:settings.organization.edit');
            Route::delete('/{endpoint}', [WebhookController::class, 'destroyEndpoint'])->middleware('permission:settings.organization.edit');
            Route::post('/{endpoint}/test', [WebhookController::class, 'testDelivery'])->middleware('permission:settings.organization.edit');
        });

        // ELD Telematics Integrations API
        Route::prefix('integrations/eld')->group(function (): void {
            Route::get('/', [EldController::class, 'index'])->middleware('permission:settings.organization.view');
            Route::post('/', [EldController::class, 'store'])->middleware('permission:settings.organization.edit');
        });

        // Phase 8: AI Intelligence APIs (AGT-01..06, AI-01, AI-02)
        Route::prefix('ai')->group(function (): void {
            Route::get('/command-center', [AiCommandCenterController::class, 'index'])->middleware('permission:ai.copilot.query');
            Route::get('/review-queue', [AiCommandCenterController::class, 'reviewQueue'])->middleware('permission:ai.action.approve');
            Route::post('/negotiation/start', [AiAgentController::class, 'startNegotiation'])->middleware('permission:ai.negotiator.execute'); // AGT-01
            Route::post('/negotiation/turn', [AiAgentController::class, 'negotiationTurn'])->middleware('permission:ai.negotiator.execute'); // AGT-02
            Route::post('/inbound/query', [AiAgentController::class, 'inboundQuery'])->middleware('permission:ai.copilot.query'); // AGT-03
            Route::get('/dispatch/scored-candidates', [AiAgentController::class, 'scoredCandidates'])->middleware('permission:dispatch.board.view'); // AGT-04
            Route::get('/revenue/margins', [AiAgentController::class, 'marginAnalysis'])->middleware('permission:invoices.invoice.view'); // AGT-05
            Route::post('/ocr/audit', [AiAgentController::class, 'ocrAudit'])->middleware('permission:documents.pod.verify'); // AGT-06
            Route::post('/copilot/chat', [AiAgentController::class, 'copilotChat'])->middleware('permission:ai.copilot.query'); // AI-01
            Route::post('/approvals/{recommendation}/action', [AiAgentController::class, 'actRecommendation'])->middleware('permission:ai.action.approve'); // AI-02
            Route::post('/ocr/{extraction}/approve', [AiCommandCenterController::class, 'approveOcr'])->middleware('permission:documents.pod.verify');
        });

        // Phase 8B: Voice Telephony APIs
        Route::prefix('voice')->group(function (): void {
            Route::get('/monitor', [VoiceCallController::class, 'monitor'])->middleware('permission:ai.copilot.query');
            Route::post('/simulate', [VoiceCallController::class, 'simulateCall'])->middleware('permission:ai.negotiator.execute');
        });

        // Phase 9: Enterprise Scale, Automation Engine & Analytics APIs
        // AUT-01: Automation Rules API
        Route::prefix('admin/automation-rules')->group(function (): void {
            Route::get('/', [AutomationRuleController::class, 'index'])->middleware('permission:settings.organization.view');
            Route::post('/', [AutomationRuleController::class, 'store'])->middleware('permission:settings.organization.edit');
            Route::get('/{rule}', [AutomationRuleController::class, 'show'])->middleware('permission:settings.organization.view');
            Route::post('/{rule}/toggle', [AutomationRuleController::class, 'toggle'])->middleware('permission:settings.organization.edit');
            Route::delete('/{rule}', [AutomationRuleController::class, 'destroy'])->middleware('permission:settings.organization.edit');
            Route::post('/{rule}/test', [AutomationRuleController::class, 'testTrigger'])->middleware('permission:settings.organization.edit');
        });

        // RPT-01: Executive Analytics & Financial Summary API
        Route::prefix('reports')->group(function (): void {
            Route::get('/financial-summary', [ExecutiveReportController::class, 'financialSummary'])->middleware('permission:invoices.invoice.view');
            Route::get('/executive', [ExecutiveReportController::class, 'index'])->middleware('permission:invoices.invoice.view');
        });

        // Enterprise SSO Providers API
        Route::prefix('admin/sso')->group(function (): void {
            Route::get('/', [SsoController::class, 'index'])->middleware('permission:settings.organization.view');
            Route::post('/', [SsoController::class, 'store'])->middleware('permission:settings.organization.edit');
            Route::delete('/{provider}', [SsoController::class, 'destroy'])->middleware('permission:settings.organization.edit');
        });
    });

    // Phase 6: Partner Portal APIs (POR-01)
    Route::prefix('portal')->group(function (): void {
        Route::post('/auth/login', [PortalAuthController::class, 'login'])->middleware('throttle:20,1');
        Route::post('/auth/logout', [PortalAuthController::class, 'logout']);

        // Shipper Portal API (customer-isolated)
        Route::middleware(['portal.auth:shipper', 'throttle:120,1'])->prefix('shipper')->group(function (): void {
            Route::get('/loads', [ShipperPortalController::class, 'index']);
            Route::get('/loads/{load}', [ShipperPortalController::class, 'show']);
            Route::get('/invoices', [ShipperPortalController::class, 'invoices']);
        });

        // Broker Portal API
        Route::middleware(['portal.auth:broker', 'throttle:120,1'])->prefix('broker')->group(function (): void {
            Route::get('/loads', [BrokerPortalController::class, 'index']);
            Route::get('/loads/{load}', [BrokerPortalController::class, 'show']);
        });
    });

    // EDI-01: Public Inbound EDI Gateway (204 Tender / 997 / 990)
    Route::post('/edi/inbound/{partner}', [EdiController::class, 'inbound'])->middleware('throttle:60,1');

    // INT-01: Public ELD Telematics Webhook Receiver (Samsara / Motive)
    Route::post('/webhooks/eld/{provider}', [WebhookController::class, 'eldInbound'])->middleware('throttle:60,1');

    // Phase 8B: Public Twilio Voice Webhook Endpoints (AGT-07, AGT-08, AGT-09)
    Route::prefix('voice/twilio')->middleware('throttle:60,1')->group(function (): void {
        Route::post('/incoming', [VoiceCallController::class, 'incoming']);
        Route::post('/turn', [VoiceCallController::class, 'turn']);
        Route::post('/status', [VoiceCallController::class, 'status']);
    });
});
