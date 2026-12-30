# Memasang laman ujian di cPanel

Laman ujian akan berada di `https://staging.muarailmu.com`. Ia berkunci dengan kata laluan, tidak muncul di Google, dan hanya menggunakan SecurePay sandbox. Laman utama `muarailmu.com` tidak disentuh.

Dalam arahan di bawah, tukar `NAMA` kepada nama pengguna cPanel anda. Nama menu mungkin sedikit berbeza mengikut hosting.

## Sebelum mula

- Gunakan kata laluan cPanel yang kuat dan unik, dan hidupkan 2FA cPanel jika ada.
- Muat naik zip yang disediakan sahaja, bukan folder projek.

## 1. Cipta subdomain

1. cPanel, **Domains**, **Create A New Domain**.
2. Domain: `staging.muarailmu.com`. Buang tanda "Share document root".
3. Document root: `muarailmu-staging/public`

Folder `public` itu penting. Jika document root ialah `muarailmu-staging` sahaja, fail `.env` boleh dibaca orang.

## 2. Pilih PHP

**MultiPHP Manager** (atau **Select PHP Version**): pilih **PHP 8.3 atau 8.4** untuk `staging.muarailmu.com`. Hidupkan sambungan `intl`, `pdo_mysql`, `mbstring`, `fileinfo` dan `zip` jika ada senarai untuk ditanda.

## 3. Cipta pangkalan data

**MySQL Databases** (atau **Manage My Databases**):

1. Cipta pangkalan data, contohnya `NAMA_staging`.
2. Cipta pengguna, dan jana kata laluan yang kuat.
3. Tambah pengguna itu kepada pangkalan data dengan **All Privileges**.

## 4. Cipta akaun emel

**Email Accounts**: cipta `noreply@muarailmu.com`. Buka **Connect Devices** dan salin nama server keluar (SMTP) serta portnya.

Dalam **Email Deliverability**, pastikan SPF dan DKIM bertanda sah. Tanpanya, emel mudah masuk spam.

## 5. Muat naik pakej

1. **File Manager**, folder `/home/NAMA` (satu aras di atas `public_html`).
2. Muat naik `muarailmu-staging-….zip` daripada folder `dist`, kemudian **Extract** di situ. Hasilnya ialah `/home/NAMA/muarailmu-staging`.
3. Padam zip itu dari server.

Jika langkah 1 sudah mencipta `muarailmu-staging/public` yang kosong, biarkan sahaja. Extract akan mengisinya.

## 6. Isi `.env`

1. Dalam File Manager, **Settings**, tanda **Show Hidden Files**.
2. Salin `.env.staging.example` kepada `.env` dalam folder yang sama.
3. Buka **Edit** dan isi bahagian bertanda ISI:

