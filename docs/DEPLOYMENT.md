# Panduan Deployment Production: Aqua Laundry (`aqua-laundry.imamramahermawan.my.id`)

> **Konteks Dokumen:** Panduan ini disusun berdasarkan analisis mendalam arsitektur deployment yang **berhasil berjalan** di produksi untuk proyek referensi **`hotel-asri.imamramahermawan.my.id`** pada server **Hostdata (DirectAdmin)**, lalu disesuaikan secara spesifik dengan *codebase* **Aqua Laundry** (`https://github.com/studionettra/aqua-laundry`).
>
> **Target Pembaca:** Agen AI / developer pada sesi kerja proyek `C:\laragon\www\aqua laundry` agar implementasi CI/CD (`deploy.yml`), skrip server (`deploy.sh`), konfigurasi `.env`, dan setup SSH/Cron di server berjalan terarah tanpa mengulangi trial-and-error.

---

## 1. Ringkasan Lingkungan Server & Target Deployment

| Komponen | Nilai / Konfigurasi Terverifikasi | Catatan |
| :--- | :--- | :--- |
| **Provider / Panel** | Hostdata — DirectAdmin Control Panel | Sama dengan `hotel-asri` |
| **Domain / Subdomain** | `https://aqua-laundry.imamramahermawan.my.id` | SSL/TLS aktif via DirectAdmin |
| **Document Root (DirectAdmin)** | `/domains/aqua-laundry.imamramahermawan.my.id/public_html` | Harus diarahkan (symlink) ke folder `public/` milik Laravel |
| **Versi PHP Server** | **PHP 8.3** (CLI: `/usr/local/php83/bin/php`) | Memenuhi syarat `composer.json` (`"php": "^8.2"`) |
| **Database Server** | `11.4.13-MariaDB-cll-lve` | Host: `localhost` (UNIX socket `/var/lib/mysql/mysql.sock`) |
| **SQL Mode** | `STRICT_TRANS_TABLES, ERROR_FOR_DIVISION_BY_ZERO, NO_AUTO_CREATE_USER, NO_ENGINE_SUBSTITUTION` | Kompatibel dengan migrasi Laravel 12 |
| **Nama Database** | `imamrama_aqua_laundry` | Sudah dibuat di DirectAdmin (1 user terhubung, 0 tabel) |
| **Repositori GitHub** | `https://github.com/studionettra/aqua-laundry` | Branch kerja: `main`, branch artefak deploy: `production` |

---

## 2. Arsitektur Deployment yang Terbukti Berhasil (`hotel-asri` Pattern)

Pada proyek referensi `hotel-asri`, pendekatan awal berupa SSH/SCP langsung dari GitHub Actions direfaktor menjadi **pola 2-tahap (`Build Production Branch + Server Pull via SSH/Cron`)** karena jauh lebih stabil di shared/cloud hosting Hostdata (tidak membutuhkan Node.js/npm di server hosting dan tidak bergantung pada akses SSH inbound dari runner GitHub):

```text
[Developer Push ke branch `main`]
        │
        ▼
[Tahap 1: GitHub Actions (.github/workflows/deploy.yml)]
  1. Checkout branch `main`
  2. Setup Node.js 22 & jalankan `npm ci && npm run build`
  3. Hapus `public/hot`, verifikasi `public/build/manifest.json`
  4. Force-commit `public/build` ke branch `production` (tanpa mengotori `main`)
        │
        ▼
[Tahap 2: Server Hostdata (SSH + Cron Job menjalankan `deploy.sh`)]
  1. Pastikan `PATH` memuat `/usr/local/php83/bin` & Composer
  2. Pasang atomic lock `.deploy.lock` + `trap cleanup EXIT`
  3. `git fetch origin production` -> bandingkan `HEAD` vs `origin/production`
  4. Jika ada commit baru (atau `--force`):
     - `php artisan down --retry=60`
     - `git reset --hard origin/production`
     - `rm -f public/hot` & `chmod -R 775 storage bootstrap/cache public/uploads/store`
     - `php -d memory_limit=512M composer install --no-dev --optimize-autoloader --no-interaction`
     - `php artisan migrate --force`
     - `php artisan optimize:clear && php artisan optimize`
     - `php artisan up`
```

