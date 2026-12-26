# ការណែនាំភ្ជាប់ Telegram Bot ពិតប្រាកដ & បើក Khmer mPDF

## ផ្នែកទី ១៖ ភ្ជាប់ Telegram Bot ពិតប្រាកដ (Webhook)

### ជំហានទី ១៖ បង្កើត Bot លើ Telegram
1. បើក Telegram ស្វែងរក **`@BotFather`**។
2. វាយ `/newbot` → ដាក់ឈ្មោះ Bot (ឧ. `Smart Rental Billing Bot`) → ដាក់ username ដែលបញ្ចប់ដោយ `bot` (ឧ. `smart_rental_kh_bot`)។
3. ចម្លង **HTTP API Token** ដែលទទួលបាន។

### ជំហានទី ២៖ រក Admin Chat ID (ស្រេចចិត្ត — ដើម្បីទទួលដំណឹងពេលមាន Slip ថ្មី)
- ផ្ញើសារទៅ Bot **`@userinfobot`** ដើម្បីដឹង Chat ID របស់អ្នក។

### ជំហានទី ៣៖ បំពេញក្នុង `.env`
```env
TELEGRAM_BOT_TOKEN=123456789:ABCdefGHIjklMNO...
TELEGRAM_BOT_USERNAME=smart_rental_kh_bot
TELEGRAM_WEBHOOK_SECRET=my_super_secret_token_2026
TELEGRAM_ADMIN_CHAT_ID=your_numeric_chat_id
```

រួច clear config cache៖
```bash
php artisan config:clear
```

### ជំហានទី ៤៖ បើក HTTPS Tunnel (លើ Localhost)
ជ្រើសរើសវិធីណាមួយ៖
- **ngrok:**
  ```bash
  ngrok http 8000
  ```
- **Cloudflare Tunnel:**
  ```bash
  cloudflared tunnel --url http://localhost:8000
  ```

### ជំហានទី ៥៖ ចុះឈ្មោះ Webhook
យក HTTPS URL ដែលទទួលបាន (ឧ. `https://abcd-1234.ngrok-free.app`) ហើយ run៖
```bash
php artisan telegram:set-webhook https://abcd-1234.ngrok-free.app
```

បើឃើញ `Webhook registered successfully` គឺរួចរាល់! សាកចូល **Tenants → មើល/QR** ហើយស្កេនតេស្តលើទូរស័ព្ទបានភ្លាមៗ។

---

## ផ្នែកទី ២៖ បើកអក្សរខ្មែរពេញលេញក្នុង PDF (mPDF)

គម្រោងនេះបានភ្ជាប់ពុម្ពអក្សរ **`NotoSansKhmer-Regular.ttf`** និង **`NotoSansKhmer-Bold.ttf`** នៅក្នុង `storage/fonts/` រួចរាល់ហើយ។ ហើយ [InvoicePdfService.php](../app/Services/InvoicePdfService.php) នឹងប្រើ **mPDF** ស្វ័យប្រវត្តិភ្លាមៗពេលដំឡើងរួច។

ដោយសារ PHP (`C:\xampp\php\php.ini`) បច្ចុប្បន្នមិនទាន់បើក `extension=gd`៖
1. បើកឯកសារ `C:\xampp\php\php.ini`។
2. ស្វែងរក `;extension=gd` ហើយលុបសញ្ញា `;` ចេញឱ្យទៅជា៖
   ```ini
   extension=gd
   ```
3. រក្សាទុក ហើយ run ក្នុង Terminal របស់ Project៖
   ```bash
   composer require mpdf/mpdf --no-interaction
   ```
4. ចាប់ពីពេលនោះទៅ វិក្កយបត្រ PDF ទាំងអស់នឹងបង្ហាញអក្សរខ្មែរ (**ស្រៈ ជើងអក្សរ**) បានត្រឹមត្រូវស្អាត ១០០%!
