# Logimind-AI TMS: Developer Build Guide & Engineering Roadmap
### *An AI-Powered Trucking Transportation Management System — From Quote to Cash to Driver Settlement*
**Architecture Edition:** MySQL 8.x InnoDB (Shared Schema Multi-Tenancy) & Laravel Blade Templates + Tailwind CSS + Alpine.js

---

## 1. Executive Summary & Stack Modernization

**Logimind-AI TMS** is an enterprise-grade, multi-tenant Transportation Management System designed for small to mid-size carriers and freight brokerages (10–1,000 trucks). It unifies core freight management, autonomous rate negotiation, inbound communication, dispatch optimization, and billing into an event-driven system.

### Key Metrics & Production Targets
| Objective | Metric | Target |
| :--- | :--- | :--- |
| **Accelerated Cash Flow** | Delivery to Invoice Generation | **< 24 hours** for $\ge$ 80% of loads |
| **Fleet Efficiency** | Deadhead Miles Reduction | **-10%** within 6 months |
| **Zero-Touch Document Entry** | Rate Con / BOL / POD Extraction | $\ge$ **85%** automated field accuracy |
| **System Reliability** | Monthly Platform Availability | **99.9%** uptime |
| **Autonomous Negotiation** | Floor-Rate & Margin Compliance | **100%** across all test scenarios |
| **Deterministic Hallucination Defense** | Inbound Query Fallback Accuracy | **100%** on unverified/missing data |
| **Real-time Voice Latency** | Twilio $\leftrightarrow$ Whisper $\leftrightarrow$ TTS Turnaround | **< 2.0s** end-to-end |

### The Two Fundamental Architectural Updates
1. **Database Engine: MySQL 8.x Multi-Tenancy (InnoDB)**:
   - Replaces PostgreSQL RLS with application-level **Eloquent Tenant Scopes** (`BelongsToTenant`), composite indexes on `(organization_id, id)`, strict database-level unique constraints, and automated cross-tenant leak shields.
   - Prevents data leakage through strict server-side tenant resolution from session/token, never trusting client-supplied tenant identifiers.
2. **Frontend Architecture: Laravel Blade Component System**:
   - Replaces client-side React SPA with modular **Laravel Blade Templates**, styled with **Tailwind CSS v4**, and enriched with **Alpine.js** (for reactive state, modals, tabs, slide-overs, and command palettes) and **Livewire** (for live boards, data tables, and dynamic forms).
   - Eliminates client routing drift, decouples frontend build bloat, enables native Blade permission directives (`@canPermission`), and accelerates server-side rendering with zero hydration lag.

---

## 2. Architecture and Technology Stack

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                       CLIENT TIER: Web, Portals & Mobile                    │
│   • Dispatchers & Admins: Laravel Blade + Tailwind CSS + Alpine.js / Livewire│
│   • Portals (Shippers/Brokers): Scoped Blade Layouts & Read-only Views      │
│   • Drivers: Responsive Web PWA (Blade + Alpine.js / LocalStorage Queue)    │
└──────────────────────────────────────┬──────────────────────────────────────┘
                                       │ HTTPS / WebSockets (Laravel Reverb)
┌──────────────────────────────────────▼──────────────────────────────────────┐
│                    APPLICATION & API TIER (Laravel 12/13)                   │
│   • Routing: Web (/admin, /ops, /portal) + REST API (/api/v1)              │
│   • Middleware: TenantScopeResolution, EnsureMfaVerified, PermissionCheck    │
│   • Domain Services: LoadStateMachine, ConflictEngine, PricingGuardrails    │
│   • Event Engine: Domain Events, Database Transactions, Outbox Pattern      │
└──────────────────┬───────────────────┬───────────────────┬──────────────────┘
                   │                   │                   │
┌──────────────────▼────────┐ ┌────────▼────────┐ ┌────────▼──────────────────┐
│      PERSISTENCE TIER     │ │   CACHE & QUEUE │ │   AI ORCHESTRATOR / VOICE │
│  MySQL 8.x (InnoDB)       │ │   Redis         │ │  Python FastAPI / Llama 3B│
│  • Multi-tenant (Org ID)  │ │   • Session/Auth│ │  • Model I (Negotiation)  │
│  • UUID Primary Keys      │ │   • Tenant Cache│ │  • Model II (Inbound Q&A) │
│  • JSON Auditing / States │ │   • Queue Worker│ │  • Twilio Voice + Whisper │
└───────────────────────────┘ └─────────────────┘ └───────────────────────────┘
```

| Layer | Component | Specification |
| :--- | :--- | :--- |
| **Frontend Framework** | Laravel Blade | Modular Blade components (`<x-app-layout>`, `<x-table>`, `<x-badge>`, `<x-modal>`) |
| **Client Interactivity** | Alpine.js + Livewire | Reactive UI, dropdowns, command palette, live dispatch updates, dynamic filters |
| **CSS Framework** | Tailwind CSS v4 | Precompiled utility CSS, responsive layout, dark/light theme tokens |
| **Backend & REST API** | Laravel 12/13 (PHP 8.5) | Clean architecture: Form Requests, Domain Services, Actions, Eloquent Resources |
| **Relational Database** | MySQL 8.x (InnoDB) | UTF8mb4, strict mode, UUID binary/char PKs, composite indexes with `organization_id` |
| **Caching & Queues** | Redis | Job queues, tenant-prefixed cache keys, rate limit counters, pub/sub for events |
| **Realtime WebSockets**| Laravel Reverb | Real-time dispatch board drag-and-drop, driver GPS position broadcasting |
| **Object Storage** | S3-Compatible / Local | Encrypted rate confirmations, BOLs, PODs, driver licenses; signed temporary URLs |
| **AI Intelligence** | Local/Cloud Llama 3B | QLoRA fine-tuned weights for Model I (Negotiator) & Model II (Inbound RAG/Tools) |
| **Voice Processing** | Twilio + Whisper | Twilio Voice Webhooks, Faster-Whisper (STT), streaming TTS engine |

---

## 3. Tenancy, Data Isolation & Conventions in MySQL

### BR-001: Tenancy & Data Isolation
* Every tenant-owned table **must** define `organization_id VARCHAR(36) NOT NULL`.
* All queries run through a global Eloquent scope `TenantScope`. The tenant context is resolved strictly server-side by the `ResolveTenantContext` middleware from the authenticated user's session or bearer token.
* **Controllers and APIs must never accept an `organization_id` from client payloads.**
* Composite unique constraints must always include `organization_id` (e.g., `UNIQUE(organization_id, invoice_number)`).

```php
// App\Models\Traits\BelongsToTenant.php
namespace App\Models\Traits;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model): void {
            if (! $model->organization_id && auth()->check() && auth()->user()->organization_id) {
                $model->organization_id = auth()->user()->organization_id;
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Organization::class);
    }
}
```

### RBAC Permission Protocol
* Permission key format: `module.resource.action` (e.g., `loads.dispatch.execute`, `invoices.billing.approve`).
* Evaluated per request: `(User Roles Permissions ∪ Direct User Permissions) \ Direct Deny Overrides`.
* **Deny wins; default is deny.** Blade templates gate elements via `@canPermission('loads.dispatch.execute')`.

### Identifiers and Audit Standards
* **Identifiers**: Requirements `FR-MODULE-###`, Business Rules `BR-###`, Routes/Endpoints `LOD-01`, Screens `SCR-###`.
* **UUID Keys**: Every table uses UUID primary keys.
* **Audit Trail**: Every update/delete writes to `audit_logs` (actor, action, entity, `old_values` JSON, `new_values` JSON, IP, user-agent, flags: `is_ai_action`, `is_financial_action`). Financial records maintain an immutable 7-year append-only log.