---

## 3. Hasil Analisis Mendalam: Perbedaan `hotel-asri` vs `aqua-laundry`

Agen **WAJIB** memperhatikan perbedaan teknis berikut agar tidak menyalin konfigurasi secara membabi buta dan menyebabkan *error* di produksi:

### A. Konfigurasi Cache, Queue, & Session di Shared Hosting
* **Status Codebase Terbaru:** Migrasi untuk tabel `user`, `password_reset_tokens`, dan `sessions` (`2026_07_09_000004_create_users_table.php`) maupun tabel `cache`, `cache_locks` (`2026_12_07_103824_create_cache_table.php`), `jobs` (`2026_12_07_103826_create_jobs_table.php`), dan `failed_jobs` (`2026_12_07_105033_create_failed_jobs_table.php`) **sudah tersedia** di repo.
* **Catatan Operasional:** File `.env` lokal memakai `CACHE_STORE=database` dan `QUEUE_CONNECTION=database`. Meski tabelnya kini sudah ada setelah `php artisan migrate --force`, untuk shared hosting Hostdata **tetap disarankan memakai `CACHE_STORE=file` dan `QUEUE_CONNECTION=sync`** (sesuai `.env.example`) agar lebih ringan tanpa beban query cache ke database dan tanpa perlu menjalankan daemon `queue:work`. `SESSION_DRIVER=database` aman digunakan karena tabel `sessions` tersedia.

### B. Kritis — `DEMO_MODE` untuk Portofolio Showcase
* **Temuan:** `config/app.php` membaca `'demo_mode' => (bool) env('DEMO_MODE', false)`. View `resources/views/login.blade.php` menggunakan `config('app.demo_mode')` untuk menampilkan panel **Akses Cepat Login (1-Klik)** (`Administrator`, `Operator Kasir`, `Pimpinan`).
* **Risiko:** `.env.example` bernilai `DEMO_MODE=false`. Jika lupa diubah di server, tombol quick login portofolio tidak akan muncul.
* **Solusi Wajib:** Set `DEMO_MODE=true` di `.env` produksi. Karena `login.blade.php` membaca lewat `config('app.demo_mode')` (bukan `env()` langsung), perintah `php artisan optimize` (`config:cache`) aman dijalankan.

### C. HTTPS & Reverse Proxy Sudah Siap di Kode
* `app/Providers/AppServiceProvider.php` sudah memiliki `URL::forceScheme('https')` saat `$this->app->isProduction()`.
* `bootstrap/app.php` sudah memiliki `$middleware->trustProxies(at: '*')`.
* Pastikan `APP_ENV=production` dan `APP_URL=https://aqua-laundry.imamramahermawan.my.id` di `.env` produksi agar tidak terjadi *mixed content* maupun kegagalan CSRF (`419`).

### D. Perbedaan Stack Frontend & Package
* **Frontend:** `hotel-asri` memakai Inertia React + Vite 8, sedangkan `aqua-laundry` memakai **Blade + Mazer static assets** (`public/template/dist/...`, `public/aquaLaundry_logo.png`, `public/vendor/sweetalert/`) serta CDN (`Bootstrap 5.3.3` di login, `SweetAlert2`, `ApexCharts`, `Select2`). `package.json` tetap memiliki Vite 7 + Tailwind v4 (`resources/views/welcome.blade.php` mengecek `public/build/manifest.json`). Tetap jalankan `npm ci && npm run build` di CI (`deploy.yml`) agar pipeline seragam dan siap pakai jika aset Vite digunakan di kemudian hari.
* **Otorisasi:** `hotel-asri` memakai `spatie/laravel-permission` (sehingga `deploy.sh` memanggil `php artisan permission:cache-reset`). `aqua-laundry` **tidak** memakai Spatie Permission (memakai model `Level` + middleware `CheckLevel`), sehingga baris `permission:cache-reset` tidak diperlukan di `deploy.sh`.
* **Storage, Profil Toko & Upload Logo Dinamis:** Pengaturan pajak dan profil toko disimpan di tabel `settings` database (di-cache via `Cache::rememberForever('store_profile', ...)` di `App\Models\Setting` dan otomatis ter-reset saat `deploy.sh` menjalankan `php artisan optimize:clear`). Logo default berada di `public/aquaLaundry_logo.png`, sedangkan logo kustom yang diunggah admin melalui menu **Profil Toko** (`/store-profile`) disimpan ke `public/uploads/store/` (`StoreProfileController`). Karena `/public/uploads/store/*` di-ignore oleh Git (kecuali `.gitkeep`) dan `deploy.sh` memakai `git reset --hard origin/production` (bukan `git clean -fd`), logo yang sudah diunggah di server **tidak akan terhapus** saat deploy ulang. Pastikan direktori `storage/`, `bootstrap/cache/`, dan `public/uploads/store/` selalu dibuat dan memiliki izin `775`.

