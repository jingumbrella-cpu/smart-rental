# ការណែនាំ Deploy ឡើង Cloud Hosting (Railway / Render)

> **មិនចាំបាច់ Install Docker លើកុំព្យូទ័រអ្នកទេ!** Cloud Server (Railway / Render) នឹង Build ឯកសារ `Dockerfile` ដោយស្វ័យប្រវត្តិពី GitHub Repository របស់អ្នក។

---

## ជំហានទី ១៖ Push Project ឡើង GitHub

បើក Terminal ក្នុង Folder Project (`D:\Master_Class\Y2S2_ProManagement\Project_Room\smart-rental-system`)៖

```bash
git init
git add .
git status   # ពិនិត្យមើលឱ្យច្បាស់ថា គ្មាន .env នៅក្នុងបញ្ជី!
git commit -m "Initial commit: Smart Rental Property Management System"
git branch -M main
git remote add origin https://github.com/<USERNAME>/<REPO_NAME>.git
git push -u origin main
```

> **សុវត្ថិភាព៖** ឯកសារ `.env` ត្រូវបានការពារដោយ `.gitignore` និង `.dockerignore` រួចហើយ — **កុំ** Commit Bot Token ឬ Password ឡើង GitHub ជាដាច់ខាត!

---

## ជំហានទី ២៖ Deploy លើ Railway.app (ណែនាំ — មាន MySQL ពិតប្រាកដ)

1. ចូល [railway.app](https://railway.app) → Login ដោយ GitHub។
2. ចុច **New Project → Deploy from GitHub repo** → ជ្រើស Repository របស់អ្នក។
   - Railway នឹងអាន `railway.json` និង `Dockerfile` ដោយស្វ័យប្រវត្តិ។
3. បន្ថែម MySQL៖ ចុច **+ New → Database → Add MySQL**។
4. ចុចលើ Service Laravel → **Variables** → បន្ថែម Environment Variables ខាងក្រោម៖

```env
APP_NAME="Smart Rental System"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...          # ចម្លងពី .env លើម៉ាស៊ីនអ្នក ឬបង្កើតថ្មី
APP_URL=https://<your-railway-domain>.up.railway.app

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync       # ងាយស្រួល Demo ដោយមិនបាច់បើក Worker container ដាច់ដោយឡែក
SEED_DEMO_DATA=true         # បញ្ចូលទិន្នន័យគំរូស្វ័យប្រវត្តិលើកដំបូង (ពេល DB ទទេ)

RENTAL_COMPANY_NAME="Smart Rental Property"
RENTAL_COMPANY_NAME_KM="ប្រព័ន្ធគ្រប់គ្រងអគារបន្ទប់ជួលឆ្លាតវៃ"
KHQR_IMAGE_PATH="images/khqr-placeholder.png"

TELEGRAM_BOT_TOKEN=<token_ពី_BotFather>
TELEGRAM_BOT_USERNAME=smart_rental_kh_bot
TELEGRAM_WEBHOOK_SECRET=<secret_របស់អ្នក>
TELEGRAM_ADMIN_CHAT_ID=<chat_id_របស់អ្នក>
```

5. ចុច **Settings → Networking → Generate Domain** ដើម្បីទទួលបាន URL `https://...up.railway.app`។

---

## ជំហានទី ៣៖ ឬ Deploy លើ Render.com (Free Demo — SQLite)

1. ចូល [render.com](https://render.com) → Login ដោយ GitHub។
2. ចុច **New → Blueprint** → ជ្រើស Repository របស់អ្នក (Render នឹងអាន `render.yaml` ដោយស្វ័យប្រវត្តិ!)។
3. បំពេញ `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET`, និង `TELEGRAM_ADMIN_CHAT_ID`។
4. ចុច **Apply** → រង់ចាំ Build ប្រហែល 3–5 នាទី → ទទួលបាន URL `https://smart-rental-system.onrender.com`!

> *ចំណាំ Render Free Tier៖* ប្រើ SQLite បណ្តោះអាសន្ន (ទិន្នន័យ reset ពេល redeploy/restart) និង sleep ក្រោយគ្មានអ្នកចូល 15 នាទី — ល្អសម្រាប់ Demo ខ្លីៗ។ សម្រាប់ទិន្នន័យស្ថិតស្ថេរ សូមប្រើ **Railway + MySQL**។

---

## ជំហានទី ៤៖ ភ្ជាប់ Telegram Webhook ទៅ Cloud URL ថ្មី

ក្រោយ Deploy ជោគជ័យ ហើយដឹង URL ថ្មី (ឧ. `https://smart-rental.up.railway.app`) សូម run ពី Terminal លើម៉ាស៊ីនអ្នក៖

```bash
php artisan telegram:set-webhook https://smart-rental.up.railway.app
```

*(ឬចូល Console / Shell លើ Railway/Render Dashboard ហើយ run `php artisan telegram:set-webhook <CLOUD_URL>`។)*

---

## គណនីចូលសាកល្បង (Default Seeded Demo)
- **Admin:** `admin@smartrental.local` / `password`
- **Staff:** `staff@smartrental.local` / `password`

*(សូមប្ដូរពាក្យសម្ងាត់ភ្លាមៗតាម `/profile` ក្រោយ Deploy ជាសាធារណៈ!)*
