# Proposal Pengembangan Aplikasi Herlink

**Sistem Servis AC Masjid & Musholla — Forum Posyantek Kota Bekasi**
Mode: proposal (Mode A) | Status: draf untuk ditinjau | Versi: 1.0

---

## 1. Ringkasan

Herlink sudah berjalan sebagai aplikasi Laravel 13 / PHP 8.3 / MySQL dengan satu database terpadu.
Tiga peran pengguna sudah aktif: **Pengurus DKM / Marbot** (tanpa login), **Admin Pengelola**,
**Teknisi Lapangan**. Delapan status pesanan menjadi tulang punggung alur kerja, dari
`pesanan_baru` sampai `selesai` (Selesai & Lunas) dan `batal`.

Dokumen ini merangkum kondisi teknis saat ini, lalu mengusulkan peningkatan berurutan prioritas
beserta perkiraan usaha dan risikonya.

## 2. Kondisi saat ini (terverifikasi)

| Aspek | Keadaan |
|---|---|
| Stack | Laravel 13.17, PHP 8.3, MySQL, Blade + Alpine.js, Vite |
| Paket utama | `barryvdh/laravel-dompdf` (PDF), `spatie/laravel-activitylog` (audit), `spatie/laravel-backup` |
| Peran | Middleware `EnsureRole`; grup route `teknisi` (role technician), admin (role admin), publik tanpa login |
| Keamanan publik | Middleware `AiScraperProtection`, honeypot di form, throttle per aksi (`public-order`, `order_track`, `order_status`, `order_public_receipt`) |
| Kuitansi | Halaman `/admin/order/{id}/receipt`, PDF `/pdf`, publik hanya untuk status `selesai` |
| Notifikasi | Tautan WhatsApp `wa.me` (dikirim manual oleh Admin/Teknisi/Pemesan) |
| Backup | `backup:run` harian 02:00, `backup:clean` mingguan Senin 03:00 |
| Tes | Feature test (Admin, Teknisi, Order, Auth, AuditLog, EndToEnd, ActionSnapshot) + Unit `AcPricingServiceTest` |

## 3. Temuan & prioritas

### P0 — Wajib beres sebelum dipakai publik

| # | Temuan | Dampak | Usulan | Perkiraan |
|---|---|---|---|---|
| 1 | **Mode Demo dapat dinyalakan di server produksi** (`Setting::demoMode()`) dan menampilkan daftar akun uji di `/login` | Kredensial terpapar | Kunci Mode Demo ke `APP_ENV=local` saja, atau matikan total di produksi | 0,5 hari |
| 2 | **Kata sandi akun seed (`password123`) masih sama untuk semua akun** | Akun admin mudah ditebak | Wajib ganti sandi saat pertama login / reset sebelum go-live | 0,5 hari |
| 3 | **Signing key `APP_KEY` dan kredensial DB masih di `.env` lokal** | Kebocoran bila repo dibagikan | Pastikan `.env` tidak ikut repo; siapkan `.env.example` | 0,25 hari |

### P1 — Peningkatan nilai pakai

| # | Usulan | Manfaat | Perkiraan |
|---|---|---|---|
| 4 | **Notifikasi WhatsApp otomatis lewat antrean** (template pesan untuk: pesanan masuk, teknisi dijadwalkan, pekerjaan selesai, kuitansi terbit) | DKM tidak perlu memantau halaman status setiap saat | 3–4 hari |
| 5 | **Antrean (queue) untuk proses berat**: unggah gambar, kompresi, pengiriman PDF/notifikasi | Respons halaman tetap cepat saat banyak pesanan | 1–2 hari |
| 6 | **Rekap bulanan otomatis**: jumlah pesanan, pendapatan, per teknisi, per masjid (ekspor XLSX/PDF) | Bahan laporan pengurus/posyantek | 2 hari |
| 7 | **Pengingat servis berikutnya**: pakai `servis terakhir` per masjid/unit AC, ajukan jadwal rutin | Mencegah AC rusak berat, mendorong pesanan berulang | 1,5 hari |
| 8 | **Pintasan pesan WhatsApp sekali tekan** di halaman status dan kuitansi (salin nomor otomatis) | Mengurangi salah ketik nomor | 0,5 hari |

### P2 — Penyempurnaan

| # | Usulan | Perkiraan |
|---|---|---|
| 9 | Halaman publik "riwayat servis masjid" terverifikasi nomor order | 1,5 hari |
| 10 | Laporan kerusakan berulang per unit AC (kompresor, kapasitor, PCB) | 1 hari |
| 11 | Dukungan multi-kota / cabang posyantek | 2–3 hari |
| 12 | Mode gelap dan peningkatan aksesibilitas lanjutan | 1 hari |

## 4. Ringkasan usaha

| Prioritas | Butir | Perkiraan total |
|---|---|---|
| P0 | 3 butir | ±1,25 hari |
| P1 | 5 butir | ±8–9,5 hari |
| P2 | 4 butir | ±6–8 hari |

Angka adalah perkiraan kasar perbutir, belum termasuk pengujian penerimaan di lapangan.

## 5. Risiko & mitigasi

| Risiko | Mitigasi |
|---|---|
| Kredensial demo dipakai di produksi | Uji nonaktifkan Mode Demo; pakai akun non-seed untuk uji coba |
| Nomor WhatsApp tidak aktif / salah format | Validasi 08…/628… sudah ada di form; tambahkan verifikasi saat pendaftaran teknisi |
| Data masjid dobel (nama sama ditulis beda) | Normalisasi nama masjid di pencarian sebelum membuat entri baru |
| Sparepart tanpa bukti harga | Lampirkan foto nota pada entri suku cadang |
| Perubahan alur setelah pelatihan | Kunci istilah status di deck pelatihan; setiap perubahan mencerminkan pembaruan dokumen |

## 6. Rekomendasi

1. Kerjakan seluruh butir **P0** sebelum go-live (kurang dari dua hari kerja).
2. Jalankan **pelatihan per peran** memakai deck `Pelatihan_Herlink_Servis_AC.pptx` yang sudah tersedia.
3. Setelah pelatihan, kerjakan **P1 butir 4 dan 5** (notifikasi otomatis + antrean) karena dampaknya paling terasa
   bagi pengguna.
4. Butir lain mengikuti masukan hasil pelatihan.

---

*Disusun berdasarkan pembacaan kode dan pengujian aplikasi pada 23 Desember 2026.*