### E. Seeding Awal Data Portofolio
* Database `imamrama_aqua_laundry` saat ini kosong (`0` tabel).
* `DatabaseSeeder` memanggil `UserSeeder`, `TypeOfServiceSeeder`, dan `DummyDataSeeder` (seluruhnya *idempotent* dengan `firstOrCreate`/`updateOrCreate`/pengecekan `order_code`).
* Jalankan `php artisan db:seed --force` **hanya satu kali saat setup awal di server** (jangan dimasukkan ke dalam loop `deploy.sh` agar data demo/transaksi baru yang diuji pengunjung tidak tertimpa setiap kali deploy ulang).

---

## 4. Langkah 1 — File CI/CD di Repositori `aqua-laundry`

Kedua file berikut disiapkan di branch `main` (commit & push ke GitHub `https://github.com/studionettra/aqua-laundry`):

### 4.1. `.github/workflows/deploy.yml`

```yaml
name: Build Production Branch

on:
  push:
    branches:
      - main
  workflow_dispatch:

permissions:
  contents: write

concurrency:
  group: build-production-branch
  cancel-in-progress: false

jobs:
  build-production:
    name: Build Vite Assets & Push production Branch
    runs-on: ubuntu-latest

    steps:
      - name: Checkout main
        uses: actions/checkout@v4
        with:
          fetch-depth: 0

      - name: Setup Node.js
        uses: actions/setup-node@v4
        with:
          node-version: '22'
          cache: 'npm'

      - name: Install NPM dependencies & build Vite assets
        run: |
          npm ci
          npm run build
          rm -f public/hot
          test -f public/build/manifest.json

      - name: Commit & push build to production branch
        run: |
          git config user.name "github-actions[bot]"
          git config user.email "41898282+github-actions[bot]@users.noreply.github.com"

          git checkout -B deploy-production
          rm -f public/hot
          git add -f public/build

          if ! git diff --cached --quiet; then
            git commit -m "build(production): release ${GITHUB_SHA::7}"
          fi

          git push origin deploy-production:production --force
```

> **Catatan untuk Agen:** Pastikan `package-lock.json` ada dan sinkron di repo (`npm ci` membutuhkannya), serta pastikan di GitHub Repository Settings -> **Actions -> General -> Workflow permissions** dipilih **Read and write permissions** agar `git push origin deploy-production:production --force` tidak ditolak (`403`).

### 4.2. `deploy.sh` (di root proyek)

