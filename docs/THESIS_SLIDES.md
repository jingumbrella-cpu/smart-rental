# ស្លាយការពារសារណា (Master's Thesis Defense Outline — 12 Slides)

> រចនាសម្ព័ន្ធស្លាយ 12 ទំព័រ (រយៈពេលបទបង្ហាញ 10–12 នាទី + Live Demo 5 នាទី)

---

### Slide 1: ចំណងជើងគម្រោង (Title Slide)
- **ចំណងជើង:** ប្រព័ន្ធគ្រប់គ្រងអគារបន្ទប់ជួល ខុនដូ និងការចេញវិក្កយបត្រទឹកភ្លើងស្វ័យប្រវត្តិតាមរយៈ Telegram Bot
- **English Title:** Smart Rental Property Management and Automated Utility Billing System with Telegram Bot Integration
- ឈ្មោះនិស្សិត, សាស្ត្រាចារ្យដឹកនាំ, មហាវិទ្យាល័យព័ត៌មានវិទ្យា, ឆ្នាំសិក្សា ២០២៦

### Slide 2: សេចក្តីផ្តើម និងបញ្ហាប្រឈម (Problem Statement)
1. ការកត់កុងទ័រ & គណនាដោយដៃ (ក្រដាស/Excel) យឺត និងងាយខុសលេខ (ពិសេស Tiered Rates)
2. ការដើរចែកវិក្កយបត្រក្រដាស ឬផ្ញើម្តងម្នាក់ៗ គ្មានប្រសិទ្ធភាព
3. ពិបាកផ្ទៀងផ្ទាត់ Slip វេរប្រាក់ KHQR ជាមួយលេខបន្ទប់
4. ខ្វះប្រព័ន្ធតាមដានកុងត្រាជិតផុតកំណត់ និងសំណើជួសជុល

### Slide 3: គោលបំណង និងវិសាលភាព (Objectives & Scope)
- **In-Scope:** Web Admin Portal, Automated Billing (Flat/Tiered), PDF + KHQR, Telegram Bot Webhook, Slip Verification, Maintenance Tickets, Empirical Evaluation
- **Out-of-Scope:** IoT Smart Meters, Double-Entry Accounting, Native iOS/Android App, Automated Bank API Reconciliation

### Slide 4: វិធីសាស្ត្រស្រាវជ្រាវ (Methodology)
- **DSRM (Design Science Research Methodology)** + **Agile Scrum (3 Sprints)**
- បង្ហាញផែនការ ៨ សប្តាហ៍ និង Deliverables នីមួយៗ

### Slide 5: ស្ថាបត្យកម្មប្រព័ន្ធ (3-Layer Architecture)
- បញ្ចូលរូប **3-Layer Architecture Diagram** ពី `docs/DIAGRAMS.md`
  - Web Admin Layer (Laravel 12, Blade, Alpine.js, Tailwind CSS)
  - Automation & Queue Layer (Queues, UtilityBillingService, mPDF/DomPDF)
  - Tenant Interface Layer (Telegram Bot HTTPS Webhook + Deep-Link Token)

### Slide 6: ការរចនាមូលដ្ឋានទិន្នន័យ (ER Diagram — 3NF)
- បញ្ចូលរូប **ER Diagram ទាំង ៩ តារាង** ពី `docs/DIAGRAMS.md`
- បញ្ជាក់ Unique Constraints & Foreign Keys (`room_id + billing_month`, `contract_id + billing_month`, `telegram_chat_id`)

### Slide 7: Use Case Diagram & RBAC
- បញ្ចូលរូប **Use Case Diagram** ពី `docs/DIAGRAMS.md`
- តួនាទី៖ Admin (Full Control), Staff (Record Meters & Tickets), Tenant (Telegram Bot)

### Slide 8: លក្ខណៈពិសេសបច្ចេកទេសស្នូល (Key Technical Highlights)
- Progressive Tiered Utility Rate Algorithm (`UtilityBillingService`)
- Asynchronous Bulk PDF & Telegram Delivery (`GenerateAndSendInvoiceJob`)
- Secure Webhook (`X-Telegram-Bot-Api-Secret-Token` + Deep-Link Token)
- Bilingual Khmer/English PDF + Embedded KHQR

### Slide 9: លទ្ធផលការធ្វើតេស្ត (Testing & Evaluation)
- **Automated Feature Tests:** `9 passed (36 assertions)`
  - Billing Math Accuracy (Flat & Tiered) — `PASS`
  - Queue Job PDF Generation & Timing Log (`queue_dispatch_ms`) — `PASS`
  - Telegram Webhook Deep-Link, Slip Upload, Repair Ticket & Approval — `PASS`
- បង្ហាញតារាង UAT Results (UAT-01 ដល់ UAT-09) ពី `README.md`

### Slide 10: លទ្ធផលរំពឹងទុក & ផលប្រយោជន៍ (Outcomes)
- កាត់បន្ថយពេលវេលាចេញ និងចែកវិក្កយបត្របាន > ៩០%
- បំបាត់កំហុសគណនាថ្លៃទឹកភ្លើង
- អ្នកជួលមិនចាំបាច់ដំឡើង App បន្ថែម (ប្រើ Telegram ដែលមានស្រាប់)

### Slide 11: Live Demo Flow (៥ នាទី)
1. Login ជា Admin → បង្ហាញ Dashboard KPIs
2. បង្ហាញអគារ បន្ទប់ អ្នកជួល និង QR Deep-Link Telegram
3. កត់កុងទ័រលើផ្ទាំង Tablet-friendly → ចុច **គណនាវិក្កយបត្រ**
4. បង្ហាញ PDF វិក្កយបត្រដែលមាន **KHQR** និងចុច **Dispatch via Queue**
5. បង្ហាញ Telegram Bot៖ ផ្ញើ Slip → Admin ចុច **Approve** → ស្ថានភាពប្តូរទៅ `PAID`

### Slide 12: សេចក្តីសន្និដ្ឋាន និងអនាគត (Conclusion & Future Work)
- សង្ខេបសមិទ្ធផល
- **Future Work:** ភ្ជាប់ IoT Smart Meter (LoRa/MQTT), Bakong KHQR OpenAPI auto-verification, Analytics Forecasting
- អរគុណ & Q&A
