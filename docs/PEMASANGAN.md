# Panduan Pemasangan SPMI-AMI

Panduan ini untuk memasang sistem di server kampus (instalasi baru). Setiap kampus memakai
instalasi dan database sendiri.

## 1. Kebutuhan server
- PHP 8.2+ (ekstensi: mbstring, xml, zip, gd, pdo_mysql, fileinfo, intl), Composer
- MySQL 8 / MariaDB 10.6+
- Nginx atau Apache, HTTPS aktif
- Supervisor (pekerja antrean) dan cron

## 2. Pasang kode
```bash
git clone <repo> /var/www/spmi && cd /var/www/spmi
composer install --no-dev --optimize-autoloader
cp .env.production.example .env        # isi nilai <...>, lalu:
php artisan key:generate
php artisan storage:link
```
Pastikan `APP_ENV=production` dan `APP_DEBUG=false`.

### Konfigurasi Nginx
Tanpa `try_files`, hanya halaman `/` yang terbuka dan semua alamat lain (`/profil`, `/visi-misi`,
`/login`) menampilkan "404 Not Found nginx".
```nginx
server {
    listen 80;
    server_name ppmb.polipangkep.id;
    root /var/www/spmi/public;          # harus folder public
    index index.php;
    client_max_body_size 20M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # sesuaikan versi PHP
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known) { deny all; }
}
```
Uji dan muat ulang: `sudo nginx -t && sudo systemctl reload nginx`. Setelah mengubah `.env` atau rute,
jalankan `php artisan optimize:clear`.

## 3. Database dan data awal
```bash
php artisan migrate --force
php artisan spmi:install --email=admin@kampus.ac.id --name="Administrator" \
    --institusi="Nama Kampus" --unit="Lembaga Penjaminan Mutu" --alamat="Alamat kampus"
```
- `spmi:install` mengisi data sistem (peran, izin, menu, standar mutu, panduan) dan **satu** akun
  administrator. Tidak ada akun atau data contoh. Bila `--password` tidak diberikan, sandi ditanyakan
  (atau dibuat acak dan ditampilkan sekali pada mode non-interaktif). Sandi minimal 10 karakter.
- Perintah menolak berjalan bila administrator sudah ada, sehingga aman terhadap salah jalan.
- **Jangan** menjalankan `db:seed` penuh atau `DummyDataSeeder` di produksi.

## 4. Jadwal otomatis (cron)
Tambahkan satu baris cron untuk user web server:
```
* * * * * cd /var/www/spmi && php artisan schedule:run >> /dev/null 2>&1
```
Tugas yang berjalan: pengecekan tenggat AMI (07:00) dan **cadangan database harian (01:30)**,
menyimpan 14 cadangan terbaru di `storage/app/backups`.

## 5. Pekerja antrean dan email
Notifikasi dikirim lewat antrean. Pasang konfigurasi `deploy/supervisor-spmi-worker.conf`,
dan pastikan `MAIL_MAILER=smtp` (bukan `log`). Uji:
```bash
php artisan tinker --execute="Mail::raw('uji', fn(\$m) => \$m->to('anda@kampus.ac.id')->subject('Uji SPMI'));"
```

## 6. Instrumen akreditasi (opsional)
Hanya Internal SPMI yang terpasang otomatis. Untuk LAM:
**Instrumen Audit → Kelola Kerangka → Tambah dari Preset LAM**, lalu centang yang dipakai kampus
(LAM PTIP, LAM Teknik, LAMEMBA; per jenjang).
- Butir diimpor otomatis bila berkas LK ada di folder `data/` (daftar nama berkas:
  `config/instrumen_preset.php`). Atau dengan perintah:
  `php artisan instrumen:import LAM-PTIP-D3 data/LK_Asesmen_Kecukupan_Diploma_Tiga_LAM_PTIP.xlsx`
- Instrumen kampus sendiri: **Tambah Kerangka**, lalu **Import Excel** memakai template yang bisa diunduh.
- Berkas LK asli di `data/` juga dipakai fitur **Ekspor LK LAM** (Laporan AMI → tombol "LK LAM"),
  yang mengisi skor dan catatan auditor ke format LK resmi.

## 7. Setelah login pertama
1. Ganti sandi administrator.
2. **Pengaturan**: nama institusi, alamat, dan logo (tampil di kop laporan PDF/Word).
3. Data prodi, auditor, dan pengguna (impor dari SIAKAD bila tersedia).
4. Buat Periode AMI, lalu Jadwal AMI, dan pilih instrumen yang dipakai pada jadwal.

## 8. Pembaruan versi
```bash
git pull && composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
supervisorctl restart spmi-worker:*
```
Cadangkan database sebelum `migrate`. Cadangan manual: menu **Database** di panel admin, atau `php artisan db:backup`.
Pulihkan dengan `mysql <db> < storage/app/backups/<berkas>.sql`, dan **uji pemulihan** sesekali.

## 9. Pemeriksaan sebelum dipakai
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, HTTPS aktif
- [ ] Email uji sampai ke inbox; pekerja antrean berjalan (`supervisorctl status`)
- [ ] Cron aktif; file di `storage/app/backups` bertambah keesokan harinya
- [ ] Tidak ada akun contoh (`admin@lpm.ac.id`, `user@lpm.ac.id`); sandi admin sudah diganti
- [ ] Logo dan nama institusi tampil di laporan PDF/Word
- [ ] `php artisan test` hijau di lingkungan pengembangan sebelum rilis