```bash
#!/bin/bash
set -euo pipefail

# Pastikan PHP 8.3 & composer selalu ditemukan saat dijalankan lewat Cron atau non-interactive SSH
export PATH="/usr/local/php83/bin:/usr/local/bin:/usr/bin:/bin:$PATH"

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

LOCK_DIR="$APP_DIR/.deploy.lock"
if ! mkdir "$LOCK_DIR" 2>/dev/null; then
    echo "Deploy sedang berjalan di proses lain, lewati."
    exit 0
fi

MAINTENANCE_ACTIVE=0
cleanup() {
    if [ "$MAINTENANCE_ACTIVE" -eq 1 ] && [ -f "$APP_DIR/artisan" ] && [ -f "$APP_DIR/.env" ]; then
        php artisan up || true
    fi
    rmdir "$LOCK_DIR" 2>/dev/null || true
}
trap cleanup EXIT

git fetch origin production --quiet

LOCAL_REV="$(git rev-parse HEAD 2>/dev/null || echo 'none')"
REMOTE_REV="$(git rev-parse origin/production)"

if [ "$LOCAL_REV" = "$REMOTE_REV" ] && [ "${1:-}" != "--force" ]; then
    exit 0
fi

echo "[$(date '+%Y-%m-%d %H:%M:%S')] Memulai deploy $LOCAL_REV -> $REMOTE_REV"

mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    public/uploads/store

if [ -f .env ] && [ -f artisan ] && [ -d vendor ]; then
    php artisan down --retry=60 || true
    MAINTENANCE_ACTIVE=1
fi

git reset --hard origin/production
rm -f public/hot
chmod +x deploy.sh
chmod -R 775 storage bootstrap/cache public/uploads/store

COMPOSER_BIN="$(command -v composer || echo /usr/local/bin/composer)"
php -d memory_limit=512M "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction

if [ -f .env ]; then
    php artisan migrate --force
    php artisan optimize:clear
    php artisan optimize
    php artisan up
    MAINTENANCE_ACTIVE=0
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] Deploy selesai!"
else
    echo "WARNING: .env belum ada di $APP_DIR. Buat .env lalu jalankan key:generate, migrate, db:seed, dan optimize."
fi
```

> **Catatan penting tentang `chmod +x deploy.sh`:** Saat meng-commit `deploy.sh` dari Windows (Laragon), set permission executable di Git index agar otomatis executable saat di-clone:
> ```bash
> git update-index --chmod=+x deploy.sh
> ```

---

## 5. Langkah 2 — Setup Awal di Server Hostdata via SSH

Lakukan langkah ini **satu kali** melalui terminal SSH ke akun Hostdata (`imamrama`), setelah workflow GitHub Actions pada Langkah 1 selesai menghasilkan branch `production`.

### 5.1. Struktur Direktori & Pemetaan `public_html` (Wajib Aman!)
Di DirectAdmin, Document Root subdomain adalah:
`/home/imamrama/domains/aqua-laundry.imamramahermawan.my.id/public_html`

**Jangan** menaruh seluruh source code Laravel (termasuk `.env` dan `.git`) langsung di dalam `public_html`. Gunakan struktur terpisah + symlink persis seperti praktik aman Laravel di DirectAdmin:

```bash
# 1. Pastikan PHP CLI yang aktif adalah 8.3
export PATH="/usr/local/php83/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
php -v

# 2. Masuk ke direktori domain subdomain
cd ~/domains/aqua-laundry.imamramahermawan.my.id

# 3. Backup/hapus folder public_html bawaan DirectAdmin (cek isinya dulu bila perlu)
ls -la public_html
mv public_html public_html_bak

# 4. Clone branch `production` ke folder `app` (atau nama folder aplikasi pilihan)
git clone -b production https://github.com/studionettra/aqua-laundry.git app

# 5. Buat symlink public_html -> app/public
ln -s ~/domains/aqua-laundry.imamramahermawan.my.id/app/public ~/domains/aqua-laundry.imamramahermawan.my.id/public_html

# Verifikasi symlink
ls -la ~/domains/aqua-laundry.imamramahermawan.my.id/public_html
```

> **Jika repositori bersifat Private:** Gunakan SSH URL (`git@github.com:studionettra/aqua-laundry.git`) dengan Deploy Key di `~/.ssh/` server, atau GitHub Personal Access Token (PAT) sesuai setup SSH yang dipakai di `hotel-asri`.
>
> **Jika sebelumnya pernah ada folder/deploy lama di `public_html`:** Hapus atau pindahkan `public_html_bak` setelah aplikasi baru dipastikan berjalan normal.

### 5.2. Membuat & Mengisi `.env` Produksi di Server

Masuk ke folder aplikasi (`cd ~/domains/aqua-laundry.imamramahermawan.my.id/app`), buat `.env`:

```bash
cp .env.example .env
nano .env
```

Gunakan konfigurasi produksi berikut (sesuaikan password database `imamrama_aqua_laundry`):

