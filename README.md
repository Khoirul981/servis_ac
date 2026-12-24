# 🕌 Sistem Manajemen Servis AC Masjid & Musholla (Versi V2)

Sistem informasi operasional perawatan dan perbaikan AC masjid yang disederhanakan (*anti-overengineered*), berfokus pada kemudahan penggunaan bagi pengurus DKM/marbot (usia 40+), kemudahan teknisi lapangan (gaya aplikasi ojek online), dan meja pengelola satu pintu bagi admin.

Repository GitHub: [https://github.com/Khoirul981/servis_ac](https://github.com/Khoirul981/servis_ac)

---

## 🌟 Fitur Utama Berdasarkan Peran

### 1. Pengurus DKM / Marbot (Pemesan - Tanpa Login)
- **Akses Publik**: Buka langsung di browser HP tanpa perlu daftar atau login.
- **Formulir Bertahap**: Diisi langkah demi langkah (1. Lokasi Masjid → 2. Kontak → 3. Rincian AC → 4. Jadwal & Konfirmasi) dengan tombol Lanjut/Kembali dan indikator langkah, memudahkan pengguna usia lanjut.
- **Pencarian Masjid Pintar**: Dilengkapi pencarian otomatis (*autocomplete*) untuk masjid lama yang pernah servis atau form instan untuk masjid baru.
- **Batas per Ukuran PK**: Tombol **Gunakan Data AC Terdaftar** mengisi rincian AC otomatis dari inventaris masjid. Jumlah tiap baris dibatasi sesuai jumlah terdaftar untuk ukuran PK tersebut (mis. 1 PK maks. 2 unit), namun pengguna tetap boleh mengisi lebih sedikit bila tidak semua AC perlu diservis.
- **Pilihan Keluhan Sentuh**: Tombol kartu sentuh besar (*Cuci Rutin*, *Kurang Dingin/Bocor*, *Mati Total*).
- **Counter Unit AC**: Tombol sentuh `+` dan `−` besar ramah jempol.
- **Estimasi Biaya Real-Time**: Perkiraan total biaya langsung tampil saat memilih keluhan dan jumlah AC.
- **Nomor Pesanan Acak**: Nomor registrasi dibuat acak & atomik (format `SO-Ymd-XXXXXX`) sehingga aman dari duplikasi saat banyak pemesan mengirim bersamaan.
- **Perlindungan Anti-Spam**: *Honeypot field*, *rate limiting* per IP (maksimal 3 pesanan/jam per nomor WA), serta verifikasi kepemilikan nomor WhatsApp saat melacak pesanan agar data order orang lain tidak dapat diakses dengan menebak nomor registrasi.
- **Integrasi WhatsApp Aman**: Tombol konfirmasi rincian pesanan ke WhatsApp Admin diproses lewat *redirect* server-side, sehingga nomor telepon tidak terekspos di sisi klien.

### 2. Teknisi Lapangan (Mobile-Friendly Dashboard)
- **Tampilan Khusus Smartphone**: Optimal di layar HP (360px – 420px).
- **Navigasi 1-Sentuh**: Tombol **Google Maps** langsung membuka rute GPS ke masjid.
- **Komunikasi Cepat**: Tombol **WhatsApp DKM** langsung membuka chat dengan kontak pengurus.
- **Alur Kerja 4 Langkah di Lokasi**:
  1. `[ 🟢 Saya Sudah Tiba & Mulai Bekerja ]` (Status $\rightarrow$ `dikerjakan`)
  2. `[ 📸 Kamera Foto Bukti ]` (Kompresi foto otomatis di browser HP $\le$ 500 KB agar hemat kuota seluler)
  3. `[ ➕ Tambah Biaya Sparepart/Freon ]` (Input komponen & biaya jika ada kerusakan tak terduga)
  4. `[ ✅ Pekerjaan Selesai ]` (Kunci pengaman berlapis: status wajib `dikerjakan` & wajib ada minimal 1 foto bukti $\rightarrow$ Status $\rightarrow$ `menunggu_bayar`)
- **Unggah Foto Aman**: Foto bukti & bukti pembayaran divalidasi MIME type di sisi server (`getMimeType` + `getimagesize`) dan diberi nama berbasis *hash* acak, mencegah unggahan berbahaya.

### 3. Meja Pengelola Admin (Pusat Kendali Operasional)
- **Papan Operasional 4 Tab Status**:
  - `📥 Pesanan Masuk`: Order baru dari web yang butuh penugasan teknisi & jam kedatangan.
  - `🚀 Sedang Berjalan`: Memantau teknisi mana yang sedang bertugas di lokasi masjid.
  - `💰 Menunggu Bayar`: Servis fisik beres, siap diverifikasi pembayarannya.
  - `✅ Riwayat Beres`: Arsip seluruh servis yang telah lunas.
- **Verifikasi Pelunasan Ber-kata Sandi**: Verifikasi metode bayar (Transfer Bank, QRIS, Tunai titip teknisi) wajib disertai konfirmasi kata sandi admin; hanya berlaku pada tahap setelah pekerjaan selesai.
- **Kuitansi Resmi & Kirim WA**: Halaman kuitansi resmi siap cetak + tombol kirim teks kuitansi otomatis ke nomor WhatsApp DKM. Kuitansi publik dilindungi *signed URL* (berlaku 30 hari) dan hanya dapat diakses admin/teknisi yang login atau pemegang tautan resmi.
- **Master Data**: Kelola data masjid, penambahan unit AC per ruangan, dan akun petugas (kata sandi minimal 8 karakter).
- **Mode Demo**: Tombol ON/OFF untuk menampilkan/menyembunyikan daftar akun uji coba di halaman login.

---

## 👥 Akun Uji Coba Default

| Peran | Email / Nomor Login | Kata Sandi | Akses Halaman |
|---|---|---|---|
| **Admin Pengelola** | `admin@servisac.com` *(atau `081234567890`)* | `password123` | `/admin` |
| **Teknisi Lapangan 1** | `budi@servisac.com` *(atau `081298765432`)* | `password123` | `/teknisi` |
| **Teknisi Lapangan 2** | `agus@servisac.com` *(atau `081311223344`)* | `password123` | `/teknisi` |
| **DKM / Marbot** | *Tanpa Login* | - | `/` atau `/pesan` |

---

## 🚀 Instalasi & Menjalankan di Komputer Lokal

### 1. Prasyarat
- **PHP $\ge$ 8.3** (ekstensi: `pdo_mysql`, `mbstring`, `gd`, `fileinfo`)
- **Composer**
- **Node.js & NPM** (untuk Vite/asset)
- **MySQL 8.0** (Laragon sudah otomatis menyediakannya)
- **Git**

### 2. Clone Repository
```bash
git clone https://github.com/Khoir981/servis_ac.git
cd servis_ac
```

### 3. Install Dependensi
```bash
composer install
npm install
```

### 4. Konfigurasi Lingkungan (`.env`)
```bash
# Windows (PowerShell)
Copy-Item .env.example .env
# macOS / Linux
cp .env.example .env
```
Lalu sesuaikan `.env`:
```env
APP_NAME="Servis AC Masjid"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=servis_ac
DB_USERNAME=root
DB_PASSWORD=

# Mode demo (lihat bagian Mode Demo di bawah)
DEMO_MODE=true
```
Buat database `servis_ac` terlebih dahulu (via Laragon, phpMyAdmin, atau CLI):
```sql
CREATE DATABASE servis_ac CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Generate App Key & Migrasi + Seed Data
```bash
php artisan key:generate
php artisan migrate --seed
```
`--seed` mengisi akun uji coba, contoh masjid, unit AC, dan order (lihat tabel Akun Uji Coba di atas).

### 6. Build Asset & Jalankan Server
```bash
npm run build
php artisan serve
```
Buka di browser:
- **Form Pemesanan DKM (Halaman Depan)**: `http://localhost:8000/`
- **Halaman Login Petugas**: `http://localhost:8000/login`
- **Meja Admin**: `http://localhost:8000/admin`

> Tips: gunakan `composer run dev` untuk menjalankan server + Vite + queue sekaligus selama pengembangan.

---

## 🎛️ Mode Demo

Mode Demo mengatur tampilnya **daftar akun uji coba cepat** (tombol isi-otomatis) di halaman login.

- **ON** (default): halaman `/login` menampilkan tombol Admin & Teknisi Budi untuk isi kredensial otomatis — memudahkan demo/presentasi.
- **OFF**: daftar tersebut **hilang** dari halaman login (form tetap bisa dipakai dengan kredensial manual).

**Cara mengubah:**
- **Tombol di aplikasi**: Admin membuka **Meja Operasional** (`/admin`) lalu klik tombol **Mode Demo: ON/OFF** di kanan atas. Status tersimpan di tabel `settings` dan langsung berlaku.
- **Default via env**: atur `DEMO_MODE=true|false` di `.env` (dipakai bila belum pernah diubah dari tombol admin).

---

## 🧪 Menjalankan Pengujian Otomatis

Seluruh logika alur kerja dilindungi oleh 116 pengujian otomatis (*Feature*, *Unit* & *Snapshot* Tests):

```bash
php artisan test
```

Snapshot per aksi (HTML/JSON/redirect) tersimpan di `tests/Feature/__snapshots__`. Perbarui snapshot bila tampilan berubah:

```powershell
$env:SNAPSHOT_UPDATE=1; php artisan test --filter=ActionSnapshotTest
```

**Screenshot tiap aksi (visual, via Laravel Dusk + Chrome headless)** tersimpan di `tests/Browser/screenshots/*.png`. Jalankan server terlebih dahulu:

```powershell
php artisan serve
php artisan dusk --filter=ActionScreenshotTest
```

> ChromeDriver lokal sudah disertakan di `tests/Browser/chromedriver.exe`. Bila perlu ganti versi Chrome, unduh ChromeDriver yang cocok dari https://googlechromelabs.github.io/chrome-for-testing/ dan timpa berkas tersebut.

Semua pengujian mencakup:
- Pengujian autentikasi (termasuk normalisasi nomor login, *rate limiting*, dan Mode Demo) dan pemisahan peran admin/teknisi.
- Pengujian form publik pemesanan, honeypot, verifikasi kepemilikan WhatsApp, dan rate limiter.
- Pengujian lembar kerja mobile teknisi, kunci status pekerjaan, dan unggah foto.
- Pengujian meja admin, penugasan jadwal, verifikasi pelunasan ber-kata sandi, dan kuitansi ber-*signed URL*.
- Pengujian matriks tarif AC (*Unit Test* `AcPricingService`).
- **Snapshot tiap aksi** (`ActionSnapshotTest`) untuk seluruh route publik, auth, admin, dan teknisi.
- Pengujian simulasi siklus penuh (*End-to-End Workflow*).

---

## 🔒 Catatan Keamanan & Lingkungan Lokal

- **Cookie Sesi Aman**: `config/session.php` kini mengaktifkan enkripsi sesi, `secure` cookie, dan `same_site=strict`. Untuk pengembangan lokal via `http://` (Laragon), set `SESSION_SECURE_COOKIE=false` di `.env` agar sesi/login tidak gagal; biarkan `true` di produksi (HTTPS).
- **Rate Limiter**: Dikonfigurasi di `AppServiceProvider` (login, order publik, lacak/status, kuitansi, autocomplete).
