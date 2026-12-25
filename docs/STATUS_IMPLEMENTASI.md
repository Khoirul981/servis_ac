# Status Implementasi — Herlink Servis AC Masjid & Musholla

**Terakhir diperbarui:** 25 Desember 2026
**Branch:** `feat/ui-updates`
**Commit terakhir:** `74c200f` — *feat: WCAG AA contrast, mobile UX, scheduling conflict, printable WO, payer fields, PK range form*

> Catatan: perbaikan error validasi form pemesanan (ringkasan error server-side, `@js()` di atribut Alpine, error inline) sudah selesai dan lolos tes, tetapi **belum di-commit**.

---

## ✅ Sudah Diimplementasikan

| # | Fitur | Keterangan |
|---|-------|------------|
| 1 | **SO reset per hari** | Format nomor pesanan `SO-YYYYMMDD-XXXXXX` (`OrderController`) — prefix tanggal berubah tiap hari, suffix acak 6 karakter unik |
| 2 | **WO / lembar kerja bisa di-print teknisi** | Halaman cetak work order teknisi (`resources/views/technician/print.blade.php`, route `technician.order.print`) untuk dicetak fisik |
| 3 | **Identifikasi pembayaran oleh orang lain** | Field `payer_name` / `payer_relation` pada `Order` (migration `2026_12_23_000001_add_payer_fields_to_orders_table.php`); bila pembayar ≠ PIC masjid, admin wajib verifikasi `payer_verified` sebelum konfirmasi pembayaran |
| 4 | **Harga per range PK (form publik)** | 3 range PK: `< 1 PK`, `1–5 PK`, `> 5 PK` dengan tarif bertingkat per kategori layanan (Cuci Rutin, Kurang Dingin, Mati Total); data master AC di admin/teknisi tetap memakai nilai PK detail |
| 5 | **Pencegahan bentrok jadwal teknisi** | Overlap jam servis terdeteksi (legacy `09:00 WIB` dipetakan ke slot kanonis) dan `startWork` ditolak bila teknisi masih mengerjakan order lain |
| 6 | **Perbaikan UX & aksesibilitas** | Kontras WCAG AA di semua halaman, layout mobile-friendly (tap target 52px, safe-area, bottom nav auto-hide saat keyboard virtual muncul), sticky CTA dinamis per step |
| 7 | **Error validasi form pemesanan yang jelas** | Ringkasan error permanen di atas form (klik untuk lompat ke step yang salah), pesan inline per field, toast daftar error, build sukses, 139 tes lulus (728 assertions) |

## ⚠️ Sebagian / Belum Lengkap

| # | Fitur | Status |
|---|-------|--------|
| 1 | **Perbaiki harga & data masjid/musholla** | Range PK + tarif form publik sudah diterapkan, tetapi detail harga mana yang perlu dikoreksi dan koreksi data masjid/musholla spesifik **belum diberikan** |
| 2 | **Dashboard keseluruhan (data, aksi, keuangan)** | Dashboard admin sudah ada dan tampilannya diperbaiki, tetapi **komisi teknisi, pendapatan mingguan/bulanan/tahunan, daftar customer, dan rekapitulasi keuangan belum ada** |
| 3 | **Case teknisi terlambat / terkendala jadwal** | Baru ada guard bentrok jadwal dan guard `startWork`; **form kendala teknisi di jalan, reassign ke teknisi lain yang kosong, dan reschedule dengan teknisi yang sama belum ada** |
| 4 | **Halaman untuk warga** | Baru ada opsi `contact_role = warga` pada form pemesanan; **halaman khusus warga belum ada** |

## ❌ Belum Diimplementasikan

| # | Fitur | Keterangan |
|---|-------|------------|
| 1 | **Form/step teknisi: besaran ampere, suhu, dll.** | Belum ada field pengukuran pada form teknisi |
| 2 | **SOP / pekerjaan / hal yang akan dikerjakan** | Belum ada step/form SOP (direncanakan di samping foto AC sebelum/sesudah atau dalam form yang sama) |
| 3 | **Notifikasi jam mulai kerja untuk teknisi** | Belum ada sistem notifikasi terjadwal (saat ini hanya link WhatsApp manual) |
| 4 | **Multiple choice / multi-select + maks. 5 foto sebelum–sesudah** | Belum diimplementasikan sebagai fitur baru untuk memudahkan input data |
| 5 | **Opsi service tambahan: ringan / sedang / berat per kategori di setting + wajib dilaporkan** | Belum ada pengaturan kategori di setting maupun kewajiban laporan |
| 6 | **State `hold` untuk permasalahan berat saat servis** | Belum ada state hold, jalur komunikasi admin ↔ pelanggan, maupun eskalasi ke supervisor teknisi |
| 7 | **Role supervisor teknisi** | Belum ada model role/supervisor |
| 8 | **Rencana duplikasi untuk warga / anggota FORKIS** | Belum dibuat — menunggu definisi maksud duplikasi (mendaftarkan warga sebagai kontak baru, menyalin data, atau membuat akun terpisah) |

---

## Ringkasan Prioritas Berikutnya (menunggu keputusan)

1. Detail koreksi harga & data masjid/musholla yang salah
2. Spesifikasi dashboard keuangan (komisi teknisi, rekap periode)
3. Spesifikasi form kendala teknisi + alur reassign/reschedule
4. Spesifikasi field ampere/suhu/SOP dan kategori foto bukti kerja
5. Channel notifikasi (WhatsApp / email / push) dan jadwal pengiriman
6. Model role supervisor dan state `hold`
7. Definisi duplikasi warga/FORKIS
