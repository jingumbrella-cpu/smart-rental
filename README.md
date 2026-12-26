# Smart Rental Property Management & Automated Utility Billing System

> ប្រព័ន្ធគ្រប់គ្រងអគារបន្ទប់ជួល ខុនដូ និងការចេញវិក្កយបត្រទឹកភ្លើងស្វ័យប្រវត្តិតាមរយៈ Telegram Bot

## Tech Stack
- **Backend & Web Admin:** Laravel 12, Blade, Alpine.js, Tailwind CSS (Responsive Desktop & Tablet)
- **Database:** MySQL 8.0+ (9 normalized 3NF tables: `users`, `buildings`, `rooms`, `tenants`, `contracts`, `meter_readings`, `invoices`, `payments`, `maintenance_tickets`)
- **PDF & Automation:** `barryvdh/laravel-dompdf`, Laravel Job Queues (`database` driver)
- **Tenant Interface:** Telegram Bot API (HTTPS Webhook + Deep-Link Token)

## Local Setup (Laragon / XAMPP)
1. Start **MySQL** in Laragon and create database `smart_rental_system`.
2. Ensure `.env` has your MySQL credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=smart_rental_system
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Install dependencies & run migrations + seeders:
   ```bash
   composer install
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
4. Place your KHQR image at `public/images/khqr-placeholder.png` (or update `KHQR_IMAGE_PATH` in `.env`).
5. Run the web server & queue worker in two terminals:
   ```bash
   php artisan serve
   php artisan queue:work
   ```

## Default Accounts (Seeded)
- **Admin:** `admin@smartrental.local` / `password`
- **Staff:** `staff@smartrental.local` / `password`

## Telegram Bot Setup (Webhook)
1. Create a bot via `@BotFather` on Telegram and get your token & username.
2. Add to `.env`:
   ```env
   TELEGRAM_BOT_TOKEN=123456:ABC...
   TELEGRAM_BOT_USERNAME=your_bot_username
   TELEGRAM_WEBHOOK_SECRET=a_strong_random_secret
   TELEGRAM_ADMIN_CHAT_ID=your_chat_id
   ```
3. Expose localhost via HTTPS (`ngrok` or `cloudflared`):
   ```bash
   ngrok http 8000
   ```
4. Register the webhook:
   ```bash
   php artisan telegram:set-webhook https://your-subdomain.ngrok-free.app
   ```

### Supported Bot Commands
- `/start <link_token>` — Link tenant Telegram account to their room
- `/invoice` — Get the latest invoice (PDF if generated)
- `/history` — View last 5 invoices & payment status
- `/repair <description>` — Submit a maintenance ticket (optionally attach a photo with `/repair ...` caption)
- **Send Photo (without `/repair`)** — Upload KHQR payment slip for Admin verification

## Automated Tests
```bash
php artisan test
```
Includes tests for:
- Auth & Sprint 1 CRUD pages (`SprintOneTest`)
- Flat & Tiered utility billing calculations, bulk invoice generation, and Queue PDF timing (`SprintTwoTest`)
- Telegram webhook secret check, deep-linking, slip upload, repair ticket, and payment approval (`SprintThreeTest`)

## UAT Test Case Table (For Thesis Chapter 4/5)
| ID | Scenario | Expected Result | Status |
|---|---|---|---|
| UAT-01 | Admin login & RBAC | Valid Admin/Staff enters dashboard; guests redirect to `/login` | Ready |
| UAT-02 | Create building, room, tenant & contract | Room status auto-updates to `occupied`; QR Deep-Link generated | Ready |
| UAT-03 | Bulk meter reading entry | Auto-fills previous meter; rejects lower current reading | Ready |
| UAT-04 | Automated flat & tiered billing | Matches manual calculation accurately | Ready |
| UAT-05 | Queue PDF invoice generation & timing | PDF saved with KHQR; `queue_dispatch_ms` recorded | Ready |
| UAT-06 | Telegram `/start <token>` linking | Saves `telegram_chat_id` & replies with room info | Ready |
| UAT-07 | Tenant uploads payment slip photo | Creates `pending` payment; notifies Admin | Ready |
| UAT-08 | Admin approves/rejects slip | Updates invoice status & sends Telegram confirmation | Ready |
| UAT-09 | Tenant submits `/repair` ticket | Ticket appears in Admin UI; Telegram notified when resolved | Ready |