---

## 4. Master 10-Phase Roadmap

```
Phase 0: Discovery & Architecture
   │
Phase 1: Platform Foundation (Auth, MySQL Multi-Tenancy, RBAC, Blade App Shell, Super Admin)
   │
Phase 2: Core TMS (Customers, Fleet, Drivers, Loads, Stops, Documents, State Machine)
   ├───┐
   │   Phase 5: Fleet, Safety & Maintenance (Inspections, Work Orders, Drug/Alcohol)
   ▼
Phase 3: Dispatch Board & Real-Time Tracking (Conflict Engine, Geofences, Reverb)
   │
Phase 4: Accounting, Invoicing & Payroll (POD Review, Factoring, Driver Settlements)
   ├───┐
   │   Phase 7: Integrations & EDI Gateway (EDI 204/210/214/997, Webhooks, ELD)
   ▼
Phase 6: Portals & Mobile Experience (Driver Blade PWA, Broker/Customer Portals)
   │
Phase 8A: AI Intelligence - Text Core (Model I Negotiator, Model II Inbound QA, OCR)
   │
Phase 8B: AI Intelligence - Voice & Hardening (Twilio Voice, Whisper STT, Streaming TTS)
   │
Phase 9: Enterprise Scale, Automation Engine & Performance Hardening
```

---

### Phase 0: Discovery and Architecture
* **Dependencies**: None | **Complexity**: Low
* **Scope**:
  - Lock requirements, finalize data dictionary for 90+ MySQL tables.
  - Finalize Blade component specifications and screen state inventory (`SCR-001` to `SCR-180`).
  - Configure MySQL 8.x schema migration standards (InnoDB engine, strict constraints, JSON columns).
  - Prepare Llama 3B QLoRA benchmark datasets and prompt schemas.
* **Exit Gate**: Architecture document and schema signed off; base models cataloged.

---

### Phase 1: Platform Foundation
* **Dependencies**: Phase 0 | **Complexity**: High
* **Scope**:
  - Organization provisioning, user onboarding, and 19 default system roles.
  - MySQL multi-tenancy foundation (`TenantScope`, `BelongsToTenant` trait, cross-tenant leak shields).
  - Web & API Authentication: Sessions for Blade, Sanctum tokens for API/Mobile, TOTP 2FA for sensitive roles (`Super Admin`, `Admin`, `Finance`, `Payroll`).
  - Audit logging system writing actor, action, diffs, and flags.
  - Blade Frontend Foundation: Master App Layout (`<x-app-layout>`), navigation bar with permission awareness, Command Palette (`Ctrl/Cmd + K`), alert components, modal engine.
  - Platform Super Administrator: CLI seed only, tenant provisioning, and audited break-glass impersonation.