| Tetapan | Nilai |
|---|---|
| `STAGING_USER`, `STAGING_PASSWORD` | Pilihan anda, minimum 10 aksara |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Daripada langkah 3 |
| `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Daripada langkah 4. Username biasanya alamat emel penuh |
| `SECUREPAY_UID`, `SECUREPAY_TOKEN`, `SECUREPAY_CHECKSUM_TOKEN` | Salin tiga baris yang sama daripada `website/.env` di komputer anda |

Letak kata laluan dalam tanda petik tunggal: `DB_PASSWORD='contoh#123'`. Biarkan `APP_KEY` kosong.

## 7. Pasang

Buka **Terminal** dalam cPanel:

```bash
cd ~/muarailmu-staging && php -v
```

Jika versinya bukan 8.3 atau 8.4, guna laluan penuh menggantikan `php` dalam semua arahan. Pada cPanel biasa ia ialah `/opt/cpanel/ea-php84/root/usr/bin/php`. Jika tiada, tanya hosting.

```bash
php artisan app:install
```

Arahan ini menyemak server dahulu. Jika ada baris **GAGAL**, tiada apa-apa diubah: ikut arahan pada baris itu, kemudian jalankan semula. Apabila keluar "Siap.", masukkan data contoh:

```bash
php artisan db:seed --class=DemoSeeder --force
```

Cipta akaun anda. Ia akan meminta kata laluan, dan taipannya tidak kelihatan:

```bash
php artisan staff:owner EMEL_ANDA "Nama Anda"
```

**Tiada Terminal?** Jalankan setiap arahan sebagai cron sekali sahaja (langkah 8), dan buang selepas ia berjalan. Untuk akaun, tambah `--jana` di hujung: kata laluan sementara dihantar melalui emel cron. Tukar kata laluan itu sebaik sahaja log masuk.

## 8. Hidupkan cron

**Cron Jobs**, **Once Per Minute**, dengan laluan PHP yang sama seperti langkah 7:

```text
/opt/cpanel/ea-php84/root/usr/bin/php /home/NAMA/muarailmu-staging/artisan schedule:run >> /dev/null 2>&1
```

Tanpa cron, emel tidak dihantar dan pesanan yang tidak dibayar tidak luput.

## 9. Pastikan ia selamat

| Buka | Sepatutnya |
|---|---|
| `https://staging.muarailmu.com` | Meminta kata laluan, kemudian laman dengan jalur "Laman ujian" |
| `https://staging.muarailmu.com/.env` | **Bukan** isi fail. Jika isinya kelihatan, padam `.env` segera, betulkan document root, kemudian tukar semua kata laluan di dalamnya |
| `https://staging.muarailmu.com/admin` | Log masuk, kemudian minta anda menetapkan 2FA |

Jika tiada HTTPS, buka **SSL/TLS Status** dan jalankan **AutoSSL**.

## 10. Senarai ujian

- [ ] **Callback SecurePay.** Beli satu kitab dan bayar dengan bank simulator **SBI Bank A**. Selepas berjaya, cari baris `SecurePay: callback diterima` dengan nombor pesanan itu dalam `storage/logs/laravel-TARIKH.log`. Status `dibayar` sahaja tidak membuktikan callback sampai, kerana laman juga bertanya kepada SecurePay apabila pembeli kembali.
- [ ] **Bayaran gagal.** Batalkan di bank. Pesanan kekal menunggu dan boleh dibayar semula.
- [ ] **Yuran program.** Daftar dan bayar "Contoh: Kelas pengajian berbayar".
- [ ] **Emel.** Daftar program percuma dengan alamat Gmail, dan sekali lagi dengan Yahoo. Emel sampai dalam 2 minit dan tidak masuk spam.
- [ ] **Senarai menunggu.** Daftar 3 orang untuk "Contoh: Kuliah percuma dengan had tempat" (had 2), kemudian batalkan seorang. Orang ketiga menerima emel.
- [ ] **Editor.** Cipta akaun Editor, tulis artikel, hantar untuk semakan, dan luluskan dengan akaun Pemilik.
- [ ] **Telefon.** Ulang satu pembelian menggunakan telefon.

## Jika ada masalah

| Gejala | Semak |
|---|---|
| Halaman kosong atau ralat 500 | Baris terakhir dalam `storage/logs`. Jika kosong, semak versi PHP domain |
| Kata laluan staging ditolak walaupun betul | Selepas mengubah `.env`, jalankan `php artisan optimize:clear` dan `php artisan app:install` |
| Emel tidak sampai | Cron berjalan? Kemudian cari ralat dalam log |
| Gambar kitab tidak keluar | Folder `public/storage` ialah pautan. Jalankan semula `app:install` |
| Callback tiada dalam log | Minta hosting semak ModSecurity atau firewall untuk `/securepay/callback` |

## Mengemas kini kemudian

Muat naik dan extract zip baharu di tempat yang sama. `.env` dan gambar yang dimuat naik tidak terusik. Kemudian:

```bash
cd ~/muarailmu-staging && php artisan optimize:clear && php artisan app:install
```
