# System Diagrams (សម្រាប់សារណា ជំពូកទី ៣)

> ឯកសារនេះប្រើ Mermaid Syntax — អ្នកអាច Copy កូដខាងក្រោមទៅបិទភ្ជាប់ក្នុង [mermaid.live](https://mermaid.live) ដើម្បី Export ជា PNG/SVG កម្រិតច្បាស់សម្រាប់ដាក់ក្នុងសៀវភៅសារណា និងស្លាយការពារ។

## 1. Use Case Diagram

```mermaid
flowchart LR
    Admin["Admin (ម្ចាស់អគារ)"]
    Staff["Staff (បុគ្គលិកកត់កុងទ័រ)"]
    Tenant["Tenant (អ្នកជួល)"]
    TG["Telegram Bot API"]

    subgraph System["Smart Rental & Automated Billing System"]
        UC1["Login & RBAC"]
        UC2["Manage Buildings & Rooms"]
        UC3["Manage Tenants & Contracts"]
        UC4["Generate Telegram Deep-Link QR"]
        UC5["Record Meter Readings (Tablet)"]
        UC6["Auto Calculate Flat/Tiered Billing"]
        UC7["Generate PDF Invoice + KHQR"]
        UC8["Dispatch Invoices via Queue"]
        UC9["Verify Payment Slips (Approve/Reject)"]
        UC10["Manage Maintenance Tickets"]
        UC11["Link Account (/start token)"]
        UC12["Receive Invoice PDF (/invoice)"]
        UC13["View Billing History (/history)"]
        UC14["Upload Payment Slip Photo"]
        UC15["Report Repair (/repair)"]
    end

    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC6
    Admin --> UC7
    Admin --> UC8
    Admin --> UC9
    Admin --> UC10

    Staff --> UC1
    Staff --> UC5
    Staff --> UC10

    Tenant --> UC11
    Tenant --> UC12
    Tenant --> UC13
    Tenant --> UC14
    Tenant --> UC15

    UC8 --> TG
    TG --> UC11
    TG --> UC12
    TG --> UC14
    TG --> UC15
```

## 2. Entity Relationship Diagram (ER Diagram — 9 Core Tables, 3NF)

```mermaid
erDiagram
    USERS ||--o{ METER_READINGS : records
    USERS ||--o{ PAYMENTS : verifies
    BUILDINGS ||--o{ ROOMS : contains
    ROOMS ||--o{ CONTRACTS : leased_under
    ROOMS ||--o{ METER_READINGS : measured_in
    ROOMS ||--o{ INVOICES : billed_for
    ROOMS ||--o{ MAINTENANCE_TICKETS : has
    TENANTS ||--o{ CONTRACTS : signs
    TENANTS ||--o{ INVOICES : receives
    TENANTS ||--o{ PAYMENTS : submits
    TENANTS ||--o{ MAINTENANCE_TICKETS : reports
    CONTRACTS ||--o{ INVOICES : generates
    CONTRACTS ||--o{ METER_READINGS : tracks
    METER_READINGS ||--o| INVOICES : produces
    INVOICES ||--o{ PAYMENTS : settled_by

    USERS {
        bigint id PK
        string name
        string email UK
        string role
        string phone
        boolean is_active
        string password
    }
    BUILDINGS {
        bigint id PK
        string name
        string code UK
        string address
        int floors
        decimal default_electricity_rate
        decimal default_water_rate
        enum electricity_rate_type
        enum water_rate_type
    }
    ROOMS {
        bigint id PK
        bigint building_id FK
        string room_number
        int floor
        string room_type
        decimal rent_price
        decimal area_sqm
        enum status
    }
    TENANTS {
        bigint id PK
        string full_name
        string phone
        string email
        string national_id
        string telegram_chat_id UK
        string telegram_username
        string link_token UK
    }
    CONTRACTS {
        bigint id PK
        string contract_no UK
        bigint room_id FK
        bigint tenant_id FK
        date start_date
        date end_date
        decimal monthly_rent
        decimal deposit_amount
        decimal extra_service_fee
        int billing_day
        enum status
    }
    METER_READINGS {
        bigint id PK
        bigint room_id FK
        bigint contract_id FK
        string billing_month
        date reading_date
        decimal prev_electricity
        decimal curr_electricity
        decimal electricity_usage
        decimal prev_water
        decimal curr_water
        decimal water_usage
        bigint recorded_by FK
    }
    INVOICES {
        bigint id PK
        string invoice_no UK
        bigint contract_id FK
        bigint room_id FK
        bigint tenant_id FK
        bigint meter_reading_id FK
        string billing_month
        decimal room_rent
        decimal electricity_cost
        decimal water_cost
        decimal extra_services
        decimal total_amount
        decimal paid_amount
        date due_date
        enum status
        string pdf_path
        timestamp sent_at
        int queue_dispatch_ms
    }
    PAYMENTS {
        bigint id PK
        bigint invoice_id FK
        bigint tenant_id FK
        decimal amount
        enum payment_method
        string slip_image_path
        datetime payment_date
        enum status
        bigint verified_by FK
        timestamp verified_at
        text rejection_reason
    }
    MAINTENANCE_TICKETS {
        bigint id PK
        string ticket_no UK
        bigint room_id FK
        bigint tenant_id FK
        enum category
        string title
        text description
        string image_path
        enum priority
        enum status
        text admin_notes
        timestamp resolved_at
    }
```

## 3. Three-Layer System Architecture

```mermaid
flowchart TB
    subgraph L1["Layer 1: Web Admin Layer"]
        UI["Laravel 12 + Blade + Alpine.js + Tailwind CSS (Desktop & Tablet)"]
    end

    subgraph L2["Layer 2: Automation & Queue Layer"]
        BILL["UtilityBillingService (Flat & Tiered)"]
        QUEUE["Laravel Job Queue (GenerateAndSendInvoiceJob)"]
        PDF["InvoicePdfService (mPDF Khmer / DomPDF)"]
        DB[("MySQL 8.0 (9 Tables, 3NF)")]
    end

    subgraph L3["Layer 3: Tenant Interface Layer"]
        BOT["Telegram Bot API (HTTPS Webhook)"]
        TEN["Tenant Telegram App (PDF, Slip, Repair)"]
    end

    UI --> BILL
    UI --> QUEUE
    UI --> DB
    BILL --> DB
    QUEUE --> PDF
    PDF --> BOT
    QUEUE --> DB
    BOT --> TEN
    TEN --> BOT
    BOT --> DB
```

## 4. Automated Billing & Payment Verification Sequence Diagram

```mermaid
sequenceDiagram
    actor Admin
    actor Tenant
    participant Web as Web Admin (Laravel)
    participant Queue as Queue Worker
    participant PDF as mPDF / DomPDF
    participant TG as Telegram Bot API
    participant DB as MySQL 8.0

    Admin->>Web: Record meters & click Generate Invoices
    Web->>DB: Calculate Flat/Tiered cost & save invoices
    Admin->>Web: Click Dispatch All via Queue
    Web->>Queue: Enqueue GenerateAndSendInvoiceJob
    Queue->>PDF: Render Khmer PDF + KHQR
    Queue->>TG: sendDocument (PDF + caption)
    TG-->>Tenant: Receive Invoice PDF
    Queue->>DB: Save pdf_path, sent_at, queue_dispatch_ms

    Tenant->>TG: Upload KHQR Payment Slip photo
    TG->>Web: POST /telegram/webhook (secret header)
    Web->>DB: Save Payment (status = pending)
    Web-->>TG: Notify Admin & reply Tenant

    Admin->>Web: Review slip & click Approve
    Web->>DB: Update Payment=approved & Invoice=paid
    Web->>TG: Send confirmation message to Tenant
```