* **MySQL Tables**:
  - `organizations`, `organization_settings`, `users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `user_permissions`, `sessions`, `login_attempts`, `audit_logs`, `notification_preferences`, `break_glass_sessions`.
* **Routes & Endpoints**:
  - `AUTH-01`: `POST /login`, `GET /login`
  - `AUTH-02`: `POST /mfa/verify`, `GET /mfa/challenge`
  - `AUTH-03`: `POST /logout`
  - `ORG-01`: `GET|POST /admin/organizations`
  - `USR-01`: `GET|POST|PUT /admin/users`
  - `ROL-01`: `GET|POST|PUT /admin/roles`
* **Blade Screens**:
  - `SCR-001`: Login & MFA Challenge View
  - `SCR-150`: System Settings & Organization Profile
  - `SCR-151`: User Management & Role Assignment Screen
  - `SCR-152`: Audit Log Inspector Screen
* **Business Rules**: `BR-001`, `BR-010`, `BR-012`.
* **Exit Gate**: Cross-tenant request returns `404` and logs a security alert in `audit_logs`; RBAC matrix tests pass; MFA enforced on sensitive roles.

---

### Phase 2: Core TMS
* **Dependencies**: Phase 1 | **Complexity**: High
* **Scope**:
  - Master data CRUD: Customers, Shipping Locations/Addresses, Contacts, Rate Agreements.
  - Fleet management: Trucks (VIN, make, model, type, registration), Trailers (reefer, dry van, flatbed).
  - Driver records: Pay structure (mileage/percentage/hourly), license details, medical cards.
  - Loads and Stops: Multi-stop routing, commodity specs, weight, piece count, appointment windows.
  - 20-State Load Lifecycle State Machine with audit logging per transition.
  - Document Management: Categorized uploads (Rate Con, BOL, POD, Lumper, Scale Ticket), private storage, time-limited signed download URLs.
* **MySQL Tables**:
  - `customers`, `customer_contacts`, `customer_locations`, `rate_agreements`, `drivers`, `driver_qualifications`, `trucks`, `trailers`, `loads`, `load_stops`, `load_commodities`, `load_status_history`, `documents`, `document_access_logs`.
* **Routes & Endpoints**:
  - `CUS-01`: `GET|POST|PUT /customers`
  - `DRV-01`: `GET|POST|PUT /drivers`
  - `TRK-01`: `GET|POST|PUT /fleet/trucks`
  - `LOD-01`: `GET|POST /loads` (List & Create with auto-numbering `LD-YYYYMM-XXXX`)
  - `LOD-02`: `GET|PUT /loads/{load}`
  - `LOD-03`: `POST /loads/{load}/status` (Execute state transition)
  - `STP-01`: `POST|PUT|DELETE /loads/{load}/stops`
  - `DOC-01`: `POST /documents/upload`, `GET /documents/{document}/download`
* **Blade Screens**:
  - `SCR-010`: Load Board (Filterable list view with status badges)
  - `SCR-011`: Load Builder & Stop Sequence Editor (Interactive stop reordering)
  - `SCR-012`: Load Detail View (Timeline, stops, assigned assets, documents)
  - `SCR-020`: Customer Directory & Profile
  - `SCR-030`: Driver Management & Qualification Dashboard
  - `SCR-040`: Fleet Asset Register (Trucks & Trailers)
* **Business Rules**: `BR-001`, `BR-004`, `BR-011`.
* **Exit Gate**: Load creation through status progression adheres strictly to state machine; invalid transitions reject with `422 Unprocessable Entity` containing allowed transitions; files download only via signed tokens.

---

### Phase 3: Dispatch & Real-Time Tracking
* **Dependencies**: Phase 2 | **Complexity**: High
* **Scope**:
  - Dispatch Board: Interactive grid view showing Available, Planned, Dispatched, and En-Route loads.
  - Assignment Service & Conflict Engine: Detects driver overlap, out-of-service equipment, and hours-of-service conflicts.
  - Driver Assignment modal with automated safety checks.
  - Real-time Location Engine: Webhook ingestion of GPS pings, geofence polygon checks (pickup/delivery arrival detection).
  - ETA calculation and automated exception generation for delayed transit.
* **MySQL Tables**:
  - `dispatches`, `driver_assignments`, `tracking_events`, `geofences`, `geofence_events`, `transit_exceptions`, `eta_calculations`.
* **Routes & Endpoints**:
  - `DSP-01`: `POST /dispatch/assign` (Assign driver, truck, trailer to load)
  - `DSP-02`: `POST /dispatch/{load}/revert` (Revert assignment to Planned)
  - `TRC-01`: `POST /tracking/ping` (GPS location ingestion)
  - `TRC-02`: `GET /tracking/loads/{load}/breadcrumbs`
  - `EXC-01`: `GET|POST /exceptions`
* **Blade Screens**:
  - `SCR-050`: Live Dispatch Board (Livewire/Alpine.js grid with drag-and-drop assignment)
  - `SCR-051`: Driver & Asset Assignment Slide-Over with conflict warnings
  - `SCR-052`: Live Fleet Tracking Map (Leaflet.js/MapLibre integration)
  - `SCR-053`: Dispatch Exception & Delay Log
* **Business Rules**: `BR-002`, `BR-003`, `BR-014`.
* **Exit Gate**: Attempting to assign a driver already engaged on an active load returns `409 Conflict`; expired medical card or driver license blocks dispatch unless overridden with a logged supervisor justification.

---

### Phase 4: Accounting, Invoicing & Payroll
* **Dependencies**: Phases 2, 3 | **Complexity**: High
* **Scope**:
  - POD Review Queue: Ingests uploaded POD, extracts/verifies signature and delivery stamp, transitions load from `POD Received` to `POD Verified` and `Ready to Invoice`.
  - Invoicing Engine: Line items (base freight, fuel surcharge, detention, layover, lumper).
  - Invoice Approval Workflow: Creator cannot self-approve invoices exceeding configurable tenant threshold.
  - Payment Recording & Allocations: Partial payments, check/ACH/factoring allocations.
  - Driver Payroll & Settlement: Calculates gross pay (mileage, percentage of load, accessorials), deductions (fuel card, insurance, advances), and generates settlement statements.
* **MySQL Tables**:
  - `invoices`, `invoice_items`, `invoice_payments`, `payment_allocations`, `driver_settlements`, `settlement_items`, `settlement_deductions`, `financial_transactions`, `factoring_companies`, `factoring_schedules`.
* **Routes & Endpoints**:
  - `INV-01`: `GET|POST /invoices` (Draft invoice creation)
  - `INV-02`: `POST /invoices/{invoice}/approve`
  - `INV-03`: `POST /invoices/{invoice}/send`
  - `PAY-01`: `POST /payments` (With `Idempotency-Key` header)
  - `PAY-02`: `POST /payments/{payment}/allocate`
  - `PRL-01`: `GET|POST /payroll/settlements`
  - `PRL-02`: `POST /payroll/settlements/{settlement}/finalize`
* **Blade Screens**:
  - `SCR-060`: Invoicing Dashboard (Drafts, Pending Approval, Sent, Past Due)
  - `SCR-061`: Invoice Editor & Accessorial Fee Calculator
  - `SCR-062`: Payment Processing & Cash Allocation Screen
  - `SCR-063`: POD Verification & Billing Review Queue
  - `SCR-070`: Driver Settlement Payroll Workbench
* **Business Rules**: `BR-005`, `BR-006`, `BR-007`, `BR-008`, `BR-009`, `BR-010`.
* **Exit Gate**: Invoice creation rejects without verified POD (unless customer contract specifies exemption); duplicate active invoice on same load returns `409 Conflict`; settlement generation is locked to one per driver per pay period.

---

### Phase 5: Fleet, Safety & Maintenance
* **Dependencies**: Phase 2 | **Complexity**: Medium
* **Scope**:
  - Preventative maintenance schedules (mileage-based and engine-hour-based).
  - Work Order lifecycle: `Open`, `In Progress`, `Waiting for Parts`, `Completed`.
  - Vehicle Inspection Reports (DVIR): Pre-trip and post-trip defect recording.
  - Safety incident tracking: Collisions, roadside inspection citations, drug/alcohol test tracking.
* **MySQL Tables**:
  - `maintenance_schedules`, `work_orders`, `work_order_items`, `vehicle_inspections`, `inspection_defects`, `safety_incidents`, `driver_drug_tests`.
* **Routes & Endpoints**:
  - `MNT-01`: `GET|POST /maintenance/work-orders`
  - `MNT-02`: `POST /maintenance/work-orders/{workOrder}/complete`
  - `SAF-01`: `GET|POST /safety/incidents`
  - `INS-01`: `POST /inspections/dvir`
* **Blade Screens**:
  - `SCR-080`: Fleet Maintenance Schedule & Service Due Alerts
  - `SCR-081`: Work Order Management Screen
  - `SCR-082`: Safety & Compliance Command Center (DVIR logs, violations)
* **Business Rules**: `BR-014`.
* **Exit Gate**: Unresolved critical inspection defect or overdue preventative maintenance automatically flags truck as `Out of Service` and disallows dispatch assignment.

---

### Phase 6: Portals & Mobile Experience
* **Dependencies**: Phases 3, 4 | **Complexity**: High
* **Scope**:
  - **Driver Web PWA**: Blade layout optimized for touch/mobile devices with offline queue (local IndexedDB caching), stop departure/arrival logging, camera capture for BOL/POD upload.
  - **Customer / Shipper Portal**: Restricted tenant-authenticated Blade view showing only that customer's active loads, tracking map, and invoices.
  - **Broker / Carrier Portal**: Document retrieval, load tracking, and invoice status inquiry.
* **MySQL Tables**:
  - `portal_users`, `portal_access_tokens`, `driver_mobile_sessions`, `driver_offline_events`, `portal_activity_logs`.
* **Routes & Endpoints**:
  - `DRV-M01`: `GET /driver/app` (Blade mobile shell)
  - `DRV-M02`: `POST /driver/loads/{load}/stop-action`
  - `DRV-M03`: `POST /driver/loads/{load}/upload-pod`
  - `POR-01`: `GET /portal/shipper/loads`
* **Blade Screens**:
  - `SCR-100`: Driver Mobile Dashboard (Current load, next stop, click-to-navigate)
  - `SCR-101`: Driver Mobile Camera POD Upload Screen
  - `SCR-110`: Shipper External Portal (Load visibility, download POD/invoice)
* **Exit Gate**: Driver can record stop arrivals and upload photos on mobile with zero hydration errors; shipper cannot see loads of other customers within the same tenant.

---

### Phase 7: Integrations & EDI Gateway
* **Dependencies**: Phases 2, 3, 4 | **Complexity**: High
* **Scope**:
  - Inbound & Outbound Webhook Engine with cryptographic signatures (HMAC-SHA256) and replay protection.
  - EDI X12 Engine:
    - **EDI 204**: Motor Carrier Load Tender (Inbound load generation)
    - **EDI 990**: Response to a Load Tender (Accept/Decline)
    - **EDI 214**: Transportation Carrier Shipment Status Message (Outbound tracking milestones)
    - **EDI 210**: Motor Carrier Freight Details and Invoice (Outbound billing)
    - **EDI 997**: Functional Acknowledgment (Bidirectional validation)
  - ELD / Telematics Integrations (Samsara, Motive) for live hours of service and odometer readings.
* **MySQL Tables**:
  - `edi_partners`, `edi_profiles`, `edi_transactions`, `edi_segments`, `webhook_endpoints`, `webhook_deliveries`, `eld_integrations`.
* **Routes & Endpoints**:
  - `EDI-01`: `POST /edi/inbound/{partner}`
  - `EDI-02`: `GET /edi/transactions`
  - `INT-01`: `POST /webhooks/eld/{provider}`
* **Blade Screens**:
  - `SCR-120`: EDI Partner Configuration & Mapping Screen
  - `SCR-121`: Inbound/Outbound EDI Transaction Log & Raw Viewer
* **Business Rules**: `BR-015`.
* **Exit Gate**: Ingesting the same EDI transaction or webhook payload twice produces exactly one side effect (`Idempotency-Key` or hash match).

---

### Phase 8A: AI Intelligence - Text Core
* **Dependencies**: Phases 2–7 | **Complexity**: Very High
* **Scope**:
  - **Model I (Negotiation Agent)**: Fine-tuned Llama 3B evaluating inbound freight broker emails/messages, extracting lane terms, calculating operating floor cost, and drafting counter-offers.
  - **Floor Rate Guardrail (BR-016)**: Deterministic code verifies that proposed rate $\ge$ `Total Cost Per Mile + Min Target Margin`. Overrides any hallucinated or lower LLM offer.
  - **Equipment Lock Guardrail (BR-017)**: Rejects commitment unless available asset is confirmed in the TMS.
  - **Model II (Inbound Q&A / RAG)**: Answers broker/shipper status inquiries strictly from verified database records.
  - **Strict Grounding Rule (BR-018 & BR-019)**: If data is missing or unverified, Model II must return the exact deterministic response: *"I do not have access to that information in our system at this moment."*
  - **Load Acquisition & Dispatch Scorer**: Deterministic mathematical model scoring loads to minimize empty deadhead miles.
  - **Accounting OCR Review Agent**: Auto-extracts line items from rate confirmations and PODs; routes confidence scores $< 0.85$ to human review queue (`BR-020`).
* **MySQL Tables**:
  - `ai_sessions`, `negotiation_turns`, `guardrail_events`, `fallback_events`, `load_scoring_rules`, `ocr_extractions`, `ai_recommendations`, `ai_approvals`.
* **Routes & Endpoints**:
  - `AGT-01`: `POST /ai/negotiation/start`
  - `AGT-02`: `POST /ai/negotiation/turn`
  - `AGT-03`: `POST /ai/inbound/query`
  - `AGT-04`: `GET /ai/dispatch/scored-candidates`
  - `AI-01`: `POST /ai/copilot/chat`
  - `AI-02`: `POST /ai/approvals/{id}/action`
* **Blade Screens**:
  - `SCR-130`: AI Command Center (Live negotiations, floor overrides, sentiment)
  - `SCR-131`: Human-in-the-Loop Review Queue (Low-confidence OCR, high-risk approvals)
* **Business Rules**: `BR-012`, `BR-013`, `BR-016`, `BR-017`, `BR-018`, `BR-019`, `BR-020`.
* **Exit Gate**: 100% compliance across 150 floor-rate boundary tests; 100% compliance on 50 ungrounded/missing data queries returning exact fallback phrase.

---

### Phase 8B: AI Intelligence - Voice & Hardening
* **Dependencies**: Phase 8A | **Complexity**: Very High
* **Scope**:
  - Twilio Voice Webhook integration with bi-directional audio streaming.
  - Faster-Whisper Speech-to-Text (STT) layer running locally or on GPU nodes.
  - Streaming Text-to-Speech (TTS) pipeline achieving $< 2.0$ seconds total turnaround.
  - Inbound Call Triage: Recognizes caller phone number against driver/broker records; routes check calls to Model II.
  - Resilience: Automatic call reconnect on network drop; automatic SMS fallback containing confirmed information.
* **MySQL Tables**:
  - `voice_calls`, `voice_recordings`, `voice_transcripts`, `voice_events`.
* **Routes & Endpoints**:
  - `AGT-07`: `POST /voice/twilio/incoming`
  - `AGT-08`: `POST /voice/twilio/stream`
  - `AGT-09`: `POST /voice/twilio/status`
* **Blade Screens**:
  - `SCR-140`: Voice Intelligence Monitor (Live calls, real-time transcript streaming)
* **Exit Gate**: Roundtrip latency from caller speech end to speech output start is under 2.0 seconds; voice call disconnect sends automated SMS status fallback.

---

### Phase 9: Enterprise Scale & Automation
* **Dependencies**: All preceding phases | **Complexity**: High
* **Scope**:
  - Enterprise SSO (SAML 2.0 / Okta / Azure AD).
  - Automation Rule Engine: Configurable `When [Event] And [Condition] Then [Action]` (e.g., auto-dispatch dedicated lane if driver matches).
  - MySQL database read-replica configuration for reporting and analytics.
  - High-volume load board optimization (database partitioning for `tracking_events` and `audit_logs`).
  - Disaster recovery verification: Tested point-in-time recovery with RPO $< 15$ minutes and RTO $< 4$ hours.
* **MySQL Tables**:
  - `automation_rules`, `automation_logs`, `sso_providers`.
* **Routes & Endpoints**:
  - `AUT-01`: `GET|POST /admin/automation-rules`
  - `RPT-01`: `GET /reports/financial-summary`
* **Blade Screens**:
  - `SCR-160`: Visual Automation Rule Builder
  - `SCR-170`: Executive Analytics & Fleet KPI Dashboard
* **Exit Gate**: 99.9% uptime validation; load testing sustains 2,500 concurrent users with p95 response time $< 400$ ms.

---

## 5. Week 1 Implementation Sprint (Platform Foundation)

Everything in Logimind-AI depends on knowing **who is calling**, **which tenant they belong to**, and **what they are permitted to do**. Week 1 delivers **Phase 1 exclusively**.

```
Day 1 (Mon):  Project Skeleton (Laravel, MySQL 8, Redis, Blade/Tailwind kit)
Day 2 (Tue):  Identity Schema & Migrations (UUIDs, tenant scopes, audit trail)
Day 3 (Wed):  Authentication & MFA (Sessions, lockout, device list, TOTP)
Day 4 (Thu):  Tenant, Permission & Audit Services (19 roles, deny-wins engine)
Day 5 (Fri):  Platform Super Admin & Break-Glass Impersonation + CI Exit Verification
```

### Day 1: Project Skeleton & Tooling
* Configure `.env` for MySQL 8.x database connection, Redis session/cache drivers.
* Install required packages: `pragmarx/google2fa-laravel` (MFA), `pestphp/pest`.
* Establish Blade Master Layout (`resources/views/layouts/app.blade.php`), compiling Tailwind CSS v4 and Alpine.js via Vite.
* Create Docker Compose stack for app, MySQL 8, and Redis.

### Day 2: MySQL Identity Schema Migrations
* Create migrations with UUID primary keys and `organization_id`:
  1. `create_organizations_table` (id, name, slug, dot_number, mc_number, status, softDeletes, timestamps)
  2. `create_organization_settings_table` (id, organization_id, settings JSON, timestamps)
  3. `create_users_table` (id, organization_id, first_name, last_name, email, password, mfa_secret, mfa_enabled, status, softDeletes, timestamps)
  4. `create_roles_table` & `create_permissions_table` (Standardized role and permission keys)
  5. `create_user_roles_table` & `create_user_permissions_table` (Supports direct grant & deny flags)
  6. `create_audit_logs_table` (id, organization_id, actor_id, action, auditable_type, auditable_id, old_values JSON, new_values JSON, ip_address, flags JSON, created_at)
  7. `create_login_attempts_table` (id, email, ip_address, success, user_agent, created_at)

### Day 3: Authentication & Security Engine
* `AUTH-01`: Standard login with rate limiting (20 attempts/minute).
* `AUTH-02`: TOTP MFA verification challenge for administrative and financial roles.
* Session management: Active device tracker and remote session revocation (`SCR-150`).
* Account lockout after 5 consecutive failed attempts; audit logged immediately.

### Day 4: Tenant Scope, Permission Service & Seeder
* Implement `BelongsToTenant` trait and `TenantScope` applying `where('organization_id', $tenantId)` automatically to all Eloquent models.
* Implement `PermissionService`:
  ```php
  // Deny wins logic
  public function hasPermission(User $user, string $permission): bool
  {
      if ($user->hasDirectDeny($permission)) {
          return false;
      }
      return $user->hasDirectGrant($permission) || $user->hasRolePermission($permission);
  }
  ```
* Seed the permission catalogue and the **19 Default Roles**:
  1. Platform Super Administrator (Platform level)
  2. Organization Owner
  3. Operations Director
  4. Dispatch Supervisor
  5. Lead Dispatcher
  6. Dispatcher
  7. Driver / Owner-Operator
  8. Safety & Compliance Director
  9. Safety Manager
  10. Fleet Maintenance Manager
  11. Shop Mechanic
  12. Chief Financial Officer
  13. Billing & Invoicing Specialist
  14. Accounts Receivable Specialist
  15. Payroll Specialist
  16. Account Manager (Sales)
  17. Freight Broker / Agent
  18. Customer / Shipper Representative
  19. Read-Only Auditor

### Day 5: Platform Super Admin & Exit Checks
1. **Seed First Super Admin**: CLI command `php artisan tms:create-super-admin` with mandatory MFA enrollment.
2. **Organization Provisioning**: Endpoint/command creating organization, owner, settings, and generating temporary setup link.
3. **Break-Glass Impersonation**:
   - Super Admin submits formal tenant access request with required justification reason and time limit (max 120 mins).
   - Impersonation session generates explicit badge in UI and writes every operation to `audit_logs` with flag `break_glass_impersonation: true`.
   - Access history is visible to the tenant owner in `SCR-152`.

---

## 6. Step-by-Step Post-Week-1 Build Order

| Step | Module / Deliverable | Strategic Prerequisite | Validation Checkpoint |
| :---: | :--- | :--- | :--- |
| **1** | Org Settings, User Mgmt (`USR-01`), Roles (`ROL-01`), Blade UI (`SCR-150`) | Week 1 Foundation | Owner can invite staff; custom role with user-level override behaves correctly |
| **2** | Blade UI Kit: Command Palette, Tables, Filters, Modals, Responsive Navigation | Step 1 | User only sees navigation links for permissions they possess |
| **3** | Document Service: Secure Upload, S3 signed URLs, Permission Inheritance | Step 2 | Direct S3 access forbidden; access tokens respect parent record permissions |
| **4** | Master Data: Customers, Addresses, Fleet (Trucks/Trailers), Drivers | Step 3 | CRUD forms validate clean; sensitive SSN/Bank details encrypted |
| **5** | Loads & Stops Auto-numbering, 20-State Machine Engine (`BR-004`) | Step 4 | Attempted illegal state jump returns `422` with list of allowed targets |
| **6** | POD Upload, OCR Parsing Pipeline, Billing Review Queue | Step 5 | Unreadable or unverified POD blocks invoice generation |
| **7** | Dispatch Board, Assignment Service, Conflict Engine (`BR-002`) | Step 5 | Attempting overlapping driver assignment immediately aborts with `409` |
| **8** | GPS Tracking, Geofence Engine, Leaflet/MapLibre Realtime Map | Step 7 | Geofence entry triggers arrival notification; latency under 5 seconds |
| **9** | Invoicing Engine, Approval Gate, Cash Allocations (`BR-005`–`BR-009`) | Step 6 | Duplicate active invoice rejected; creator cannot self-approve above limit |
| **10** | Driver Payroll Settlements & Payee Deductions (`BR-008`) | Step 9 | One final settlement statement generated per driver per pay cycle |
| **11** | Fleet Safety, DVIR Defect Logs, Maintenance Scheduling | Step 5 | Overdue maintenance or safety defect automatically prevents load assignment |
| **12** | Driver Blade Mobile PWA & Shipper/Broker Portals | Steps 7, 9 | Driver can advance stops and upload POD on smartphone with offline buffer |
| **13** | Webhooks & EDI Gateway (204, 210, 214, 997) (`BR-015`) | Steps 5, 9 | Identical EDI message ingested twice produces single idempotent effect |
| **14** | AI Layer: Model I Floor Guardrail (`BR-016`), Model II Fallback (`BR-018`) | Step 4, 13 | Floor check overrides sub-margin offer; missing data returns exact sentence |
| **15** | Voice Engine (Twilio + Whisper) & Enterprise Hardening | Step 14 | Turnaround latency under 2.0s; disaster recovery drill meets targets |

---

## 7. The 20-State Load Lifecycle & State Machine Specification

Every load record in Logimind-AI progresses through an audited 20-state finite state machine.

```
[Draft] ──────────► [Quoted] ──────────► [Booked]
   │                                        │
   └────────────────────────────────────────┘
                       │
                       ▼
                   [Planned] ◄──────────────┐ (Revert)
                       │                    │
                       ▼                    │
                  [Assigned] ───────────────┤ (Revert)
                       │                    │
                       ▼                    │
                  [Dispatched] ─────────────┘
                       │
                       ▼
             [En Route To Pickup]
                       │
                       ▼
                  [At Pickup]
                       │
                       ▼
                   [Loaded]
                       │
                       ▼
                 [In Transit] ◄────────► [Exception] (Returns to prior status)
                       │
                       ▼
                 [At Delivery]
                       │
                       ▼
                  [Delivered]
                       │
                       ▼
                [POD Pending]
                       │
                       ▼
                [POD Received]
                       │
                       ▼
                [POD Verified]
                       │
                       ▼
              [Ready To Invoice]
                       │
                       ▼
                  [Invoiced]
                       │
                       ▼
                    [Paid]
