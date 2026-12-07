<?php

use App\Http\Controllers\AiAgentController;
use App\Http\Controllers\AiCommandCenterController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AutomationRuleController;
use App\Http\Controllers\BrokerPortalController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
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
use App\Http\Controllers\NotificationController;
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
use App\Http\Controllers\SuperAdmin\PlatformDashboardController;
use App\Http\Controllers\SuperAdmin\TenantOrganizationController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\TransitExceptionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleInspectionController;
use App\Http\Controllers\VoiceCallController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

// Public Landing Page & Demo Booking
Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::post('/demo-request', function (Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:100',
        'email' => 'required|email|max:100',
        'phone' => 'nullable|string|max:30',
        'company' => 'required|string|max:120',
        'fleet_size' => 'nullable|string|max:50',
        'interest' => 'nullable|string|max:100',
        'notes' => 'nullable|string|max:500',
    ]);

    Log::info('Demo Request Received from LogiMind Landing Page', $validated);

    if ($request->wantsJson() || $request->ajax()) {
        return response()->json([
            'success' => true,
            'message' => 'Thank you! Your demo request has been received. A LogiMind fleet specialist will contact you within 1 business day.',
        ]);
    }

    return back()->with('demo_success', 'Thank you! Your demo request has been received. A LogiMind fleet specialist will contact you shortly.');
})->name('demo.request')->middleware('throttle:10,1');

// Guest Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');

    Route::get('/register', function () {
        return view('auth.register');
    })->name('register');

    Route::post('/register', function (Request $request) {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:100'],
            'fleet_size' => ['required', 'string'],
            'current_tms' => ['required', 'string', 'max:100'],
            'referral_source' => ['nullable', 'string', 'max:100'],
            'terms_agreed' => ['accepted'],
        ]);

        Log::info('New Carrier Registration Started', $validated);

        return redirect()->route('login')->with('status', 'Registration received! A LogiMind onboarding specialist will contact you with workspace access.');
    })->middleware('throttle:20,1');
});

// MFA Challenge Routes
Route::get('/mfa/challenge', [AuthController::class, 'showMfaChallenge'])->name('mfa.challenge');
Route::post('/mfa/verify', [AuthController::class, 'verifyMfa'])->name('mfa.verify')->middleware('throttle:20,1');