```env
APP_NAME="Aqua Laundry"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
DEMO_MODE=true
APP_URL=https://aqua-laundry.imamramahermawan.my.id

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

APP_MAINTENANCE_DRIVER=file

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=imamrama_aqua_laundry
DB_USERNAME=imamrama_aqua_laundry
DB_PASSWORD=ISI_PASSWORD_DB_DARI_DIRECTADMIN

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync

CACHE_STORE=file

MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@aqua-laundry.imamramahermawan.my.id"
MAIL_FROM_NAME="${APP_NAME}"

VITE_APP_NAME="${APP_NAME}"
```

> **Catatan `DB_USERNAME` & `DB_HOST`:**
> * Cek kembali username database yang terhubung ke `imamrama_aqua_laundry` di DirectAdmin -> **Databases -> Manage** (pada screenshot terlihat `Users: 1`). Jika dibuat mode sederhana, biasanya user-nya bernama `imamrama_aqua_laundry`.
> * Jika `DB_HOST=localhost` menemui kendala socket di CLI/PHP, alternatifnya gunakan `DB_HOST=127.0.0.1` atau tambahkan `DB_SOCKET=/var/lib/mysql/mysql.sock`.
> * Set `SESSION_SECURE_COOKIE=true` **setelah** sertifikat SSL/TLS (Let's Encrypt) di DirectAdmin aktif untuk `aqua-laundry.imamramahermawan.my.id`. Jika sedang uji coba HTTP sebelum SSL terbit, sementara pakai `false` lalu ubah ke `true`.

### 5.3. Install Dependensi, Generate Key, Migrasi, Seeding Awal, & Optimize

Masih di dalam `~/domains/aqua-laundry.imamramahermawan.my.id/app`:

```bash
# 1. Buat direktori writable & atur permission
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    public/uploads/store
chmod -R 775 storage bootstrap/cache public/uploads/store
chmod +x deploy.sh

# 2. Install dependency PHP production
php -d memory_limit=512M "$(command -v composer || echo /usr/local/bin/composer)" install --no-dev --optimize-autoloader --no-interaction

# 3. Generate APP_KEY (hanya sekali saat pertama kali!)
php artisan key:generate --force

# 4. Jalankan migrasi & seed data portofolio awal
php artisan migrate --force
php artisan db:seed --force

# 5. (Opsional) Buat storage symlink
php artisan storage:link || true

# 6. Cache konfigurasi, route, dan view
php artisan optimize:clear
php artisan optimize
```

---

## 6. Langkah 3 — Otomasi Auto-Deploy via Cron Job (DirectAdmin / SSH)

Agar setiap `git push` ke branch `main` (yang memicu GitHub Actions update branch `production`) otomatis ter-deploy ke server Hostdata, pasang Cron Job yang menjalankan `deploy.sh` secara berkala (misal setiap 1 atau 2 menit) **sama seperti pada `hotel-asri`**:

Di DirectAdmin -> **Advanced Features -> Cron Jobs** (atau via `crontab -e` di SSH):

```cron
* * * * * /bin/bash /home/imamrama/domains/aqua-laundry.imamramahermawan.my.id/app/deploy.sh >> /home/imamrama/domains/aqua-laundry.imamramahermawan.my.id/deploy.log 2>&1
```

*(Sesuaikan `/home/imamrama/...` dengan path `pwd` absolut hasil output SSH pada akun Anda.)*

Untuk memicu deploy manual kapan saja lewat SSH:
```bash
cd ~/domains/aqua-laundry.imamramahermawan.my.id/app && ./deploy.sh --force
```

---

## 7. Checklist Verifikasi Pasca-Deployment

Setelah deployment selesai, agen atau pengguna wajib memverifikasi poin-poin berikut:

1. **SSL/TLS, Health Check, & URL:**
   * Akses `https://aqua-laundry.imamramahermawan.my.id` — tidak ada warning sertifikat dan tidak ada *mixed content* (semua asset CSS/JS/logo dimuat lewat `https://`).
   * Akses `https://aqua-laundry.imamramahermawan.my.id/up` — mengembalikan status HTTP **200 OK** (health check Laravel).
2. **Halaman Login & Demo Mode:**
   * Logo `aquaLaundry_logo.png` dan ikon Bootstrap Icons muncul normal.
   * Panel kanan **Akses Cepat Login** (3 kartu: `Administrator`, `Operator Kasir`, `Pimpinan`) muncul (`DEMO_MODE=true`).
3. **Alur Login & Session Database:**
   * Uji klik salah satu akun demo (mis. `admin@gmail.com` / `12345678`) — berhasil masuk ke `/dashboard` tanpa error `419 Page Expired` atau `500`.
4. **Database & Seeder:**
   * Dashboard menampilkan statistik order hari ini, antrean cucian belum diambil, dan grafik tren 7 hari pada role `Pimpinan`.
   * Uji halaman `/tax`, `/transaction`, `/pickup`, dan `/report` berjalan tanpa error.
5. **Profil Toko & Upload Logo (`public/uploads/store`):**
   * Login sebagai `Administrator`, buka `/store-profile`, lalu uji unggah logo kustom dan simpan (atau reset kembali setelah uji coba).
   * Pastikan file tersimpan di `public/uploads/store/`, tidak gagal permission, tampil di halaman login, sidebar, favicon, cetak nota (`/transaction/{id}/print`), dan cetak laporan (`/report/print`), serta tetap bertahan setelah menjalankan `./deploy.sh --force`.
6. **Keamanan Web Root:**
   * Uji akses `https://aqua-laundry.imamramahermawan.my.id/.env` dan `https://aqua-laundry.imamramahermawan.my.id/.git/config` — harus mengembalikan **403 / 404** (tidak boleh terbaca publik).
7. **End-to-End CI/CD Test:**
   * Lakukan commit kecil di `main` -> pantau GitHub Actions **Build Production Branch** hijau -> cek `deploy.log` di server untuk memastikan `deploy.sh` otomatis menarik commit terbaru dari `origin/production`.

---

## 8. Troubleshooting Cepat (Hostdata / DirectAdmin)

| Gejala | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| **`Table '...cache' doesn't exist`** | `php artisan migrate --force` belum dijalankan saat memakai `CACHE_STORE=database` | Jalankan `php artisan migrate --force`, atau gunakan `CACHE_STORE=file` di `.env` produksi lalu jalankan `php artisan optimize:clear && php artisan optimize`. |
| **Gagal upload logo di `/store-profile`** | Folder `public/uploads/store` belum ada atau tidak writable | Jalankan `mkdir -p public/uploads/store && chmod -R 775 public/uploads/store` di folder `app/`. |
| **`Deploy sedang berjalan di proses lain, lewati` muncul terus** | Direktori `.deploy.lock` tertinggal akibat proses sebelumnya terhenti paksa (`SIGKILL`/reboot) | Pastikan tidak ada `deploy.sh` aktif (`ps aux \| grep deploy.sh`), lalu hapus lock: `rmdir ~/domains/aqua-laundry.imamramahermawan.my.id/app/.deploy.lock`. |
| **`403 Forbidden` / Halaman kosong di domain** | `public_html` belum di-symlink ke `app/public`, atau opsi `FollowSymLinks` / index salah | Pastikan symlink `public_html -> .../app/public` valid dan `public/.htaccess` ada. |
| **GitHub Actions gagal push ke `production` (`403`)** | Permission workflow GitHub masih read-only | Buka Repo Settings -> Actions -> General -> Workflow permissions -> pilih **Read and write permissions**. |
| **`php: command not found` atau versi PHP salah di Cron** | Cron tidak memuat PATH PHP 8.3 | Pastikan baris `export PATH="/usr/local/php83/bin:/usr/local/bin:/usr/bin:/bin:$PATH"` ada di bagian atas `deploy.sh`. |
| **`419 Page Expired` saat login** | `APP_URL` tidak cocok `https://...`, atau `SESSION_SECURE_COOKIE=true` saat akses masih `http://` | Pastikan SSL aktif, `APP_URL=https://aqua-laundry.imamramahermawan.my.id`, dan `php artisan config:clear`. |
| **Tombol 1-Klik Demo Login tidak muncul** | `DEMO_MODE` masih `false` atau config cache masih menyimpan nilai lama | Set `DEMO_MODE=true` di `.env`, lalu jalankan `php artisan optimize:clear && php artisan optimize`. |