```

### State Machine Transition Rules
| Category | Definition & Constraints |
| :--- | :--- |
| **Valid Forward Transitions** | `Draft` $\rightarrow$ `Quoted` $\rightarrow$ `Booked` (or `Draft` directly to `Booked`).<br>`Booked` $\rightarrow$ `Planned` $\rightarrow$ `Assigned` $\rightarrow$ `Dispatched` $\rightarrow$ `En Route To Pickup` $\rightarrow$ `At Pickup` $\rightarrow$ `Loaded` $\rightarrow$ `In Transit` $\rightarrow$ `At Delivery` $\rightarrow$ `Delivered` $\rightarrow$ `POD Pending` $\rightarrow$ `POD Received` $\rightarrow$ `POD Verified` $\rightarrow$ `Ready To Invoice` $\rightarrow$ `Invoiced` $\rightarrow$ `Paid`. |
| **Valid Backward / Exception Transitions** | `Assigned` and `Dispatched` may revert back to `Planned` if driver is removed.<br>`In Transit` may move to `Exception` (e.g., breakdown, weather); resolving exception returns load to its prior active status.<br>`Cancelled` can be reached from `Draft`, `Quoted`, `Booked`, `Planned`, `Assigned`, or `Dispatched`. |
| **Strictly Forbidden Transitions** | Moving directly from `Booked` to `Dispatched` (skipping assignment).<br>Any transition out of `Paid` or `Cancelled` (terminal states).<br>Reverting `Invoiced` to an earlier status (invoice must be voided or credited first).<br>Violations return **`422 Unprocessable Entity`** with JSON `{ "error": "Invalid transition", "allowed_transitions": [...] }`. |
| **Role Permissions** | **Dispatcher**: Moves `Booked` through `Delivered`.<br>**Driver (Mobile Web/PWA)**: Moves `En Route To Pickup`, `At Pickup`, `Loaded`, `In Transit`, `At Delivery`, `Delivered`.<br>**System Automation**: Moves `Delivered` $\rightarrow$ `POD Pending` $\rightarrow$ `POD Received` $\rightarrow$ `POD Verified` $\rightarrow$ `Ready To Invoice`.<br>**Accounting**: Moves `Ready To Invoice` $\rightarrow$ `Invoiced` $\rightarrow$ `Paid`. |
| **Automatic Event Triggers** | Geofence entry confirmation triggers suggestion for `At Pickup` / `At Delivery`.<br>OCR verification of POD automatically transitions `POD Received` $\rightarrow$ `POD Verified` $\rightarrow$ `Ready To Invoice`.<br>Full payment allocation marks load as `Paid`. |
| **Audit Hook** | Every transition inserts an entry into `load_status_history` and `audit_logs` with actor ID, timestamp, old state, new state, and geographical coordinates (if triggered by driver device). |

---

## 8. Complete Business Rules Engine (BR-001 to BR-020)

| Rule ID | Name | Architectural Enforcement |
| :--- | :--- | :--- |
| **BR-001** | Multi-Tenant Data Isolation | MySQL composite keys with `organization_id`, Eloquent `TenantScope`, zero tenant inputs allowed from client. |
| **BR-002** | Driver Conflict Prevention | `DispatchService` checks for active assignments before booking; returns `409 Conflict` on overlap. |
| **BR-003** | Driver & Vehicle Safety Lock | Expired CDL, medical certificate, or insurance halts dispatch. Overridable only by Safety Director with logged rationale. |
| **BR-004** | State Machine Invariance | Handled in `LoadStateMachine` service; illegal transitions fail with HTTP 422. |
| **BR-005** | Single Active Invoice | MySQL unique index: `UNIQUE(organization_id, load_id, status)` where status != 'Void'. Returns `409 Conflict` on duplicate. |
| **BR-006** | POD Requirement for Billing | Invoicing requires `is_pod_verified = true` unless customer has `exempt_pod_requirement = true`. |
| **BR-007** | Invoice Immutability | Approved invoices cannot be altered; financial adjustments require debit or credit memos. |
| **BR-008** | Single Driver Settlement | Unique constraint on `(organization_id, driver_id, pay_period_start, pay_period_end)`. |
| **BR-009** | Payment Allocation Limit | Sum of payment allocations cannot exceed total amount of received payment check/wire. |
| **BR-010** | Financial Audit Trail | All adjustments to invoices, payments, and settlements are permanently logged to `financial_transactions`. |
| **BR-011** | Document Access Inheritance | Documents inherit permission requirements of parent Load or Customer record. |
| **BR-012** | AI Request Context | AI agents execute queries strictly using the requesting user's RBAC scope. |
| **BR-013** | AI High-Risk Gate | High-risk AI proposals (rate confirmations, dispatch commitments) require human approval button click. |
| **BR-014** | Maintenance Availability Lock | Overdue critical preventative maintenance or open DVIR defects flag truck as unavailable for dispatch. |
| **BR-015** | Idempotent Integrations | Webhooks and EDI transactions verify payload SHA-256 hash or `Idempotency-Key` header before processing. |
| **BR-016** | Negotiation Floor Rate Rule | In Model I, hardcoded Python/PHP guardrail replaces any quote below `Cost Per Mile + Margin` with floor rate. |
| **BR-017** | Equipment Lock Rule | Model I cannot accept or commit to a broker quote without confirmed available asset in database. |
| **BR-018** | Inbound Factual Grounding | Model II answers strictly from verified database records retrieved via RAG. |
| **BR-019** | Zero Speculation Rule | Agents never estimate or extrapolate ETAs or driver locations; returns exact fallback string on missing data. |
| **BR-020** | OCR Confidence Threshold | Rate Con / POD OCR extractions with confidence score $< 0.85$ are flagged for manual human review. |

---

## 9. Blade UI/UX Kit & Frontend Architectural Standard

To maintain software quality and eliminate frontend chaos across all 21 modules, all Blade views conform to a unified component design kit:

```
resources/views/
├── components/
│   ├── app-layout.blade.php           # Global authenticated layout
│   ├── navigation.blade.php           # Permission-aware sidebar & header
│   ├── command-palette.blade.php      # Ctrl+K spotlight modal (Alpine.js)
│   ├── table/
│   │   ├── container.blade.php        # Responsive table container
│   │   ├── header.blade.php           # Sortable table header
│   │   └── cell.blade.php             # Consistent typography/padding
│   ├── badge.blade.php                # Status pill (20 load states color-mapped)
│   ├── modal.blade.php                # Accessible dialog (Alpine.js)
│   ├── slide-over.blade.php           # Contextual drawer for assignment/detail
│   └── form/
│       ├── input.blade.php            # Form inputs with inline validation
│       ├── select.blade.php           # Searchable select component
│       └── money.blade.php            # USD currency input formatter
└── pages/
    ├── loads/                         # Load board, builder, detail views
    ├── dispatch/                      # Dispatch board & tracking map
    ├── billing/                       # Invoices, cash allocation, POD review
    └── settings/                      # Tenant settings, users, audit logs