// Authenticated TMS Application Routes
Route::middleware(['auth', 'mfa.verified', 'tenant'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/mark-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark_read');

    // Phase 2: Core TMS Operations
    // LOD-01, LOD-02, LOD-03: Loads & Stops
    Route::prefix('loads')->name('loads.')->group(function (): void {
        Route::get('/', [LoadController::class, 'index'])->name('index')->middleware('permission:loads.load.view');
        Route::get('/create', [LoadController::class, 'create'])->name('create')->middleware('permission:loads.load.create');
        Route::post('/', [LoadController::class, 'store'])->name('store')->middleware('permission:loads.load.create');
        Route::get('/{load}', [LoadController::class, 'show'])->name('show')->middleware('permission:loads.load.view');
        Route::get('/{load}/edit', [LoadController::class, 'edit'])->name('edit')->middleware('permission:loads.load.edit');
        Route::put('/{load}', [LoadController::class, 'update'])->name('update')->middleware('permission:loads.load.edit');
        Route::delete('/{load}', [LoadController::class, 'destroy'])->name('destroy')->middleware('permission:loads.load.delete');
        Route::post('/{load}/status', [LoadController::class, 'updateStatus'])->name('status')->middleware('permission:loads.status.update');

        // STP-01: Stops
        Route::post('/{load}/stops', [LoadStopController::class, 'store'])->name('stops.store')->middleware('permission:loads.load.edit');
        Route::put('/{load}/stops/{stop}', [LoadStopController::class, 'update'])->name('stops.update')->middleware('permission:loads.load.edit');
        Route::delete('/{load}/stops/{stop}', [LoadStopController::class, 'destroy'])->name('stops.destroy')->middleware('permission:loads.load.edit');
    });

    // CUS-01: Customers
    Route::prefix('customers')->name('customers.')->group(function (): void {
        Route::get('/', [CustomerController::class, 'index'])->name('index')->middleware('permission:customers.customer.view');
        Route::get('/create', [CustomerController::class, 'create'])->name('create')->middleware('permission:customers.customer.create');
        Route::post('/', [CustomerController::class, 'store'])->name('store')->middleware('permission:customers.customer.create');
        Route::get('/{customer}', [CustomerController::class, 'show'])->name('show')->middleware('permission:customers.customer.view');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit')->middleware('permission:customers.customer.edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update')->middleware('permission:customers.customer.edit');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy')->middleware('permission:customers.customer.delete');
        Route::post('/{customer}/contacts', [CustomerController::class, 'storeContact'])->name('contacts.store')->middleware('permission:customers.customer.edit');
        Route::post('/{customer}/locations', [CustomerController::class, 'storeLocation'])->name('locations.store')->middleware('permission:customers.customer.edit');
        Route::post('/{customer}/rate-agreements', [CustomerController::class, 'storeRateAgreement'])->name('rates.store')->middleware('permission:customers.customer.edit');
    });

    // DRV-01: Drivers
    Route::prefix('drivers')->name('drivers.')->group(function (): void {
        Route::get('/', [DriverController::class, 'index'])->name('index')->middleware('permission:drivers.driver.view');
        Route::get('/create', [DriverController::class, 'create'])->name('create')->middleware('permission:drivers.driver.create');
        Route::post('/', [DriverController::class, 'store'])->name('store')->middleware('permission:drivers.driver.create');
        Route::get('/{driver}', [DriverController::class, 'show'])->name('show')->middleware('permission:drivers.driver.view');
        Route::get('/{driver}/edit', [DriverController::class, 'edit'])->name('edit')->middleware('permission:drivers.driver.edit');
        Route::put('/{driver}', [DriverController::class, 'update'])->name('update')->middleware('permission:drivers.driver.edit');
        Route::delete('/{driver}', [DriverController::class, 'destroy'])->name('destroy')->middleware('permission:drivers.driver.delete');
        Route::post('/{driver}/qualifications', [DriverController::class, 'storeQualification'])->name('qualifications.store')->middleware('permission:drivers.driver.edit');
    });

    // TRK-01: Fleet Assets (Trucks & Trailers)
    Route::prefix('fleet')->name('fleet.')->group(function (): void {
        Route::get('/', [FleetController::class, 'index'])->name('index')->middleware('permission:fleet.truck.view');

        // Trucks
        Route::get('/trucks/create', [FleetController::class, 'truckCreate'])->name('trucks.create')->middleware('permission:fleet.truck.create');
        Route::post('/trucks', [FleetController::class, 'truckStore'])->name('trucks.store')->middleware('permission:fleet.truck.create');
        Route::get('/trucks/{truck}', [FleetController::class, 'truckShow'])->name('trucks.show')->middleware('permission:fleet.truck.view');
        Route::get('/trucks/{truck}/edit', [FleetController::class, 'truckEdit'])->name('trucks.edit')->middleware('permission:fleet.truck.edit');
        Route::put('/trucks/{truck}', [FleetController::class, 'truckUpdate'])->name('trucks.update')->middleware('permission:fleet.truck.edit');
        Route::delete('/trucks/{truck}', [FleetController::class, 'truckDestroy'])->name('trucks.destroy')->middleware('permission:fleet.truck.delete');

        // Trailers
        Route::get('/trailers/create', [FleetController::class, 'trailerCreate'])->name('trailers.create')->middleware('permission:fleet.trailer.create');
        Route::post('/trailers', [FleetController::class, 'trailerStore'])->name('trailers.store')->middleware('permission:fleet.trailer.create');
        Route::get('/trailers/{trailer}', [FleetController::class, 'trailerShow'])->name('trailers.show')->middleware('permission:fleet.trailer.view');
        Route::get('/trailers/{trailer}/edit', [FleetController::class, 'trailerEdit'])->name('trailers.edit')->middleware('permission:fleet.trailer.edit');
        Route::put('/trailers/{trailer}', [FleetController::class, 'trailerUpdate'])->name('trailers.update')->middleware('permission:fleet.trailer.edit');
        Route::delete('/trailers/{trailer}', [FleetController::class, 'trailerDestroy'])->name('trailers.destroy')->middleware('permission:fleet.trailer.delete');
    });

    // DOC-01: Documents
    Route::prefix('documents')->name('documents.')->group(function (): void {
        Route::post('/upload', [DocumentController::class, 'upload'])->name('upload')->middleware('permission:documents.document.upload');
        Route::get('/{document}/download', [DocumentController::class, 'download'])->name('download');
        Route::get('/{document}/signed-url', [DocumentController::class, 'getSignedUrl'])->name('signed_url')->middleware('permission:documents.document.view');
        Route::post('/{document}/verify-pod', [DocumentController::class, 'verifyPod'])->name('verify_pod')->middleware('permission:documents.pod.verify');
    });

    // Phase 3: Dispatch & Real-Time Tracking
    // DSP-01, DSP-02 & SCR-050, SCR-052: Dispatch Board & Fleet Map
    Route::prefix('dispatch')->name('dispatch.')->group(function (): void {
        Route::get('/', [DispatchController::class, 'index'])->name('board')->middleware('permission:dispatch.board.view');
        Route::post('/assign', [DispatchController::class, 'assign'])->name('assign')->middleware('permission:dispatch.assignment.execute');
        Route::post('/{load}/revert', [DispatchController::class, 'revert'])->name('revert')->middleware('permission:dispatch.assignment.execute');
        Route::get('/map', [DispatchController::class, 'map'])->name('map')->middleware('permission:tracking.location.view');

        // EXC-01 & SCR-053: Transit Exceptions
        Route::get('/exceptions', [TransitExceptionController::class, 'index'])->name('exceptions.index')->middleware('permission:dispatch.board.view');
        Route::post('/exceptions', [TransitExceptionController::class, 'store'])->name('exceptions.store')->middleware('permission:dispatch.assignment.execute');
        Route::post('/exceptions/{exception}/resolve', [TransitExceptionController::class, 'resolve'])->name('exceptions.resolve')->middleware('permission:dispatch.assignment.execute');
    });

    // TRC-01, TRC-02: Tracking
    Route::prefix('tracking')->name('tracking.')->group(function (): void {
        Route::post('/ping', [TrackingController::class, 'ping'])->name('ping')->middleware('permission:tracking.location.update');
        Route::get('/loads/{load}/breadcrumbs', [TrackingController::class, 'breadcrumbs'])->name('breadcrumbs')->middleware('permission:tracking.location.view');
    });

    // Phase 4: Accounting, Invoicing & Payroll
    // INV-01, INV-02, INV-03 & SCR-060, SCR-061: Invoicing
    Route::prefix('invoices')->name('invoices.')->group(function (): void {
        Route::get('/', [InvoiceController::class, 'index'])->name('index')->middleware('permission:invoices.invoice.view');
        Route::get('/create', [InvoiceController::class, 'create'])->name('create')->middleware('permission:invoices.invoice.create');
        Route::post('/', [InvoiceController::class, 'store'])->name('store')->middleware('permission:invoices.invoice.create');
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show')->middleware('permission:invoices.invoice.view');
        Route::get('/{invoice}/edit', [InvoiceController::class, 'edit'])->name('edit')->middleware('permission:invoices.invoice.create');
        Route::put('/{invoice}', [InvoiceController::class, 'update'])->name('update')->middleware('permission:invoices.invoice.create');
        Route::post('/{invoice}/approve', [InvoiceController::class, 'approve'])->name('approve')->middleware('permission:invoices.invoice.approve');
        Route::post('/{invoice}/send', [InvoiceController::class, 'send'])->name('send')->middleware('permission:invoices.invoice.send');
        Route::post('/{invoice}/void', [InvoiceController::class, 'void'])->name('void')->middleware('permission:invoices.invoice.void');
    });

    // SCR-063: POD Review Queue
    Route::prefix('billing')->name('billing.')->group(function (): void {
        Route::get('/pod-review', [PodReviewController::class, 'index'])->name('pod_review')->middleware('permission:documents.pod.verify');
        Route::post('/loads/{load}/verify-pod', [PodReviewController::class, 'verifyPod'])->name('verify_pod')->middleware('permission:documents.pod.verify');
    });

    // PAY-01, PAY-02 & SCR-062: Payments & Cash Allocations
    Route::prefix('payments')->name('payments.')->group(function (): void {
        Route::get('/', [PaymentController::class, 'index'])->name('index')->middleware('permission:payments.payment.view');
        Route::post('/', [PaymentController::class, 'store'])->name('store')->middleware('permission:payments.payment.record');
        Route::post('/{payment}/allocate', [PaymentController::class, 'allocate'])->name('allocate')->middleware('permission:payments.allocation.execute');
    });

    // PRL-01, PRL-02 & SCR-070: Driver Settlement Payroll
    Route::prefix('payroll')->name('payroll.')->group(function (): void {
        Route::get('/settlements', [PayrollController::class, 'index'])->name('index')->middleware('permission:payroll.settlement.view');
        Route::get('/settlements/create', [PayrollController::class, 'create'])->name('create')->middleware('permission:payroll.settlement.generate');
        Route::post('/settlements', [PayrollController::class, 'store'])->name('store')->middleware('permission:payroll.settlement.generate');
        Route::get('/settlements/{settlement}', [PayrollController::class, 'show'])->name('show')->middleware('permission:payroll.settlement.view');
        Route::post('/settlements/{settlement}/approve', [PayrollController::class, 'approve'])->name('approve')->middleware('permission:payroll.settlement.approve');
        Route::post('/settlements/{settlement}/finalize', [PayrollController::class, 'finalize'])->name('finalize')->middleware('permission:payroll.settlement.approve');
    });

    // Phase 5: Fleet, Safety & Maintenance
    // MNT-01, MNT-02 & SCR-081: Work Orders
    Route::prefix('maintenance')->name('maintenance.')->group(function (): void {
        // SCR-080: Maintenance Schedules
        Route::get('/schedules', [MaintenanceScheduleController::class, 'index'])->name('schedules.index')->middleware('permission:fleet.maintenance.manage');
        Route::post('/schedules', [MaintenanceScheduleController::class, 'store'])->name('schedules.store')->middleware('permission:fleet.maintenance.manage');
        Route::post('/schedules/scan', [MaintenanceScheduleController::class, 'checkOverdue'])->name('schedules.scan')->middleware('permission:fleet.maintenance.manage');

        // Work Orders
        Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work_orders.index')->middleware('permission:fleet.maintenance.manage');
        Route::get('/work-orders/create', [WorkOrderController::class, 'create'])->name('work_orders.create')->middleware('permission:fleet.maintenance.manage');
        Route::post('/work-orders', [WorkOrderController::class, 'store'])->name('work_orders.store')->middleware('permission:fleet.maintenance.manage');
        Route::get('/work-orders/{workOrder}', [WorkOrderController::class, 'show'])->name('work_orders.show')->middleware('permission:fleet.maintenance.manage');
        Route::get('/work-orders/{workOrder}/edit', [WorkOrderController::class, 'edit'])->name('work_orders.edit')->middleware('permission:fleet.maintenance.manage');
        Route::put('/work-orders/{workOrder}', [WorkOrderController::class, 'update'])->name('work_orders.update')->middleware('permission:fleet.maintenance.manage');
        Route::post('/work-orders/{workOrder}/complete', [WorkOrderController::class, 'complete'])->name('work_orders.complete')->middleware('permission:fleet.maintenance.manage');
        Route::post('/work-orders/{workOrder}/items', [WorkOrderController::class, 'addItem'])->name('work_orders.items.store')->middleware('permission:fleet.maintenance.manage');
    });

    // SAF-01, INS-01 & SCR-082: Safety Command Center & DVIR
    Route::prefix('safety')->name('safety.')->group(function (): void {
        Route::get('/', [SafetyController::class, 'index'])->name('index')->middleware('permission:safety.incident.view');
        Route::get('/incidents/create', [SafetyController::class, 'createIncident'])->name('incidents.create')->middleware('permission:safety.incident.create');
        Route::post('/incidents', [SafetyController::class, 'storeIncident'])->name('incidents.store')->middleware('permission:safety.incident.create');
        Route::get('/incidents/{incident}', [SafetyController::class, 'showIncident'])->name('incidents.show')->middleware('permission:safety.incident.view');
        Route::put('/incidents/{incident}', [SafetyController::class, 'updateIncident'])->name('incidents.update')->middleware('permission:safety.incident.create');

        // INS-01: Vehicle Inspections (DVIR)
        Route::get('/dvir', [VehicleInspectionController::class, 'index'])->name('dvir.index')->middleware('permission:safety.incident.view');
        Route::get('/dvir/create', [VehicleInspectionController::class, 'create'])->name('dvir.create')->middleware('permission:safety.incident.create');
        Route::post('/dvir', [VehicleInspectionController::class, 'store'])->name('dvir.store')->middleware('permission:safety.incident.create');
        Route::get('/dvir/{inspection}', [VehicleInspectionController::class, 'show'])->name('dvir.show')->middleware('permission:safety.incident.view');
        Route::post('/dvir/defects/{defect}/correct', [VehicleInspectionController::class, 'correctDefect'])->name('dvir.defects.correct')->middleware('permission:fleet.maintenance.manage');

        // Drug & Alcohol Screening Register
        Route::get('/drug-tests', [SafetyController::class, 'drugTestsIndex'])->name('drug_tests.index')->middleware('permission:safety.incident.view');
        Route::post('/drug-tests', [SafetyController::class, 'storeDrugTest'])->name('drug_tests.store')->middleware('permission:safety.incident.create');
    });

    // Platform SuperAdmin: Host Command Center, Carrier Provisioning & Break Glass
    Route::prefix('superadmin')->name('superadmin.')->middleware(['superadmin'])->group(function (): void {
        Route::get('/dashboard', [PlatformDashboardController::class, 'index'])->name('dashboard');
        Route::get('/organizations', [TenantOrganizationController::class, 'index'])->name('organizations.index');
        Route::post('/organizations', [TenantOrganizationController::class, 'store'])->name('organizations.store');
        Route::post('/break-glass/start', [BreakGlassAuditController::class, 'start'])->name('break_glass.start');
        Route::post('/break-glass/terminate', [BreakGlassAuditController::class, 'terminate'])->name('break_glass.terminate');

        // SuperAdmin Module Administration
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');

        Route::get('/sso', [SsoController::class, 'index'])->name('sso.index');
        Route::post('/sso', [SsoController::class, 'store'])->name('sso.store');
        Route::delete('/sso/{provider}', [SsoController::class, 'destroy'])->name('sso.destroy');

        Route::get('/automation', [AutomationRuleController::class, 'index'])->name('automation.index');
        Route::get('/automation/create', [AutomationRuleController::class, 'create'])->name('automation.create');
        Route::post('/automation', [AutomationRuleController::class, 'store'])->name('automation.store');
        Route::get('/automation/{rule}', [AutomationRuleController::class, 'show'])->name('automation.show');
        Route::post('/automation/{rule}/toggle', [AutomationRuleController::class, 'toggle'])->name('automation.toggle');
        Route::delete('/automation/{rule}', [AutomationRuleController::class, 'destroy'])->name('automation.destroy');
        Route::post('/automation/{rule}/test', [AutomationRuleController::class, 'testTrigger'])->name('automation.test');

        Route::get('/audit-logs', [SettingsController::class, 'auditLogs'])->name('audit_logs');
    });

    // Tenant / Organization Administration (USR, ROL) & Backward Compatibility Aliases
    Route::prefix('admin')->name('admin.')->group(function (): void {
        // SuperAdmin Backward-Compatibility Aliases
        Route::get('/organizations', [TenantOrganizationController::class, 'index'])->name('organizations.index')->middleware('superadmin');
        Route::post('/organizations', [TenantOrganizationController::class, 'store'])->name('organizations.store')->middleware('superadmin');
        Route::post('/break-glass/start', [BreakGlassAuditController::class, 'start'])->name('break_glass.start')->middleware('superadmin');
        Route::post('/break-glass/terminate', [BreakGlassAuditController::class, 'terminate'])->name('break_glass.terminate')->middleware('superadmin');

        // USR-01: User Management
        Route::get('/users', [UserController::class, 'index'])->name('users.index')->middleware('permission:users.user.view');
        Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('permission:users.user.create');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update')->middleware('permission:users.user.edit');

        // ROL-01: Roles & Permissions
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index')->middleware('permission:roles.role.view');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store')->middleware('permission:roles.role.create');
    });

    // SCR-150 & SCR-152: Organization Settings & Audit Log
    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/', [SettingsController::class, 'index'])->name('index')->middleware('permission:settings.organization.view');
        Route::post('/', [SettingsController::class, 'update'])->name('update')->middleware('permission:settings.organization.edit');
        Route::get('/audit-logs', [SettingsController::class, 'auditLogs'])->name('audit_logs')->middleware('permission:audit.log.view');
    });

    // Phase 6: Driver Mobile Web PWA (DRV-M01, DRV-M02, DRV-M03)
    Route::prefix('driver')->name('driver.')->group(function (): void {
        Route::get('/app', [DriverMobileController::class, 'app'])->name('app');
        Route::post('/loads/{load}/stop-action', [DriverMobileController::class, 'stopAction'])->name('stop_action');
        Route::get('/loads/{load}/upload-pod', [DriverMobileController::class, 'showUploadPod'])->name('upload_pod');
        Route::post('/loads/{load}/upload-pod', [DriverMobileController::class, 'uploadPod'])->name('upload_pod.submit');
        Route::post('/sync-offline', [DriverMobileController::class, 'syncOffline'])->name('sync_offline');
        Route::post('/heartbeat', [DriverMobileController::class, 'heartbeat'])->name('heartbeat');
    });

    // Phase 7: Integrations & EDI Gateway
    // EDI-02 & SCR-120, SCR-121: EDI Hub
    Route::prefix('edi')->name('edi.')->group(function (): void {
        Route::get('/transactions', [EdiController::class, 'index'])->name('transactions.index')->middleware('permission:settings.organization.view');
        Route::get('/transactions/{transaction}', [EdiController::class, 'show'])->name('transactions.show')->middleware('permission:settings.organization.view');
        Route::get('/partners', [EdiController::class, 'partnersIndex'])->name('partners.index')->middleware('permission:settings.organization.view');
        Route::post('/partners', [EdiController::class, 'storePartner'])->name('partners.store')->middleware('permission:settings.organization.edit');
    });

    // Webhooks & Telematics ELD
    Route::prefix('integrations')->name('integrations.')->group(function (): void {
        Route::get('/webhooks', [WebhookController::class, 'index'])->name('webhooks.index')->middleware('permission:settings.organization.view');
        Route::post('/webhooks', [WebhookController::class, 'storeEndpoint'])->name('webhooks.store')->middleware('permission:settings.organization.edit');
        Route::delete('/webhooks/{endpoint}', [WebhookController::class, 'destroyEndpoint'])->name('webhooks.destroy')->middleware('permission:settings.organization.edit');
        Route::post('/webhooks/{endpoint}/test', [WebhookController::class, 'testDelivery'])->name('webhooks.test')->middleware('permission:settings.organization.edit');

        Route::get('/eld', [EldController::class, 'index'])->name('eld.index')->middleware('permission:settings.organization.view');
        Route::post('/eld', [EldController::class, 'store'])->name('eld.store')->middleware('permission:settings.organization.edit');
    });

    // Phase 8: AI Intelligence & Voice Subsystems
    // SCR-130: AI Command Center
    Route::prefix('ai')->name('ai.')->group(function (): void {
        Route::get('/', [AiCommandCenterController::class, 'index'])->name('command_center')->middleware('permission:ai.copilot.query');
        Route::get('/review-queue', [AiCommandCenterController::class, 'reviewQueue'])->name('review_queue')->middleware('permission:ai.action.approve');
        Route::post('/ocr/{extraction}/approve', [AiCommandCenterController::class, 'approveOcr'])->name('ocr.approve')->middleware('permission:documents.pod.verify');

        // AGT-01..06 & AI-01..02
        Route::post('/negotiation/start', [AiAgentController::class, 'startNegotiation'])->name('negotiation.start')->middleware('permission:ai.negotiator.execute');
        Route::post('/negotiation/turn', [AiAgentController::class, 'negotiationTurn'])->name('negotiation.turn')->middleware('permission:ai.negotiator.execute');
        Route::post('/inbound/query', [AiAgentController::class, 'inboundQuery'])->name('inbound.query')->middleware('permission:ai.copilot.query');
        Route::get('/dispatch/candidates', [AiAgentController::class, 'scoredCandidates'])->name('dispatch.candidates')->middleware('permission:dispatch.board.view');
        Route::get('/revenue/margins', [AiAgentController::class, 'marginAnalysis'])->name('revenue.margins')->middleware('permission:invoices.invoice.view');
        Route::post('/ocr/audit', [AiAgentController::class, 'ocrAudit'])->name('ocr.audit')->middleware('permission:documents.pod.verify');
        Route::post('/copilot/chat', [AiAgentController::class, 'copilotChat'])->name('copilot.chat')->middleware('permission:ai.copilot.query');
        Route::post('/recommendations/{recommendation}/act', [AiAgentController::class, 'actRecommendation'])->name('recommendation.act')->middleware('permission:ai.action.approve');
    });

    // Phase 8B: Voice Intelligence Monitor & Simulator (SCR-140)
    Route::prefix('voice')->name('voice.')->group(function (): void {
        Route::get('/monitor', [VoiceCallController::class, 'monitor'])->name('monitor')->middleware('permission:ai.copilot.query');
        Route::post('/simulate', [VoiceCallController::class, 'simulateCall'])->name('simulate')->middleware('permission:ai.negotiator.execute');
    });

    // Phase 9: Enterprise Scale & Automation Engine
    // AUT-01 & SCR-160: Visual Automation Rule Builder
    Route::prefix('admin/automation')->name('admin.automation.')->group(function (): void {
        Route::get('/', [AutomationRuleController::class, 'index'])->name('index')->middleware('permission:settings.organization.view');
        Route::get('/create', [AutomationRuleController::class, 'create'])->name('create')->middleware('permission:settings.organization.edit');
        Route::post('/', [AutomationRuleController::class, 'store'])->name('store')->middleware('permission:settings.organization.edit');
        Route::get('/{rule}', [AutomationRuleController::class, 'show'])->name('show')->middleware('permission:settings.organization.view');
        Route::post('/{rule}/toggle', [AutomationRuleController::class, 'toggle'])->name('toggle')->middleware('permission:settings.organization.edit');
        Route::delete('/{rule}', [AutomationRuleController::class, 'destroy'])->name('destroy')->middleware('permission:settings.organization.edit');
        Route::post('/{rule}/test', [AutomationRuleController::class, 'testTrigger'])->name('test')->middleware('permission:settings.organization.edit');
    });

    // RPT-01 & SCR-170: Executive Analytics & Fleet KPI Dashboard
    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/executive', [ExecutiveReportController::class, 'index'])->name('executive')->middleware('permission:invoices.invoice.view');
    });

    // Enterprise SSO Provider Administration
    Route::prefix('admin/sso')->name('admin.sso.')->group(function (): void {
        Route::get('/', [SsoController::class, 'index'])->name('index')->middleware('permission:settings.organization.view');
        Route::post('/', [SsoController::class, 'store'])->name('store')->middleware('permission:settings.organization.edit');
        Route::delete('/{provider}', [SsoController::class, 'destroy'])->name('destroy')->middleware('permission:settings.organization.edit');
    });
});

