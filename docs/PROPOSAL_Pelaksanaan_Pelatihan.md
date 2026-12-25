# Proposal Pelaksanaan Pelatihan Herlink

**Sistem Servis AC Masjid & Musholla — Forum Posyantek Kota Bekasi**
Status: draf untuk ditinjau | Versi: 1.0

---

## 1. Tujuan

1. Peserta memahami perannya masing-masing di aplikasi Herlink.
2. Peserta dapat menyelesaikan satu siklus pesanan dari awal sampai kuitansi.
3. Peserta mengetahui aturan yang mengunci status dan cara menangani kesalahan umum.

## 2. Sasaran peserta

| Kelompok | Jumlah disarankan | Materi |
|---|---|---|
| Pengurus DKM / Marbot | 4–8 orang | Modul 1 (publik, tanpa login) |
| Admin Pengelola | 2–3 orang | Modul 2 (meja operasional) |
| Teknisi Lapangan | 4–8 orang | Modul 3 (lembar kerja mobile) |

Total ideal 10–18 orang. Bila lebih, dibagi dua gelombang.

## 3. Durasi & jadwal (3 jam, satu hari)

| Waktu (WIB) | Kegiatan | Slide rujukan |
|---|---|---|
| 08:30 – 08:45 | Pembukaan, tujuan, pengenalan tiga peran | 1–3 |
| 08:45 – 10:00 | **Modul 1**: DKM/Marbot — pemesanan 5 langkah, cek status, kuitansi | 4–11 |
| 10:00 – 10:15 | Istirahat | — |
| 10:15 – 11:15 | **Modul 2**: Admin — jadwalkan teknisi, verifikasi bukti, kuitansi, master data | 12–22 |
| 11:15 – 12:00 | **Modul 3**: Teknisi — mulai kerja, foto Sebelum/Sesudah, sparepart, selesai, lapor bayar | 23–28 |
| 12:00 – 12:30 | Simulasi satu siklus penuh + tanya jawab | 29–31 |

## 4. Bahan & perlengkapan

- Deck: `docs/Pelatihan_Herlink_Servis_AC.pptx` (31 slide, PDF tersedia untuk cetak).
- Aplikasi berjalan di jaringan lokal/laptop pengajar (`http://127.0.0.1:8000`).
- Akun uji: Admin Pengelola, Budi Santoso (teknisi), Agus Prasetyo (teknisi) — sandi demo diberikan saat pelatihan.
- Data contoh: Masjid Jami Al-Muhajirin, Musholla Baitul Muttaqin, pesanan `SO-20261222-002` dan `SO-20261223-M9KCNO`.
- Ponsel peserta untuk modul teknisi (kamera aktif), proyektor, dan salinan kuitansi PDF.

## 5. Simulasi akhir (satu siklus penuh)

| Peran | Tindakan | Hasil yang diharapkan |
|---|---|---|
| DKM | Isi formulir 5 langkah, kirim | Muncul nomor `SO-…` |
| Admin | Tab Pesanan Baru → Ubah Jadwal → pilih teknisi & sesi | Status `dijadwalkan` |
| Teknisi | Buka lembar kerja → Mulai Bekerja → unggah foto Sebelum & Sesudah → catat sparepart → Selesai | Status `pekerjaan_selesai` |
| Teknisi | Lapor bukti pembayaran | Status `menunggu_verifikasi` |
| Admin | Verifikasi dan konfirmasi lunas | Status `selesai` (Selesai & Lunas) |
| DKM | Cek status, unduh kuitansi | Kuitansi PDF terbuka |

## 6. Penilaian keberhasilan

- Setiap peserta DKM berhasil membuat minimal satu pesanan dengan nomor order sendiri.
- Setiap Admin berhasil menjadwalkan satu pesanan dan membuka kuitansi.
- Setiap Teknisi berhasil menyelesaikan satu pekerjaan dengan bukti foto lengkap.
- Kuis lisan 5 pertanyaan dari tabel kesalahan umum (slide 30).

## 7. Pembagian tugas panitia

| Tugas | Penanggung jawab |
|---|---|
| Pengajar / pemandu materi | 1 orang (menguasai ketiga modul) |
| Operator aplikasi | 1 orang (menyiapkan server, akun, memastikan data demo siap) |
| Pendamping peserta | 2 orang (membantu peserta di meja masing-masing) |
| Dokumentasi | 1 orang (foto, daftar hadir, catatan masukan) |

## 8. Masukan yang dikumpulkan

- Istilah yang masih membingungkan peserta.
- Langkah tersering yang tertukar antara peran.
- Kebutuhan fitur baru → dimasukkan ke Proposal Pengembangan (butir P1/P2).

## 9. Catatan keamanan

Kata sandi akun uji hanya dipakai di lingkungan pelatihan, tidak boleh dibawa ke server produksi.
Mode Demo pada halaman login harus dimatikan setelah pelatihan selesai.

---

*Disusun berdasarkan isi aplikasi dan deck pelatihan pada 23 Desember 2026.*