```

### Command Palette (`Ctrl/Cmd + K`)
* Global Alpine.js modal accessible from any screen.
* Allows dispatchers to jump directly to Load IDs (`LD-2026-0042`), Drivers, Customers, or trigger actions (`Create New Load`, `Log Safety Incident`).

### Permission-Aware Blade Directives
```blade
{{-- resources/views/components/navigation.blade.php --}}
@canPermission('loads.dispatch.view')
    <a href="{{ route('dispatch.board') }}" class="nav-item">Dispatch Board</a>
@endcanPermission

@canPermission('invoices.billing.create')
    <a href="{{ route('invoices.create') }}" class="nav-item">Create Invoice</a>
@endcanPermission
```

---

## 10. Complete Route & API Catalogue

### Web Routes (Blade Views)
| Route Name | Method | URI | Description | Gate / Permission |
| :--- | :---: | :--- | :--- | :--- |
| `login` | `GET` | `/login` | Render login form | Guest |
| `mfa.challenge` | `GET` | `/mfa/challenge` | Render TOTP verification view | Auth (MFA Pending) |
| `dashboard` | `GET` | `/dashboard` | Executive / Operational dashboard | `auth` |
| `loads.index` | `GET` | `/loads` | Interactive Load Board (`SCR-010`) | `loads.view` |
| `loads.create` | `GET` | `/loads/create` | Load Builder & Stop Editor (`SCR-011`) | `loads.create` |
| `loads.show` | `GET` | `/loads/{load}` | Master Load Detail Page (`SCR-012`) | `loads.view` |
| `dispatch.board`| `GET` | `/dispatch` | Live Dispatch Board (`SCR-050`) | `dispatch.view` |
| `dispatch.map` | `GET` | `/dispatch/map` | Fleet Real-time GPS Tracking (`SCR-052`) | `tracking.view` |
| `invoices.index`| `GET` | `/invoices` | Invoicing Workbench (`SCR-060`) | `invoices.view` |
| `pod.review` | `GET` | `/billing/pod-review`| POD Verification Queue (`SCR-063`) | `pod.verify` |
| `payroll.index` | `GET` | `/payroll` | Driver Settlements & Deductions | `payroll.view` |
| `settings.index`| `GET` | `/settings` | System Settings & Users (`SCR-150`) | `settings.view` |

### REST API Endpoints (`/api/v1`)
| Identifier | Method | URI | Description | Key Business Rules |
| :--- | :---: | :--- | :--- | :--- |
| `AUTH-01` | `POST` | `/api/v1/auth/login` | Returns Sanctum Token | 20 req/min limit |
| `AUTH-02` | `POST` | `/api/v1/auth/mfa-verify` | Validates TOTP passcode | Enforced on admin/finance |
| `AUTH-03` | `POST` | `/api/v1/auth/logout` | Revokes current token | Audit logged |
| `LOD-01` | `GET` | `/api/v1/loads` | Paginated load listing with filters | Scoped by tenant |
| `LOD-02` | `POST` | `/api/v1/loads` | Create load record | Generates `LD-YYYYMM-XXXX` |
| `LOD-03` | `PUT` | `/api/v1/loads/{id}` | Update load details | Rejects if state is Invoiced |
| `LOD-04` | `POST` | `/api/v1/loads/{id}/status` | Execute state machine transition | Strict `BR-004` enforcement |
| `DSP-01` | `POST` | `/api/v1/dispatch/assign` | Assign driver & equipment to load | Enforces `BR-002`, `BR-003` |
| `TRC-01` | `POST` | `/api/v1/tracking/ping` | Mobile GPS coordinate ingestion | Geofence arrival check |
| `INV-01` | `POST` | `/api/v1/invoices` | Generate draft invoice | Enforces `BR-005`, `BR-006` |
| `INV-02` | `POST` | `/api/v1/invoices/{id}/approve` | Formal invoice approval | Enforces segregation of duties |
| `PAY-01` | `POST` | `/api/v1/payments` | Record received payment (Check/ACH)| Requires `Idempotency-Key` |
| `PRL-01` | `POST` | `/api/v1/payroll/settlements`| Calculate driver pay statement | Enforces `BR-008` |
| `EDI-01` | `POST` | `/api/v1/edi/inbound/{partner}`| EDI X12 transaction intake | Idempotent transaction hash |
| `AGT-01` | `POST` | `/api/v1/ai/negotiation/turn` | Broker email negotiation turn | Enforces `BR-016`, `BR-017` |
| `AGT-03` | `POST` | `/api/v1/ai/inbound/query` | Status/ETA Q&A retrieval | Enforces `BR-018`, `BR-019` |

---

## 11. AI Agent Contract & Guardrail Architecture

Logimind-AI incorporates **five agents**: two fine-tuned LLM agents and three deterministic code agents.

```
       Incoming Trigger (Email / EDI / Webhook / UI Chat)
                             │
                             ▼
              RBAC Check & Tenant Scope Filter
              (Deny = Refuse Request & Log Alert)
                             │
                             ▼
         Query Permitted Data (Tenant-Scoped MySQL Context)
                             │
                             ▼
        ┌───────────────────────────────────────────────┐
        │            AGENT EXECUTION ENGINE             │
        │ • Model I:  Outbound Llama 3B QLoRA           │
        │ • Model II: Inbound Llama 3B + RAG            │
        │ • Dispatch: Deterministic Scoring Code        │
        │ • Revenue:  Operating Cost Analyzer           │
        │ • Accounts: Tesseract/AWS Textract OCR Parser │
        └───────────────────────┬───────────────────────┘
                                │
                                ▼
                   DETERMINISTIC GUARDRAIL GATE
        ┌───────────────────────────────────────────────┐
        │ 1. Floor Rate Check (BR-016): Quote >= Floor? │
        │ 2. Equipment Lock (BR-017): Asset confirmed?  │
        │ 3. Missing Data (BR-018): Grounded in MySQL?  │
        │ 4. OCR Confidence (BR-020): Score >= 0.85?    │
        └───────────────────────┬───────────────────────┘
                                │
                    Passes Guardrail Checks?
                  ┌─────────────┴─────────────┐
                  ▼                           ▼
                [YES]                       [NO]
                  │                           │
                  │              ┌────────────┴────────────┐
                  │              ▼                         ▼
                  │     Apply Hard Fallback      Route to Human Queue
                  │     • Replace rate w/ floor  (`SCR-131` Review Queue)
                  │     • Fixed string for Q&A
                  ▼
         Execute Action via Normal API (As the Requesting User)
                  │
                  ▼
         Audit Record Appended to `audit_logs`
