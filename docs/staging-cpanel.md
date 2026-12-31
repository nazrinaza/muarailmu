# Memasang laman ujian di cPanel

Laman ujian akan berada di `https://staging.muarailmu.com`. Ia berkunci dengan kata laluan, tidak muncul di Google, dan hanya menggunakan SecurePay sandbox. Laman utama `muarailmu.com` tidak disentuh.

Terminal tidak diperlukan. Dalam arahan di bawah, tukar `NAMA` kepada nama pengguna cPanel anda. Nama menu mungkin sedikit berbeza mengikut hosting.

## Sebelum mula

- Gunakan kata laluan cPanel yang kuat dan unik, dan hidupkan 2FA cPanel jika ada.
- Muat naik zip yang disediakan sahaja, bukan folder projek.

## 1. Cipta subdomain

1. cPanel, **Domains**, **Create A New Domain**.
2. Domain: `staging.muarailmu.com`. Buang tanda "Share document root".
3. Document root: kekalkan nilai lalai, `public_html/staging.muarailmu.com`.

Hosting ini hanya membenarkan document root di bawah `public_html`. **Jangan letak kod aplikasi di situ**: `.env` boleh dicapai melalui `muarailmu.com`. Kod berada di luar `public_html`, dan skrip pada langkah 6 memautkan folder `public` sahaja.

## 2. Cipta pangkalan data

**MySQL Databases** (atau **Manage My Databases**):

1. Cipta pangkalan data, contohnya `NAMA_staging`.
2. Cipta pengguna, dan jana kata laluan yang kuat.
3. Tambah pengguna itu kepada pangkalan data dengan **All Privileges**.

## 3. Cipta akaun emel

**Email Accounts**: cipta `noreply@muarailmu.com`. Buka **Connect Devices** dan salin nama server keluar (SMTP) serta portnya.

Dalam **Email Deliverability**, pastikan SPF dan DKIM bertanda sah. Tanpanya, emel mudah masuk spam.

## 4. Muat naik pakej

1. **File Manager**, folder `/home/NAMA` (satu aras di atas `public_html`).
2. Muat naik `muarailmu-staging-….zip` daripada folder `dist`, kemudian **Extract** di situ. Hasilnya ialah `/home/NAMA/muarailmu-staging`.
3. Pastikan `muarailmu-staging/bin/cpanel.sh` ada. Zip bertarikh `20261230-1221` belum mengandunginya: cipta folder `bin` dan muat naik `website/bin/cpanel.sh` ke dalamnya.
4. Padam zip itu dari server.

## 5. Isi `.env`

1. Dalam File Manager, **Settings**, tanda **Show Hidden Files**.
2. Salin `.env.staging.example` kepada `.env` dalam folder yang sama. **Jangan muat naik `.env` dari komputer anda**: ia mematikan kunci staging.
3. Buka **Edit** dan isi bahagian bertanda ISI:

| Tetapan | Nilai |
|---|---|
| `STAGING_USER`, `STAGING_PASSWORD` | Pilihan anda, minimum 10 aksara |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Daripada langkah 2 |
| `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Daripada langkah 3. Username biasanya alamat emel penuh |
| `SECUREPAY_UID`, `SECUREPAY_TOKEN`, `SECUREPAY_CHECKSUM_TOKEN` | Salin tiga baris yang sama daripada `website/.env` di komputer anda |

Letak kata laluan dalam tanda petik tunggal: `DB_PASSWORD='contoh#123'`. Biarkan `APP_KEY` kosong.

## 6. Pasang melalui cron

**Cron Jobs**, **Add New Cron Job**, pilih **Once Per Minute**, dan isi arahan ini dengan emel serta nama anda:

```text
/bin/bash /home/NAMA/muarailmu-staging/bin/cpanel.sh nama@contoh.com "Nama Anda"
```

Gantikan `nama@contoh.com` dengan emel anda, tanpa tanda `=`.

Selepas dua minit, buka `muarailmu-staging/storage/logs/pasang.txt` dalam File Manager:

- **SIAP**: salin kata laluan sementara, padam fail itu, dan **buang cron ini**.
- **BELUM SIAP**: betulkan perkara bertanda GAGAL. Skrip mencuba lagi sendiri setiap minit.

Skrip menyemak server, memasang pangkalan data, memasukkan data contoh, memautkan folder `public` kepada subdomain, dan mencipta akaun Pemilik. Folder asal subdomain disimpan sebagai `staging-folder-asal-…`.

## 7. Pilih PHP

**MultiPHP Manager**: tanda `staging.muarailmu.com` sahaja, pilih **PHP 8.4 (ea-php84)**, **Apply**. Bukan `alt-php84`: sambungan MySQL-nya tidak dihidupkan, jadi laman memberi ralat 500. Buat ini selepas langkah 6, kerana pilihan itu disimpan dalam folder yang baru dipautkan.

## 8. Hidupkan cron laman

Tambah satu lagi cron, **Once Per Minute**, dan biarkan ia kekal:

```text
/usr/local/bin/ea-php84 /home/NAMA/muarailmu-staging/artisan schedule:run >> /dev/null 2>&1
```

Tanpa cron ini, emel tidak dihantar dan pesanan yang tidak dibayar tidak luput.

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
| Kata laluan staging ditolak walaupun betul | Selepas mengubah `.env`, jalankan cron kemas kini di bawah |
| Emel tidak sampai | Cron berjalan? Kemudian cari ralat dalam log |
| Gambar kitab tidak keluar | Folder `public/storage` ialah pautan. Jalankan cron kemas kini di bawah |
| Ralat 403 di semua halaman | Hosting mungkin menyekat pautan (symlink). Minta hosting halakan document root ke `/home/NAMA/muarailmu-staging/public` |
| Callback tiada dalam log | Minta hosting semak ModSecurity atau firewall untuk `/securepay/callback` |

## Selepas mengubah `.env` atau memuat naik versi baharu

Zip baharu di-extract di tempat yang sama. `.env` dan gambar yang dimuat naik tidak terusik.

Tambah cron **Once Per Minute** ini, tunggu `storage/logs/kemaskini.txt` menunjukkan "Siap.", kemudian buang cron itu:

```text
cd /home/NAMA/muarailmu-staging && /usr/local/bin/ea-php84 artisan optimize:clear > storage/logs/kemaskini.txt 2>&1 && /usr/local/bin/ea-php84 artisan app:install >> storage/logs/kemaskini.txt 2>&1
```

Zip baharu menggantikan `public/.htaccess`. Jika laman gagal selepas itu, pilih semula versi PHP (langkah 7).