// Enterprise SSO Public Authentication Endpoints (SAML 2.0 / OIDC)
Route::prefix('sso')->name('sso.')->middleware('throttle:30,1')->group(function (): void {
    Route::get('/{provider}/login', [SsoController::class, 'loginRedirect'])->name('login');
    Route::post('/{provider}/acs', [SsoController::class, 'acs'])->name('acs');
    Route::get('/{provider}/metadata', [SsoController::class, 'metadata'])->name('metadata');
});

// Phase 8B: Public Twilio Webhook Endpoints (AGT-07, AGT-08, AGT-09)
Route::prefix('voice/twilio')->name('voice.twilio.')->middleware('throttle:60,1')->group(function (): void {
    Route::post('/incoming', [VoiceCallController::class, 'incoming'])->name('incoming');
    Route::post('/turn', [VoiceCallController::class, 'turn'])->name('turn');
    Route::post('/status', [VoiceCallController::class, 'status'])->name('status');
});

// EDI-01: Public Inbound EDI Gateway (FTP/AS2/HTTP Receiver)
Route::post('/edi/inbound/{partner}', [EdiController::class, 'inbound'])->name('edi.inbound')->middleware('throttle:60,1');

// INT-01: Inbound ELD Webhook Intake (Samsara / Motive Telematics)
Route::post('/webhooks/eld/{provider}', [WebhookController::class, 'eldInbound'])->name('webhooks.eld')->middleware('throttle:60,1');

// Partner Portal Authentication & External Gateway
Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PortalAuthController::class, 'login'])->name('login.submit')->middleware('throttle:20,1');
    Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');

    // POR-01 & SCR-110: Customer / Shipper External Portal
    Route::middleware(['portal.auth:shipper'])->prefix('shipper')->name('shipper.')->group(function (): void {
        Route::get('/loads', [ShipperPortalController::class, 'index'])->name('loads');
        Route::get('/loads/{load}', [ShipperPortalController::class, 'show'])->name('loads.show');
        Route::get('/invoices', [ShipperPortalController::class, 'invoices'])->name('invoices');
        Route::get('/documents/{document}/download', [ShipperPortalController::class, 'downloadDocument'])->name('documents.download');
    });

    // Broker / Carrier Partner Portal
    Route::middleware(['portal.auth:broker'])->prefix('broker')->name('broker.')->group(function (): void {
        Route::get('/loads', [BrokerPortalController::class, 'index'])->name('loads');
        Route::get('/loads/{load}', [BrokerPortalController::class, 'show'])->name('loads.show');
        Route::get('/documents/{document}/download', [BrokerPortalController::class, 'downloadDocument'])->name('documents.download');
    });
});