```

### Deterministic Guardrail Implementation (PHP / Python)
```php
// App\Services\AI\Guardrails\FloorRateGuardrail.php
namespace App\Services\AI\Guardrails;

use App\Models\Load;

class FloorRateGuardrail
{
    public function evaluateQuote(Load $load, float $offeredRate): float
    {
        $costPerMile = $load->organization->settings->cost_per_mile ?? 2.10;
        $totalMiles = $load->total_miles;
        $minMarginPercent = $load->organization->settings->min_margin_percentage ?? 0.15;

        $operatingCost = $totalMiles * $costPerMile;
        $floorRate = $operatingCost * (1 + $minMarginPercent);

        if ($offeredRate < $floorRate) {
            // Hard override: Never commit below floor rate
            \App\Models\GuardrailEvent::create([
                'organization_id' => $load->organization_id,
                'load_id' => $load->id,
                'rule' => 'BR-016',
                'proposed_value' => $offeredRate,
                'enforced_value' => $floorRate,
                'action_taken' => 'RATE_OVERRIDDEN',
            ]);

            return round($floorRate, 2);
        }

        return $offeredRate;
    }
}
```

```php
// App\Services\AI\Guardrails\GroundedAnswerGuardrail.php
namespace App\Services\AI\Guardrails;

class GroundedAnswerGuardrail
{
    public const FALLBACK_STRING = 'I do not have access to that information in our system at this moment.';

