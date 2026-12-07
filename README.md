# SPMI-AMI — Sistem Penjaminan Mutu Internal & Audit Mutu Internal

Aplikasi Laravel untuk siklus SPMI/AMI perguruan tinggi: periode dan jadwal audit, penugasan auditor,
evaluasi diri, lembar kerja audit, temuan dan tindak lanjut, RTM, akreditasi, DKPS, serta laporan
(PDF/Word/Excel).

## Fitur utama
- **Instrumen audit fleksibel**: Internal SPMI, instrumen LAM (PTIP, Teknik, LAMEMBA; per jenjang),
  atau instrumen kampus sendiri, berskala angka atau kualitatif. Import butir dari Excel.
- **Laporan AMI otomatis** (PDF dan Word) dengan kop dan logo institusi, nilai akreditasi terbobot.
- **Ekspor ke format LK LAM asli** terisi skor dan catatan auditor.
- Notifikasi email (tenggat, tindak lanjut), jejak audit, cadangan database terjadwal.

## Pasang & jalankan
Lihat [docs/PEMASANGAN.md](docs/PEMASANGAN.md) (instalasi produksi) dan jalankan pengujian dengan:

```bash
composer install
php artisan test
```
Pengujian memakai SQLite dalam memori dan tidak menyentuh database pengembangan.

## Perintah artisan penting
| Perintah | Fungsi |
|---|---|
| `spmi:install` | Siapkan instalasi baru + satu akun administrator (tanpa data contoh) |
| `instrumen:import <KODE> <berkas.xlsx>` | Impor butir dari LK LAM / template ke sebuah kerangka |
| `db:backup` | Cadangan database + pangkas cadangan lama (dijadwalkan harian) |
| `ami:check-deadlines` | Cek tenggat AMI dan kirim notifikasi (dijadwalkan harian) |
| `spmi:reset-data` | Kosongkan data transaksi/dummy (hati-hati) |
