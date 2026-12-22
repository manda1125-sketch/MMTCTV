# CoPlan MMTCTV — Web Admin & Dashboard F10

Sistem manajemen admin berbasis web untuk **CoPlan MMTCTV** (Asisten Produksi Konten & SOP UKM MMTC TV), dibangun menggunakan **PHP Native (PDO)**, **MySQL/MariaDB**, dan **Tailwind CSS** sesuai desain Google Stitch (`CoPlan MMTCTV — Broadcast Studio`) serta spesifikasi PRD (`prd_coplan_mmtctv_telegram_bot_262ec3.md`).

---

## 1. Persyaratan Sistem
- **XAMPP** (PHP 8.0+ dan MySQL / MariaDB)
- Browser modern (Chrome, Edge, Firefox)
- Koneksi internet (untuk memuat Google Fonts & Tailwind CSS CDN)

## 2. Cara Instalasi XAMPP
1. Unduh dan instal XAMPP dari situs resmi Apache Friends.
2. Buka **XAMPP Control Panel**.
3. Jalankan module **Apache** dan **MySQL** hingga statusnya hijau (*Running*).

## 3. Cara Menempatkan Project
1. Pastikan folder project berada di direktori `htdocs` XAMPP:
   `D:\xampp\htdocs\mmtctv`
2. Folder sumber desain (`stitch_product_design_brief_web`) tetap dipertahankan tanpa dihapus.

## 4. Cara Membuat & Mengimport Database
1. Buka browser dan akses **phpMyAdmin**: `http://localhost/phpmyadmin`
2. Klik tab **Import** di menu atas.
3. Pilih file `database/database.sql` dari folder project.
4. Klik **Go / Kirim** — database `coplan_mmtctv` beserta 5 tabel (`users`, `dashboard_accounts`, `sop_documents`, `sop_chunks`, `usage_events`) dan data awal akan otomatis dibuat.

## 5. Konfigurasi Koneksi Database
Sesuaikan kredensial pada file `config/database.php` jika konfigurasi MySQL XAMPP Anda berbeda:
```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'coplan_mmtctv');
define('DB_USER', 'root');
define('DB_PASS', '');
```

## 6. Cara Menjalankan Aplikasi
1. Pastikan Apache dan MySQL di XAMPP sudah berjalan.
2. Buka browser dan akses:
   `http://localhost/mmtctv`
3. Anda akan diarahkan ke halaman `login.php`.

## 7. Informasi Akun Demo
Gunakan tombol isi cepat di halaman login atau masukkan kredensial berikut:
- **Admin (Kepala Divisi PR — Akses Penuh):**
  - Telegram User ID: `510928374`
  - Kata Sandi: `password`
- **Manager (Akses Read-Only Statistik & Whitelist):**
  - Telegram User ID: `638192045`
  - Kata Sandi: `password`

## 8. Daftar Fitur yang Sudah Berfungsi
- **Autentikasi & Role-Based Access Control (`login.php`, `logout.php`):** Login menggunakan Telegram User ID + kata sandi (`password_hash` / `password_verify`), proteksi CSRF, dan pembatasan akses Admin vs Manager.
- **Statistik Penggunaan Agregat (Tab Overview / F10):** KPI Aktivasi 30 Hari, Rating Positif (👍), Latensi p90 SOP, jumlah SOP Tidak Ditemukan, grafik distribusi fitur (`sop`, `idea`, `script`, `modify`, `plan`), dan daftar Celah Dokumen SOP dari database `usage_events` tanpa menyimpan isi percakapan (FR10.4).
- **Whitelist & Role Anggota (Tab Whitelist / F8):** Pencarian real-time, filter berdasarkan role, tambah anggota baru ke database, toggle status Aktif/Nonaktif, ubah role, dan hapus anggota.
- **Dokumen SOP PDF & Indexer (Tab Dokumen SOP / F8 & F5):** Menampilkan dokumen SOP aktif, unggah file `.pdf` baru (validasi ekstensi, ukuran maks. 15 MB, dan deteksi PDF berbasis teks vs hasil scan), serta aktivasi ulang versi SOP dari riwayat.

## 9. Integrasi Google Gemini API

### Cara Mengisi `GEMINI_API_KEY`
1. Salin `.env.example` menjadi `.env`:
   ```powershell
   Copy-Item .env.example .env
   ```
2. Buka `.env` dan isi `GEMINI_API_KEY` dengan API key Google Gemini Anda. File `.env` sudah masuk `.gitignore` agar tidak ikut ter-commit.

### Daftar Endpoint AI (Server-Side Only, Metode `POST`)
Seluruh endpoint memerlukan sesi login aktif dan memvalidasi panjang input (`5`–`4000` karakter):
- `actions/ai_idea.php` — **F2: Generator Ide Konten** (`prompt`)
- `actions/ai_script.php` — **F3: Kerangka Script** (`prompt`)
- `actions/ai_modify.php` — **F4: Saran Modifikasi & Diferensiasi** (`prompt`)
- `actions/ai_sop.php` — **F5: Tanya Jawab SOP** (`prompt`, otomatis mengambil konteks dari `sop_chunks` aktif di MySQL)

### Menjalankan Smoke Test AI
```powershell
D:\xampp\php\php.exe tests\smoke_test_ai.php
D:\xampp\php\php.exe tests\smoke_test_telegram.php
```

## 10. Integrasi Telegram Bot (Webhook + Gemini AI)

### Cara Membuat Bot di BotFather & Mengisi `.env`
1. Buka `@BotFather` di Telegram, jalankan `/newbot`, lalu salin token bot Anda.
2. Import tabel sesi percakapan tambahan di phpMyAdmin: `database/telegram_sessions.sql`.
3. Isi variabel berikut di file `.env`:
   - `TELEGRAM_BOT_TOKEN=<token_dari_botfather>`
   - `TELEGRAM_WEBHOOK_SECRET=<string_acak_rahasia>`
   - `GEMINI_API_KEY=<api_key_gemini>`

### Mengatur Webhook HTTPS
Telegram mewajibkan URL HTTPS publik (untuk pengujian lokal XAMPP, gunakan tunnel seperti ngrok):
```bash
curl -X POST "https://api.telegram.org/bot<TELEGRAM_BOT_TOKEN>/setWebhook" \
  -d "url=https://<domain-https-anda>/mmtctv/actions/telegram_webhook.php" \
  -d "secret_token=<TELEGRAM_WEBHOOK_SECRET>"
```

### Daftar Perintah Bot
- `/start` — Menyambut pengguna terverifikasi dan menjelaskan fungsi bot.
- `/help` — Menampilkan panduan penggunaan dan TTL sesi (60 menit).
- `/menu` — Menampilkan daftar fitur sesuai role anggota (`Crew` hanya SOP; `Staf PR`, `Manager`, `Admin` akses penuh).
- `/reset` — Menghapus konteks percakapan pengguna.
- **Chat biasa** — Dijawab melalui `includes/ai_service.php` (Gemini AI) dengan riwayat terisolasi per `chat_id` & `telegram_user_id`.

## 11. Daftar Fitur yang Belum Selesai / Di Luar Scope Web
- **Bot Telegram (F1–F7):** Berjalan sebagai layanan bot Telegram terpisah di luar runtime Apache/PHP XAMPP, namun berbagi skema database `coplan_mmtctv` (`users`, `sop_documents`, `sop_chunks`, `usage_events`).