    public function sanitizeResponse(?string $verifiedData, string $llmResponse): string
    {
        // BR-018 & BR-019: If no verified database record exists, return exact deterministic string
        if (empty($verifiedData)) {
            \App\Models\FallbackEvent::create([
                'organization_id' => auth()->user()->organization_id ?? null,
                'trigger_reason' => 'MISSING_VERIFIED_TMS_RECORD',
            ]);

            return self::FALLBACK_STRING;
        }

        return $llmResponse;
    }
}
```

---

## 12. Automated Acceptance Testing Matrix (Given / When / Then) & CI/CD Gates

All pull requests and commits run through an automated Pest PHP test suite. Passing these checks is required before merging:

```
[PR Created] ──► [Pest Unit Tests] ──► [Tenant Isolation Suite] ──► [RBAC Matrix] ──► [Pint Formatter] ──► [Merge]
```

| Feature / Rule | Given | When | Then |
| :--- | :--- | :--- | :--- |
| **Cross-Tenant Isolation** (`BR-001`) | Authenticated User in Organization A | Requests Load ID belonging to Organization B via URL or API | Response is strictly `404 Not Found`; security breach alert is logged to `audit_logs`. |
| **Dispatch Conflict** (`BR-002`) | Driver is currently assigned to an active load in state `En Route` | Dispatcher attempts to assign same driver to an overlapping load | System rejects with `409 Conflict`; no record is created in `dispatches`. |
| **Safety Compliance Lock** (`BR-003`) | Driver's CDL expired yesterday | Dispatcher attempts to assign driver to `Planned` load | Action blocked with `422`; error specifies expired CDL. |
| **State Machine Guard** (`BR-004`) | Load is currently in `Booked` status | Client submits PATCH requesting status update to `Dispatched` | System rejects with `422 Unprocessable Entity` listing allowed transitions (`Planned`). |
| **Duplicate Invoice Shield** (`BR-005`) | Active invoice exists for Load `LD-001` | User or automated process submits request to generate invoice for `LD-001` | System rejects with `409 Conflict`; returns existing invoice ID. |
| **POD Billing Gate** (`BR-006`) | Delivered load has unverified POD and customer is not exempt | User triggers invoice generation | Request fails with `422`; message indicates verified POD required. |
| **Invoice Immutability** (`BR-007`) | Invoice is in `Approved` status | User attempts to edit line-item amount | Update rejected with `403 Forbidden`; prompt suggests issuing Credit Memo. |
| **Invoice Segregation of Duties** | User creates draft invoice requiring manager approval | Same user clicks `Approve Invoice` | System rejects with `403 Forbidden` (`BR-010`). |
| **AI Permission Scoping** (`BR-012`) | User without `invoices.billing.view` queries Copilot for total revenue | User asks: *"What was our total billed revenue this week?"* | AI Copilot states permission denied; zero financial figures returned. |
| **Floor Rate Guardrail** (`BR-016`) | Model I evaluates broker rate of $1,400 for lane with $1,650 operating floor | Model I drafts email response | Guardrail overrides rate to $1,650; logs entry in `guardrail_events`. |
| **Grounded Inbound Fallback** (`BR-018`) | Broker queries ETA for load whose truck GPS has been offline for 4 hours | Model II processes query | Model II returns exact string: *"I do not have access to that information in our system at this moment."* |
| **Webhook Idempotency** (`BR-015`) | Webhook delivery arrives with payload ID `WH-998877` | Same payload is delivered again 10 seconds later | Second delivery returns `200 OK` (Duplicate ignored); processed exactly once. |
