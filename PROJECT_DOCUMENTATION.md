# ScamFree India — Complete Project Documentation

> **Audience:** Developers, tech leads, product managers, and onboarding engineers.  
> **Goal:** Explain *what* the system does in plain, human-friendly language while giving you the exact *technical* blueprint (architecture, workflows, database, APIs, security, and real bugs/tech debt spotted during analysis).

---

## 1. Project Overview

**ScamFree India** is a full-stack **Laravel 12 Case Management & Lead Intake CRM** built to help victims of financial fraud, cybercrime, stock market/advisory scams, and legal disputes.

In plain terms, the platform acts as the **central operations hub** for the team:
1. **Captures leads** from multiple channels — website forms, a custom WhatsApp bot (`whatsapp-web.js`), AI chatbots (powered by Google Gemini), social media webhooks, and bulk Excel imports.
2. **Converts leads into tracked cases** (`Scam` records with unique `track_id`s starting at `100001`), preventing duplicates and linking repeat callers back to their existing `Customer` profile.
3. **Moves cases through a structured multi-team pipeline** — **Sales → Drafting → Service** (with optional **Sub-Admin** oversight) — complete with status transition rules, file uploads, approvals, freeze/lock accountability, and nightly auto-unassignment.
4. **Gives victims a self-service Customer Portal** where they log in with their phone number + OTP to view progress and raise enquiries.
5. **Connects the internal team in real time** with a built-in chat window and Jitsi-based audio/video calling powered by **Laravel Reverb** (WebSockets) and **Livewire 3**.
6. **Manages adjacent websites/services** inside the same codebase, including a Lawyer & Specialization directory, Blog/CMS, dynamic App UI sections, VLTrading leads, Astrologer consultations, and a Velantrio Ventures chatbot endpoint (see [Section 9](#9-codebase-findings-bugs--technical-debt)).

### Codebase at a Glance
| Metric | Count |
| --- | --- |
| Eloquent Models (`app/Models/`) | 52 |
| Admin Controllers (`app/Http/Controllers/Admin/`) | 36 |
| API Controllers (`app/Http/Controllers/Api/`) | 9 |
| Service Classes (`app/Services/`) | 34 |
| Database Migrations (`database/migrations/`) | 63 |
| Artisan Commands (`app/Console/Commands/`) | 3 |
| Livewire Components (`app/Livewire/`) | 2 (`ChatWindow`, `ExcelImport`) |

---

## 2. System Architecture & Tech Stack

### High-Level Architecture

```mermaid
flowchart LR
    subgraph Channels["Intake & Public Channels"]
        Web["Public Website / Mobile Apps"]
        WA["WhatsApp Bot (Node.js / whatsapp-web.js)"]
        SM["Social Media Webhook"]
        Chat["AI Chatbot Visitors"]
        XLS["Bulk Excel Upload"]
    end

    subgraph App["Laravel 12 Core Application"]
        API["REST API (/api/*)"]
        WH["Webhooks (/webhook/*)"]
        Admin["Admin CRM (scamfreeindia.com)"]
        Cust["Customer Portal (user.scamfreeindia.com)"]
        LW["Livewire 3 (ChatWindow, ExcelImport)"]
        Svc["Actions / Services / Observers"]
        Jobs["Queue Worker & Scheduler"]
    end

    subgraph Data["Data & Realtime Infrastructure"]
        DB["MySQL Database"]
        Reverb["Laravel Reverb (WebSockets)"]
        Storage["Local/Public Storage (Uploads & Attachments)"]
    end

    subgraph External["External Services"]
        Gemini["Google Gemini API"]
        WATI["WATI WhatsApp API"]
        MSG91["MSG91 SMS API"]
        Jitsi["Jitsi Meet Rooms"]
    end

    Web --> API
    WA -->|"POST /api/whatsapp/lead"| API
    SM -->|"POST /webhook/social-media"| WH
    Chat -->|"POST /api/chat/ask, /chat, /chatbot"| API
    XLS --> LW

    API --> Svc
    WH --> Svc
    Admin --> Svc
    Cust --> Svc
    LW --> Svc

    Svc --> DB
    Svc --> Storage
    Svc --> Jobs
    Svc --> Gemini
    Jobs --> WATI
    Jobs --> MSG91
    LW <--> Reverb
    LW -.->|"CallSignaling"| Jitsi
```

### Technology Stack

| Layer | Technology / Package | Purpose |
| --- | --- | --- |
| **Backend** | PHP `^8.2`, Laravel `^12.0` | Core framework, routing, ORM, queues, scheduler |
| **Database** | MySQL (configurable in `.env`) | Relational storage; default timezone set to `Asia/Kolkata` |
| **Realtime** | Laravel Reverb `^1.0`, Laravel Echo `^2.3.4`, `pusher-js` | Private WebSocket channels for internal chat & call signaling |
| **Interactive UI** | Livewire `^3.7`, Blade, Tailwind CSS v4 (`@tailwindcss/vite`), Vite `^7.0.7` | Admin/customer UI, real-time chat, chunked Excel import |
| **DataTables & Forms** | `yajra/laravel-datatables-oracle`, `proengsoft/laravel-jsvalidation`, `diglactic/laravel-breadcrumbs` | Server-side paginated tables, client/server validation, navigation |
| **Excel & Media** | `maatwebsite/excel`, `laravolt/avatar` | Lead/case Excel imports & exports, auto-generated avatars |
| **Auth & Security** | `laravel/sanctum`, `spatie/laravel-permission`, `spatie/laravel-activitylog` | Token/session auth, RBAC, full audit logging |
| **Country/Phone** | `rinvex/countries` | Dial code resolution and country metadata |
| **Observability** | `laravel/pulse`, `laravel/telescope`, `laravel/pail` | Performance monitoring, request/job debugging, log tailing |
| **Testing** | Pest `^3.8`, PHPUnit, Mockery | Automated unit and feature tests |
| **WhatsApp Sidecar** | Node.js, `whatsapp-web.js`, Puppeteer, `axios`, `qrcode-terminal` | Self-hosted WhatsApp Web listener forwarding leads to Laravel |

---

## 3. Repository Structure

```text
scamfreeindia/
├── app/
│   ├── Actions/           # Single-purpose domain operations (assign, unassign, freeze, recycle, import)
│   ├── Console/Commands/  # Custom Artisan commands (scams:unassign, users:update-status, webhook test)
│   ├── Constants/         # Backed enums for Roles, Permissions, Settings, ActivityEvents, CacheKeys
│   ├── Contracts/         # Interfaces (e.g., WhatsappProfileContract, UserDetailTextContract)
│   ├── DTO/               # Typed data objects (DashboardStats, LoginPermit, DatetimeRange, Toast)
│   ├── Enums/             # Domain enums (ScamStatusType, EscalationStatus, WatiTemplateName, etc.)
│   ├── Events/            # Broadcast events (MessageSent, CallSignal)
│   ├── Exports/           # Excel export definitions (ScamExport)
│   ├── Facades/           # Custom facade (CustomerAuth)
│   ├── Filters/           # Query filter classes (ScamFilter, CustomerEnquiryFilter)
│   ├── Foundation/        # Base classes (Controller, Model, FormRequest, Command, Sidebar)
│   ├── Helpers/           # Global helper functions (autoloaded via composer.json)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/     # 36 controllers powering the CRM dashboard
│   │   │   ├── Api/       # 9 REST API controllers (leads, blogs, chatbot, lawyers, reports)
│   │   │   ├── Customer/  # Customer OTP login & enquiry portal
│   │   │   ├── Webhook/   # Legacy/unwired WatiBot & Manychat controllers
│   │   │   ├── Webhooks/  # Active SocialMediaWebhookController
│   │   │   └── ChatbotController.php # Gemini lead-capture chatbot (Velantrio prompt)
│   │   ├── Middleware/    # AdminAccessMiddleware, CustomerAuth/Guest, DisableBrowserCacheStore
│   │   └── Requests/      # Form request validation classes
│   ├── Imports/           # Excel import mapping (ScamFileImport)
│   ├── Jobs/              # Background jobs (SendOtpToCustomer, SendAssignMessageToCustomer)
│   ├── Libraries/         # Third-party API clients (WatiWhatsapp, Sms/MSG91, AdminMenu)
│   ├── Livewire/          # ChatWindow (realtime chat + video) & ExcelImport (chunked uploader)
│   ├── Mail/              # ContactReceived mailable
│   ├── Models/            # 52 Eloquent models (+ Scopes/NonRecycledScope)
│   ├── Notifications/     # 8 notifications (assignment, escalation, hold reminder, registration)
│   ├── Observers/         # ScamLeadObserver (shared across 3 lead models), ScamRegistrationObserver
│   ├── Providers/         # App, Alias, Blade, Facade, Telescope service providers
│   ├── Services/          # 34 business logic services (ScamService, ScamLeadService, ChatbotService...)
│   ├── Support/           # CustomerAuthManager
│   ├── Traits/            # Reusable traits (HasPhoneNumber, EnumSupport, ModelSupport)
│   ├── Utilities/         # Helpers for HTML, Memory, Structure, Validation, Tinker
│   └── View/              # AdminSidebar builder & ScamTable helper
├── bootstrap/app.php      # Route registration, middleware aliases, CSRF exceptions
├── config/                # Laravel & package configs (auth, broadcasting, reverb, services, settings)
├── database/
│   ├── migrations/        # 63 schema migrations (Dec 2025 – Dec 2026)
│   └── seeders/           # 14 seeders (roles, permissions, statuses, types, states, UI data)
├── resources/
│   ├── js/                # Vite entry (app.js, bootstrap.js, echo.js)
│   ├── css/               # Tailwind v4 entry (app.css)
│   └── views/             # Admin Blade views, customer portal, Livewire views, emails, errors
├── routes/                # web.php, admin.php, customer.php, api.php, console.php, channels.php
├── tests/                 # Pest test suite (minimal coverage currently)
└── whatsapp-bot/          # Standalone Node.js WhatsApp Web bot
```

> **Note:** The project root also contains several one-off debug scripts (`check_counts.php`, `check_notification.php`, `debug_customer.php`, `dump_records.php`, `inspect_scam_1115.php`, `prepare_fallback_test.php`, `test-timezone.php`), `artisan_list.txt`, and `Recycle Bin - Shortcut.lnk`. These are non-production artifacts and are flagged in Section 9.

---

## 4. Core Domains & Business Workflows

### 4.1 Lead-to-Case Lifecycle

```mermaid
flowchart TD
    A["Incoming Lead<br/>(Website / WhatsApp / AI Chatbot / API / Excel)"] --> B{"Bypassed Phone?"}
    B -- Yes --> Z["Ignored Silently"]
    B -- No --> C{"Existing Customer?"}
    C -- "Yes (WhatsApp)" --> D["Create CustomerEnquiry<br/>& Notify Assigned Staff"]
    C -- "No" --> E["Save Lead<br/>(ScamLead / LawyerLead / VltradingLead)"]
    E --> F["ScamLeadObserver<br/>Sanitize name, set dial code,<br/>sync duplicate & existing_customer_id"]
    F --> G["Admin Transfers Lead<br/>(Single or Bulk)"]
    G --> H["Create Customer (if new)<br/>& Scam Case (track_id = 100000 + id)"]
    H --> I["Sales Stage<br/>(Assign → Call/Follow-up → Hold / Not Interested / Registered)"]
    I -->|"Registered (Approval + File + Amount)"| J["Drafting Stage<br/>(First Call Done → Case Discussed → Drafting in Progress)"]
    J --> K["Service Stage / Closure<br/>(Closed = Locked & Capped)"]
```

#### How Leads Work
- **Three isolated lead tables** share the same model logic via inheritance:
  - `ScamLead` (`scam_leads`) — primary scam/fraud leads.
  - `LawyerLead` (`lawyer_leads`) — **extends `ScamLead`**, linked to `ProblemType` and optional `Lawyer`.
  - `VltradingLead` (`vltrading_leads`) — **extends `ScamLead`**, dedicated to VLTrading inquiries.
- All three are observed by **`ScamLeadObserver`**, which on creation/save/delete:
  1. Normalizes Indian phone/country codes (`in` / `+91`).
  2. Rejects any phone listed in `config('settings.bypassed_phone_numbers')`.
  3. Strips webhook placeholder names like `{{name}}` and `{{full_name}}`.
  4. Syncs `is_duplicate`, `existing_customer_id`, and validation error flags.
- **WhatsApp Lead Ingestion (`POST /api/whatsapp/lead`):**
  - Checks bypassed numbers.
  - Hardcodes `scam_source_id = 2` (WhatsApp).
  - If the caller already exists in `customers`, records a **`CustomerEnquiry`** instead of creating a duplicate lead.
  - Includes a **1-minute debounce** window so rapid back-to-back messages update the latest lead instead of spamming duplicates.
- **Bulk Excel Import (`app/Livewire/ExcelImport.php`):**
  - Accepts spreadsheet uploads, normalizes Facebook-prefixed numbers (`p:+91...`), parses shorthand loss amounts (`100k`, `1m`, `2l`), and caches up to the full dataset for 30 minutes.
  - Lets staff edit faulty rows inline in a modal before importing in transactional chunks (`100` for selected rows, `200` for `importAll()`).
  - Hardcodes `scam_type_id = 8` and uses source slug `excel_sheet_import`.

### 4.2 Scam Case (`Scam`) Lifecycle & Automation

The `Scam` model (`app/Models/Scam.php`) is the heart of the CRM:
- **Global Scope:** `NonRecycledScope` hides recycled cases by default.
- **Tracking Number:** `track_id` is auto-set on creation to `100000 + id`.
- **Duplicate Tracking:** Automatically marks `is_duplicate = true` if another `Scam` exists for the same `customer_id`, and re-syncs on delete.
- **Multi-Stage Columns:** Every case independently tracks:
  - **Sales:** `sales_assignee_id`, `sales_status_id`, `sales_assigned_at`, `sales_status_updated_at`, `sales_status_record_id`
  - **Drafting:** `drafting_assignee_id`, `drafting_status_id`, `drafting_assigned_at`, `drafting_status_updated_at`, `drafting_status_record_id`
  - **Service:** `service_assignee_id`, `service_status_id`, `service_assigned_at`, `service_status_record_id`
  - **Sub-Admin:** `sub_admin_id`, `sub_admin_assigned_at`
- **Status Flags (`scam_statuses` table):** Statuses are highly configurable via boolean flags — `is_file_required`, `is_data_update_required`, `is_scam_type_update_required`, `is_lock`, `is_approval_required`, `bypass_enquiry`, `is_closed`, `is_freezable`, `unassign_scam`, `hours_to_freeze`, `unassign_scam_in_days`, and `cap_scams`.
- **Allowed Transitions:** Configured via `status_transitions` table and managed in Admin → Scam Statuses → Transitions.
- **Audit Trail:** Every case change logs to `scam_activities`, `scam_status_records`, `scam_assignee_records`, and `scam_status_unassign_records`.
- **Escalations & Enquiries:**
  - `CustomerEnquiry` tracks follow-up requests from existing customers (routed to Sales Enquiries or Drafting Escalations).
  - `Escalation` + `EscalationChat` handles internal staff-to-staff escalations on a case.

### 4.3 Freeze, Auto-Assign & Scheduled Unassignment Rules

- **Freezing (`FreezeAllScamStatus`, `FreezeAllUsersEnquiry`):**
  - If a staff member leaves too many cases stuck in a freezable status (or with `NULL` status) past the configured `hours_to_freeze`, their account can be frozen until they clear the threshold or an admin clicks **Force Release Freeze** (`freeze_disabled_until`).
- **Auto-Assignment (`AutoAssignNewScams`):**
  - Designed to reward Sales users who hit `sales_auto_case_assign:threshold_case_count` Registered (`status_id = 6`) cases by randomly assigning fresh, non-duplicate cases (with optional minimum loss amount and date range filters).
  - Logs missed assignments (`MissedAutoScamAssignRecord`) and notifies configured roles when the fresh case pool runs dry.
  - *Important:* Currently contains a hardcoded `->where('id', 21)` filter — see Section 9.
- **Nightly Scheduler (`routes/console.php`):**
  - `00:00` daily → Runs `UnassignScamsWithStatus` and `UnassignEnquiriesWithStatus`:
    1. Unassigns cases stuck past `unassign_scam_in_days` on statuses with `unassign_scam = true`.
    2. Unassigns cases where **no status was selected within 1 day** of assignment.
    3. For Sales `hold` status: sends a **2-day advance reminder notification** (`ScamHoldReminderNotification`) and unassigns after **1 month**.
    4. Only evaluates cases created on or after `2025-05-28`.
  - `09:30` daily → Runs `php artisan users:update-status active` (re-activates all non-Super Admin staff for office hours).
  - `20:00` daily → Runs `php artisan users:update-status inactive` (deactivates all non-Super Admin staff after office hours).

### 4.4 Customer Portal

- Served at `user.scamfreeindia.com` in production (and unprefixed in non-production).
- Uses a custom session manager (`CustomerAuth` facade → `App\Services\Customer\AuthService`, storing `customer_id` in session).
- **OTP Flow:**
  1. Customer enters phone number (`POST /send-otp`) → creates a 4-digit OTP expiring in **60 minutes** via `SendOtpToCustomer::dispatchSync(...)`.
  2. Customer submits OTP (`POST /confirm-otp`) → verified against `otps` table matching `session_id`, `used_at IS NULL`, and `expire_at > now()`.
  3. Logged-in customers view their dashboard and can raise enquiries (`POST /raise-enquiry`).
  - *Note:* MSG91 SMS sending is currently commented out inside `SendOtpToCustomer` (see Section 9).

### 4.5 Real-Time Internal Chat & Video Calling

- Powered by **`app/Livewire/ChatWindow.php`** + **Laravel Reverb** + **Echo** (`resources/js/echo.js`).
- **Models:** `Conversation`, `ConversationParticipant` (polymorphic, tracks `last_read_at`), `Message` (supports `text`, `image`, `file`, and `sticker` types; 10 MB upload limit stored under `public/chat-attachments`).
- **Private Channels (`routes/channels.php`):**
  - `App.Models.User.{id}` — user-scoped channel.
  - `conversation.{conversationId}` — authorized only if the authenticated user is a `ConversationParticipant`.
- **Events:**
  - `MessageSent` (`.message.sent`) — broadcasts new messages in real time and updates unread counts.
  - `CallSignal` (`.call.signal`) — signals incoming audio/video calls with generated Jitsi room names (`NexusCall_{conversationId}_{timestamp}`).

### 4.6 AI Chatbot Architecture (Two Endpoints!)

The codebase currently has **two distinct Gemini-powered chatbot endpoints**:

1. **ScamFree India Legal Intake Bot — `POST /api/chat/ask`**
   - Handled by `ChatApiController` → `ChatbotService`.
   - Configurable from the database `settings` table (`tag = 'chatbot'`): enabled flag, Gemini API key, model (defaults to `gemini-1.5-flash` if unset), temperature, system prompt, and bilingual action button labels (`en` / `hi`).
   - Persists sessions in `chat_sessions` and full transcripts in `chat_messages`.
   - **Auto-lead linking:** Regex-detects 10-digit Indian mobile numbers (`[6-9]\d{9}`), creates or links a `ScamLead` (`source = chatbot`), and categorizes issues (`stock_broker`, `advisory`, `listed_company`, `lawyer`, `other`).
   - **Smart fallback:** If Gemini is disabled, missing a key, or fails, `ChatbotService::getFallbackResponse()` returns bilingual (`en`/`hi`) keyword-driven legal intake responses and extracts loss amounts (`lakh`, `lac`, `k`, `₹`).
   - Viewable in Admin → **Chat Sessions** (`ChatSessionController`) with category filters and transcript modal.

2. **Velantrio Ventures Chatbot — `POST /api/chat` & `POST /api/chatbot`**
   - Handled by `app/Http/Controllers/ChatbotController.php`.
   - Hardcoded system prompt for **Velantrio Ventures (velantrio.com)** (IT, AI, BPO/KPO, Logistics).
   - Uses `config('services.gemini.api_key')` and `config('services.gemini.model', 'gemini-3.5-flash-lite')` with Gemini structured JSON output (`responseSchema`).
   - Saves captured leads into `chatbot_leads` (with a 2-hour duplicate guard on email/phone) and also writes messages into `chat_sessions` / `chat_messages`.

### 4.7 CMS, Directories & Reporting

- **Blog Module:** Full CRUD in Admin + public REST endpoints (`/api/blogs`, `/api/blogs/latest`, `/api/blogs/{slug}`).
- **App UI Data:** Dynamic configurable sections for frontend/mobile apps (e.g., `/api/video-section`, `/api/expert-section`).
- **Lawyers & Specializations:** Admin CRUD for lawyer profiles and legal specializations (`problem_types`), plus public `/api/lawyer/list` and `/api/lawyer/problem-types`.
- **States:** Master data for Indian states linked to customers for regional analytics.
- **Reports:**
  - **User Case Report** (`/admin/reports/user-case`) — daily/period case counts and performance by staff.
  - **Scam Status Transition Report** (`/admin/reports/scam-status-transition` + `/api/scam-status-report`) — tracks `from → to` status changes per user and date range.
- **Sales Targets:** `UserSalesTarget` tracks period-based targets per user and computes actual registered amounts via `User::getActualSalesAmount()`.

---

## 5. Database Schema Overview

Across **63 migrations**, tables fall cleanly into 7 logical groups:

| Group | Key Tables |
| --- | --- |
| **Users, Auth & RBAC** | `users`, `sessions`, `password_reset_tokens`, `personal_access_tokens`, `roles` (+ `allowed_ips`), `permissions`, Spatie pivot tables, `user_preferences`, `user_sales_targets` |
| **Core Cases & Lifecycle** | `scams`, `scam_statuses`, `scam_status_update_fields`, `status_transitions`, `scam_status_records`, `scam_assignee_records`, `scam_status_unassign_records`, `scam_activities`, `scam_files`, `uploaded_files`, `scam_registrations`, `scam_registration_amounts` |
| **Auto-Assign & Freeze** | `auto_scam_assign_records`, `scam_auto_assign_scams`, `missed_auto_scam_assign_records`, `user_scam_status_freezes`, `customer_enquiry_freezes` |
| **Customers & Enquiries** | `customers`, `otps`, `customer_enquiries`, `customer_enquiry_status_records`, `customer_scam_proofs`, `escalations`, `escalation_chats` |
| **Leads & Chat** | `scam_leads`, `lawyer_leads`, `vltrading_leads`, `chat_sessions`, `chat_messages`, `chatbot_leads`, `conversations`, `conversation_participants`, `messages` |
| **Master & CMS Data** | `scam_types`, `scam_sources`, `states`, `laywers` *(sic)*, `problem_types`, `blogs`, `app_ui_data`, `contact_messages`, `astrologer_consultations`, `settings` |
| **System & Observability** | `activity_log`, `notifications`, `whatsapp_message_logs`, `jobs`, `failed_jobs`, `cache`, `telescope_entries*`, `pulse_*` |

### Core Entity Relationships

```mermaid
erDiagram
    CUSTOMER ||--o{ SCAM : "has many"
    CUSTOMER ||--o{ CUSTOMER_ENQUIRY : "raises"
    SCAM_LEAD }o--o| CUSTOMER : "existing_customer_id"
    SCAM_LEAD ||--o{ CHAT_SESSION : "linked to"
    CHAT_SESSION ||--o{ CHAT_MESSAGE : "contains"
    SCAM ||--o{ SCAM_STATUS_RECORD : "tracks history"
    SCAM ||--o{ SCAM_ASSIGNEE_RECORD : "tracks assignments"
    SCAM ||--o{ SCAM_ACTIVITY : "logs events"
    SCAM ||--o{ SCAM_REGISTRATION : "has registrations"
    SCAM ||--o{ ESCALATION : "escalated via"
    SCAM }o--|| SCAM_TYPE : "categorized as"
    SCAM }o--|| SCAM_SOURCE : "acquired from"
    USER ||--o{ SCAM : "sales/drafting/service/sub_admin"
    USER ||--o{ USER_PREFERENCE : "stores sub_admin_id etc."
    CONVERSATION ||--o{ CONVERSATION_PARTICIPANT : "includes"
    CONVERSATION ||--o{ MESSAGE : "contains"
```

---

## 6. Routing & API Reference

### Environment-Aware Domain Routing
Configured in `bootstrap/app.php`, `routes/admin.php`, and `routes/customer.php`:

| Route File | Production | Non-Production (Local/Beta) |
| --- | --- | --- |
| `routes/web.php` | Default domain | Default domain |
| `routes/admin.php` | `scamfreeindia.com` (`admin.*`) | `/admin/*` prefix (`admin.*`) |
| `routes/customer.php` | `user.scamfreeindia.com` (`customer.*`) | No prefix (`customer.*`) |
| `routes/api.php` | `/api/*` | `/api/*` |

### Webhooks & Public Storage Routes (`routes/web.php`)
- `GET /` — renders `welcome` view.
- `GET /storage/uploads/status-files/{filename}` — serves uploaded status files directly with `Cache-Control: public, max-age=86400`.
- `POST /webhook/social-media` — CSRF-exempt (`webhook/*`), handled by `SocialMediaWebhookController@handle`. Matches existing `Customer` records (WhatsApp by sanitized phone; others by email) and creates a `CustomerEnquiry` to notify assigned staff.

### REST API Endpoints (`routes/api.php`)

| Method & Path | Controller | Auth / Throttle | Purpose |
| --- | --- | --- | --- |
| `GET /api/user` | Closure | `auth:sanctum` | Returns authenticated Sanctum user |
| `GET /api/scam-status-report` | `Api\ScamStatusReportController@index` | `web`, `auth` | Status transition analytics report |
| `GET /api/blogs` | `Api\BlogController@index` | Public | List published blogs |
| `GET /api/blogs/latest` | `Api\BlogController@latest` | Public | Latest blog posts |
| `GET /api/blogs/{slug}` | `Api\BlogController@show` | Public | Single blog detail by slug |
| `POST /api/whatsapp/lead` | `Api\WhatsAppLeadController@store` | Public | Ingest WhatsApp bot lead (or enquiry if customer exists) |
| `POST /api/scam/lead` | `Api\ScamLeadController@store` | Public | Submit general scam lead |
| `POST /api/lawyer/lead` | `Api\LawyerController@create` | Public | Submit lawyer consultation lead (auto-creates `ProblemType`) |
| `GET /api/lawyer/problem-types` | `Api\LawyerController@index` | Public | List legal problem types |
| `GET /api/lawyer/list` | `Api\LawyerController@lawyers` | Public | List active lawyers |
| `POST /api/vltrading/lead` | `Api\VltradingController@store` | Public | Submit VLTrading consultation lead |
| `POST /api/contact` | `Api\ContactController@store` | Public | Contact form submission (+ email) |
| `GET /api/video-section` | `Admin\HomeController@getVideoSectionData` | Public | Dynamic App UI video section data |
| `GET /api/expert-section` | `Admin\HomeController@getExpertSectionData` | Public | Dynamic App UI expert section data |
| `GET /api/astrologers` | `Admin\HomeController@getExpertSectionData` | Public | Alias for expert section data |
| `POST /api/astrologer/consult` | `Api\AstrologerConsultationController@store` | Public | Submit astrologer consultation request |
| `POST /api/chat/ask` | `Api\ChatApiController@ask` | `throttle:60,1` | ScamFree India AI Legal Intake chatbot |
| `POST /api/chat` | `ChatbotController@handle` | `throttle:60,1` | Velantrio Ventures Gemini chatbot |
| `POST /api/chatbot` | `ChatbotController@handle` | `throttle:60,1` | Alias for `POST /api/chat` |

### Admin CRM Functional Groups (`routes/admin.php`)
All protected routes require `auth`, `AdminAccessMiddleware`, and Spatie permission `admin_panel`:
- **Core:** Dashboard (`/`), Real-time Chat (`/chat`), Profile, Account Settings, Preferences, Notifications.
- **User & Access Control:** Users (incl. impersonation `login-as-user`, force release freeze, set target, change status/password), Roles (with IP allowlists), Permissions, User Activities.
- **Cases & Leads:** Customers, Scams (bulk assign, random assign, bulk recycle, bulk update, Excel import/export, status data forms, file uploads, remarks, escalations), Sub-Admin panel, Scam Leads, Chat Sessions, Lawyer Leads (`/admin/lawyer`), VLTrading Leads, Customer Enquiries, Internal Escalations.
- **Master Data & Content:** Scam Types, Scam Statuses & Transitions, Customer Enquiry Statuses, Scam Sources, Scam Registration Amounts, States, Lawyers (`/admin/lawyers`), Specializations, Blogs, App UI Data.
- **Operations & Monitoring:** Reports (User Case, Status Transition), WhatsApp Message Logs, Login/Business/Chatbot Settings, Server Info (`phpinfo`, `laravel-info`), Pulse, Telescope.

---

## 7. Authentication, Security & RBAC

- **Staff Authentication:** Session-based (`web` guard) using either email or username. Login resets stale sessions proactively to avoid post-timeout cookie issues.
- **Login Gate (`AdminAuthService::canLogin`):**
  1. Must have `admin_panel` permission.
  2. Respects global `panel_login` setting (bypassable only with `bypass_disabled_login`).
  3. Account `status` must be active (`1`).
  4. **Role-based IP Allowlist:** Non-`Super Admin` users are checked against comma-separated `roles.allowed_ips` against `request()->ip()`.
- **Presence & Inactivity (`AdminAccessMiddleware`):**
  - Pings `users.last_pinged_at` via a 10-second cache lock; users are considered "online" when pinged within **`30` seconds** (`User::USER_LOGIN_THRESHOLD`).
  - Automatically logs out inactive sessions after **2 hours (`7200` seconds)**.
  - Immediately logs out users deactivated mid-session (unless impersonated via `session('user_login')`).
- **Roles (`app/Constants/Role.php`):**
  - Core enum roles: `Super Admin`, `Sales Member`, `Drafting Member`, `Service Member` (with additional roles referenced in code/DB such as `Sub Admin`, `Manager`, `Admin`, `Product Head`, `MIS`, `Auditor`, `Tech Team`).
  - Over 110 granular permissions defined in `app/Constants/Permission.php` covering CRUD, self vs. all scopes, dashboard widgets, filters, locked status overrides, and server tools.
- **Hierarchy:** Sub-admins are mapped to team members via `user_preferences` (`key = 'sub_admin_id'`), queried with `User::scopeUnderSubAdmin()`.
- **Browser Cache Prevention:** Global `DisableBrowserCacheStore` middleware prevents stale authenticated pages via back-button caching.
- **CSRF Exceptions:** Only `webhook/*` routes bypass CSRF verification.

---

## 8. External Integrations, Jobs & Commands

| Integration | Files | How It Works |
| --- | --- | --- |
| **WhatsApp Bot (Self-Hosted)** | `whatsapp-bot/index.js` | Node.js script using `whatsapp-web.js` + `LocalAuth` QR auth. Listens for direct messages (ignoring groups/status/self), strips `91` prefix, handles media & button replies, and POSTs to `/api/whatsapp/lead`. Logs to `bot.log`. |
| **WATI WhatsApp API** | `app/Libraries/WatiWhatsapp.php`, `app/Enums/WatiTemplateName.php`, `SendAssignMessageToCustomer` | Sends template messages (`sales_case_assign_notification`, `drafting_case_assign_notification`) and logs every request/response in `whatsapp_message_logs`. *(Currently broken — see Section 9.)* |
| **MSG91 SMS API** | `app/Libraries/Sms.php`, `SendOtpToCustomer` | Fluent HTTP client targeting `control.msg91.com/api/v5/otp`. *(Currently commented out — see Section 9.)* |
| **Google Gemini AI** | `app/Services/ChatbotService.php`, `ChatbotController.php` | Calls `generativelanguage.googleapis.com/v1beta/models/{model}:generateContent` expecting JSON output. |
| **Laravel Reverb (WebSockets)** | `config/reverb.php`, `config/broadcasting.php`, `routes/channels.php` | Real-time broadcast transport for internal chat and call signaling. |
| **Custom Artisan Commands** | `app/Console/Commands/` | `scams:unassign` (manual run of nightly unassign), `users:update-status {active|inactive}` (office-hour toggling), `TestSocialMediaWebhook` (webhook test utility). |

---

## 9. Codebase Findings, Bugs & Technical Debt

During the full repository analysis, several concrete issues and risks were verified directly in code:

### High Priority
1. **`WatiWhatsapp::$baseUrl` is commented out** ([WatiWhatsapp.php](file:///home/saurav-itachi/Desktop/scamfreeindia/app/Libraries/WatiWhatsapp.php#L21-L72))  
   Line 21 comments out `protected string $baseUrl`, but `getUrl()` still references `$this->baseUrl`. Every live WATI API send will fail with an undefined property exception (caught and logged).
2. **Undefined variables in `ScamStatusReportController`** ([ScamStatusReportController.php](file:///home/saurav-itachi/Desktop/scamfreeindia/app/Http/Controllers/Api/ScamStatusReportController.php#L38-L39))  
   `$salesStatus` and `$draftingStatus` are normalized before ever being read from `$request`, causing PHP warnings/errors on `GET /api/scam-status-report`. Line 154 also contains a dead `if (true)` wrapper.
3. **Customer OTP SMS disabled & non-CSPRNG generator** ([SendOtpToCustomer.php](file:///home/saurav-itachi/Desktop/scamfreeindia/app/Jobs/Sms/SendOtpToCustomer.php#L44-L57))  
   MSG91 sending is commented out, and OTPs are generated via `substr(str_shuffle('0123456789'), 0, 4)` (predictable and never allows repeated digits) with a 60-minute lifetime. Switch to `random_int(1000, 9999)` (or 6 digits) and shorten TTL when re-enabling SMS.
4. **Master password backdoor in non-production modes** ([AuthController.php](file:///home/saurav-itachi/Desktop/scamfreeindia/app/Http/Controllers/Admin/AuthController.php#L47-L61))  
   When `app.mode` is `BETA` or `LOCAL`, any user can be logged into using `config('settings.master_admin_password')`. Ensure `APP_MODE` is strictly enforced as `production` in deployed environments and consider removing/auditing this bypass.
5. **Hardcoded user ID in `AutoAssignNewScams`** ([AutoAssignNewScams.php](file:///home/saurav-itachi/Desktop/scamfreeindia/app/Actions/Scams/AutoAssignNewScams.php#L79-L85))  
   `getEligibleSalesUsers()` contains `->where('id', 21)`, restricting auto-assignment to a single user (likely leftover test code). It also hardcodes `$targetSalesStatusId = 6` (`Registered`).

### Medium Priority
6. **Hardcoded LAN IP in WhatsApp bot** ([index.js](file:///home/saurav-itachi/Desktop/scamfreeindia/whatsapp-bot/index.js#L7))  
   `API_URL` is hardcoded to `'http://192.168.1.13/api/whatsapp/lead'` instead of reading from `process.env.LARAVEL_API_URL`.
7. **Unwired Webhook Controllers**  
   `WatiBotController` and `ManychatController` exist under `app/Http/Controllers/Webhook/` but are not referenced in any route file.
8. **Dead `+91` check in `SocialMediaWebhookController`** ([SocialMediaWebhookController.php](file:///home/saurav-itachi/Desktop/scamfreeindia/app/Http/Controllers/Webhooks/SocialMediaWebhookController.php#L72-L82))  
   `preg_replace('/\D/', '', $number)` strips `+` before `str_starts_with($number, '+91')` is checked, making that branch unreachable.
9. **Multi-brand code sharing the same repository**  
   - `ChatbotController` (`/api/chat`, `/api/chatbot`) is hardcoded for **Velantrio Ventures (`velantrio.com`)**, separate from ScamFree India's `/api/chat/ask`.
   - `AstrologerConsultationController` and `/api/astrologers` also live in this repo.
   - This increases maintenance surface and shares the `chat_sessions` table across different brands.
10. **Unguarded sidebar menu groups & wrong Chatbot Settings link** ([AdminSidebar.php](file:///home/saurav-itachi/Desktop/scamfreeindia/app/View/Builders/AdminSidebar.php#L186-L259))  
    `Sub Admin`, `Blog`, and `UI Data` parent headers lack outer permission checks, so empty headings appear for unauthorized users. Also, `Chatbot Settings` links to `admin.settings.chatbot.leads` instead of `admin.settings.chatbot`.
11. **Potential double status-update event firing in `Scam` model** ([Scam.php](file:///home/saurav-itachi/Desktop/scamfreeindia/app/Models/Scam.php#L121-L137))  
    Both `static::saved` (when `status_update_request` is truthy) and `static::updated` call `ScamService::handleScamStatusUpdatedEvent($scam)`.
12. **Non-production route collision risk** ([customer.php](file:///home/saurav-itachi/Desktop/scamfreeindia/routes/customer.php#L32-L36))  
    In local/beta environments, `routes/customer.php` mounts without a prefix, overlapping `GET /` defined in `routes/web.php`.
13. **Incomplete `DatabaseSeeder`** ([DatabaseSeeder.php](file:///home/saurav-itachi/Desktop/scamfreeindia/database/seeders/DatabaseSeeder.php#L15-L35))  
    Only calls `ScamTypesSeeder`, sets a weak default password (`password`), and uses `country_code => '+91'` instead of ISO `'in'`. Fresh installs must manually run the other seeders (`RolePermissionSeeder`, `ScamStatusesSeeder`, `StateSeeder`, etc.).

### Cleanup & Hygiene
14. **Hardcoded IDs across codebase:** `scam_source_id = 2` (WhatsApp), `scam_type_id = 8` (Excel import), `sales_status_id = 6` (`Customer::mainRegisteredScams()`, `AutoAssignNewScams`). Prefer resolving by `slug`.
15. **Hardcoded `public` path for status files** in `routes/web.php` should sanitize `$filename` (e.g., `basename($filename)`) as defense-in-depth against path traversal attempts.
16. **Stray files & naming:** Root debug PHP scripts (`check_counts.php`, `debug_customer.php`, `inspect_scam_1115.php`, etc.), `app/Providers/AppServiceProvider copy.php`, `Recycle Bin - Shortcut.lnk`, typo table name `laywers`, and default Laravel `README.md`.
17. **Minimal automated tests:** Only `LawyersAndSpecializationsTest.php`, `NotInterestedNotificationTest.php`, and default example tests exist in `tests/`. Core workflows (lead deduplication, case transitions, freeze/unassign, RBAC, chatbot intake) have no test coverage yet.
18. **Unauthenticated public API endpoints:** Several lead endpoints and `/api/scam/lead`, `/api/whatsapp/lead`, `/api/lawyer/lead`, `/api/vltrading/lead` have no API key or rate limiting middleware (unlike `/api/chat/*` which uses `throttle:60,1`).

---

## 10. Local Setup & Developer Onboarding

### 1. Laravel Application
```bash
composer install
cp .env.example .env
php artisan key:generate
# Configure DB_DATABASE=scamfreeindia and credentials in .env
php artisan migrate
php artisan db:seed
# Run additional required seeders manually as needed:
php artisan db:seed --class=RolePermissionSeeder
php artisan db:seed --class=ScamStatusesSeeder
php artisan db:seed --class=StateSeeder
npm install && npm run build
php artisan storage:link
```

### 2. Running All Services Together
```bash
# Built-in dev script (HTTP server + queue listener + Vite):
composer dev

# Optional background services for full functionality:
php artisan reverb:start          # WebSockets for internal chat & calls
php artisan schedule:work         # Local cron for unassign & office-hour commands
```

### 3. WhatsApp Bot Sidecar (Optional)
```bash
cd whatsapp-bot
npm install
# Update API_URL in index.js to point to your Laravel server
npm start
# Scan the terminal QR code with WhatsApp
```

### 4. Key Environment Variables
| Variable | Purpose |
| --- | --- |
| `DB_*` | MySQL database connection |
| `BROADCAST_CONNECTION` | Set to `reverb` for live chat/calls (`log` in `.env.example`) |
| `REVERB_*` / `VITE_REVERB_*` | WebSocket server credentials & host/port |
| `QUEUE_CONNECTION` | `database` (run `queue:listen` for async jobs) |
| `GEMINI_API_KEY`, `GEMINI_MODEL` | Google Gemini credentials for AI chatbots |
| `BYPASS_PHONE_NUMBERS` | Comma-separated phone numbers ignored by lead ingestion |
