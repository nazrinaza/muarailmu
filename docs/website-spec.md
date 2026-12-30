# Spesifikasi Website Muara Ilmu

Versi 1.0, 30 Disember 2026. Domain: muarailmu.com. Reka bentuk: lihat [brand-guide.html](brand-guide.html) dan [tokens.css](tokens.css). Teknikal: [frontend.md](frontend.md) dan [backend.md](backend.md).

## 1. Ringkasan

Satu laman untuk tiga kerja: jual kitab, urus program dakwah, dan terbitkan artikel. Semuanya diurus dari satu panel admin yang juga menyimpan rekod pelanggan dan peserta (CRM).

**Cadangan teknologi:** Laravel, Filament (panel admin), Blade, MySQL, di hosting cPanel sedia ada.

| Pilihan | Kelebihan | Kelemahan |
|---|---|---|
| **Laravel + Filament (dicadangkan)** | Kitab, program, artikel dan CRM dalam satu pangkalan data. Kawalan penuh pada harga wilayah dan bayaran | Perlu pembangun untuk ubah fungsi |
| WordPress + WooCommerce | Cepat siap, mudah tukar pembangun | Program dan CRM perlukan beberapa plugin. Plugin SecurePay di WordPress.org kali terakhir dikemas kini September 2023 dan diuji hanya sampai WordPress 6.3 |

Next.js atau Node tidak dicadangkan. Hosting cPanel kongsi paling sesuai untuk PHP.

## 2. Pembetulan pada mockup

`reference/reference.jpeg` digunakan sebagai arah susun atur, bukan sebagai data. Jangan salin perkara berikut:

| Dalam mockup | Masalah | Tindakan |
|---|---|---|
| `www.muarailmu.my` | Domain sebenar muarailmu.com | Guna domain sebenar |
| "Tarbiah Jiwa", "Menyelami Makna Redha", "Adab Bersama Allah" | Tiada dalam senarai karya Ustaz Johari | Ganti dengan katalog di bahagian 4 |
| Bintang dan bilangan ulasan (128), (86) | Tiada ulasan sebenar | Buang. Ulasan rekaan mengelirukan pembeli |
| "Pembayaran (SF/PX)" | Salah eja | "Pembayaran (FPX)" |
| Kuliah "Sabtu, 10 Jan 2027" | 10 Januari 2027 ialah hari Ahad. Grid kalendar juga tersasar | Jana kalendar daripada data |
| Navy sekitar `#142635` | Lebih gelap daripada logo, jadi JPEG logo nampak berkotak | Header guna `#1F374F`, atau dapatkan logo lutsinar |

## 3. Peta laman

| Halaman | URL | Kandungan |
|---|---|---|
| Utama | `/` | Hero, kitab pilihan, program akan datang, artikel terkini, WhatsApp dan buletin |
| Kedai Kitab | `/kitab` | Senarai, carian, tapis kategori |
| Butiran kitab | `/kitab/{slug}` | Gambar, sinopsis, ISBN, harga ikut wilayah, stok, tambah ke troli |
| Troli, checkout | `/troli`, `/checkout` | Tanpa perlu buka akaun |
| Status pesanan | `/pesanan/{no}` | Pautan bertandatangan, bukan nombor yang boleh diteka |
| Aktiviti | `/aktiviti` | Senarai dan kalendar |
| Butiran program | `/aktiviti/{slug}` | Tarikh, tempat, had peserta, borang daftar |
| Ilmu & Artikel | `/artikel`, `/artikel/{slug}` | Kategori, tag, bacaan berkaitan, kongsi |
| Tentang | `/tentang` | Muara Ilmu, profil Ustaz, tauliah, karya |
| Hubungi | `/hubungi` | Borang, WhatsApp, jemputan ceramah |
| Dasar | `/terma`, `/privasi`, `/pemulangan`, `/penghantaran` | Pautan di footer dan checkout |
| Admin | `/admin` | Log masuk staf |

Pada telefon: menu burger, troli sentiasa nampak, dan butang beli melekat di bawah halaman kitab.

## 4. Fungsi

### 4.1 Kedai kitab

- **Harga ikut wilayah.** Kulit kitab Tasawwuf mencetak dua harga, jadi setiap kitab perlu harga Semenanjung dan harga Sabah/Sarawak. Papar kedua-duanya; harga akhir ditentukan oleh negeri penghantaran.
- Kos pos mengikut berat dan wilayah, dan ambil sendiri. Tiada penghantaran percuma.
- Stok, amaran stok rendah, pra-tempah, pakej beberapa kitab, kod diskaun.
- Emel pengesahan, nombor penjejakan, resit atas nama Muara Ilmu Enterprise.

**Katalog permulaan**

| Kitab | ISBN | Harga | Sumber |
|---|---|---|---|
| Sujud Sebuah Cinta | 978-629-94151-8-3 | RM35.00 | Kulit kitab |
| Tasawwuf: Perlaksanaan al-Quran dan al-Sunnah, bersama Menyusuri Maqam Rohani (Edisi Kemaskini) | 978-629-94151-6-9 | RM25.00, Sabah/Sarawak RM27.00 | Kulit kitab |
| Pencerahan Mata Hati dalam Mengenal Para Wali Kekasih Allah | Perlu disahkan | Perlu disahkan | Kulit kitab |
| Kejernihan Hati Dengan Mengubati Segala Kecacatan | Perlu disahkan | Mockup tulis RM55.00, perlu disahkan | Profil |
| Sinar Hidupmu | Perlu disahkan | Perlu disahkan | Profil |
| 40 Hadis Pendek Akhlak Mulia | Perlu disahkan | Perlu disahkan | Profil |
| Solat Musafir | Perlu disahkan | Perlu disahkan | Profil |
| Syarah Hikam Ibnu Athoillah As-Sakandari | Perlu disahkan | Perlu disahkan | Profil |

### 4.2 Program dakwah

- Jenis: kuliah umum, kelas pengajian, program komuniti. Bersemuka atau dalam talian.
- Program sekali atau berulang (contohnya setiap Rabu).
- Pendaftaran percuma atau berbayar melalui SecurePay, had peserta, senarai menunggu.
- Emel pengesahan dan peringatan. Admin eksport senarai dan tanda kehadiran.
- Pautan dalam talian dihantar kepada peserta berdaftar sahaja.

### 4.3 Artikel

- Status draf, semakan, terbit dan berjadual.
- Editor menyokong teks Arab kanan-ke-kiri, petikan dan nota kaki rujukan.
- Medan sumber untuk ayat al-Quran dan hadis. Penyemak meluluskan sebelum terbit.
- Kaitan kitab atau program di hujung artikel, SEO asas dan RSS.

### 4.4 Admin dan CRM

| Peranan | Akses |
|---|---|
| Pemilik | Semua, termasuk pengguna, tetapan dan kunci bayaran |
| Pengurus kedai | Kitab, stok, pesanan, penghantaran, pelanggan |
| Editor | Artikel dan media |
| Penyelaras program | Program, pendaftaran, kehadiran |

**Papan pemuka:** jualan hari ini dan bulan ini, pesanan perlu dihantar, stok rendah, program terdekat.

**CRM:** satu profil bagi setiap orang, digabungkan melalui emel atau telefon. Profil menunjukkan pesanan, program yang disertai, mesej, tag (contohnya "pelajar tasawuf", "wakil masjid"), nota staf, dan persetujuan pemasaran. Jemputan ceramah bergerak melalui status: baru, dihubungi, disahkan, selesai.

**Log masuk:** pengesahan dua langkah untuk semua staf, had cubaan, dan log audit untuk perubahan harga, stok, status bayaran dan peranan.

## 5. Bayaran SecurePay

### 5.1 Aliran

1. Pelanggan isi maklumat. Server kira jumlah semula daripada pangkalan data; jangan percaya harga dari pelayar.
2. Simpan pesanan sebagai `menunggu_bayaran`.
3. Hantar pelanggan ke SecurePay dengan `checksum`.
4. SecurePay hantar **callback** dari server ke server. Callback yang sah mengemas kini status bayaran.
5. Pelanggan kembali melalui **redirect**. Halaman ini hanya memaparkan status semasa.
6. Jika callback tidak sampai, cron semak status pesanan tertangguh melalui API.

### 5.2 Butiran API v1

| Perkara | Nilai |
|---|---|
| Sandbox | `https://sandbox.securepay.my/api/v1/payments` |
| Produksi | `https://securepay.my/api/v1/payments` |
| Semak status | `GET /api/v1/payments/status/{order_number}` dengan Basic Auth `uid:token` |
| Kelayakan | API UID, Auth Token, Checksum Token |
| Format jumlah | `100.20` |

Checksum permintaan ialah HMAC-SHA256 dengan Checksum Token, ke atas nilai berikut mengikut susunan, dipisahkan `|`. Medan kosong kekal sebagai nilai kosong.

```text
buyer_email|buyer_name|buyer_phone|callback_url|order_number|product_description|redirect_url|transaction_amount|uid
```

Checksum callback: keluarkan `checksum`, susun semua kunci lain mengikut abjad, cantum nilai dengan `|`, kemudian HMAC-SHA256. Jangan tetapkan senarai medan, kerana SecurePay menyatakan ia boleh bertambah.

### 5.3 Peraturan wajib

- Sahkan checksum dengan `hash_equals`, bukan `==` seperti contoh dalam dokumentasi.
- Padankan `order_number`, jumlah dan mata wang dengan rekod sendiri sebelum tandakan dibayar. Yuran mungkin ditanggung pelanggan, jadi uji medan jumlah mana yang perlu dibandingkan.
- Callback boleh sampai lebih daripada sekali. Proses dalam transaksi pangkalan data dengan kunci baris, supaya stok tidak ditolak dua kali.
- Bagi B2B1, kod `99` bermaksud menunggu kelulusan, bukan gagal.
- Kecualikan laluan callback dan redirect daripada CSRF. Dalam Laravel, kecualikan juga daripada `TrimStrings` dan `ConvertEmptyStringsToNull`, atau sahkan daripada data mentah, kerana nilai yang berubah merosakkan checksum.
- Redirect ialah POST dari domain lain, jadi kuki sesi `SameSite=Lax` tidak dihantar. Kenal pasti pesanan melalui pautan bertandatangan, bukan sesi.
- Uji nilai boolean dan `params` bersarang di sandbox. Contoh rasmi tidak menjelaskan cara ia dicantum.

### 5.4 Perlu disahkan dengan SecurePay

- **Versi API.** Dokumentasi rasmi menerangkan v1 di atas. Ada [pakej Laravel pihak ketiga](https://github.com/habibtalib/laravel-securepay) yang menggunakan v2 dengan kelayakan berbeza dan jumlah dalam sen. Tanya versi mana untuk akaun baharu.
- Yuran setiap transaksi, dan sama ada ditanggung peniaga atau pelanggan.
- Kaedah yang diaktifkan pada akaun: FPX, kad, DuitNow.
- Proses bayaran balik.

Penyelesaian dana dinyatakan sebagai hari bekerja berikutnya (T+1). Rujukan: [bayaran](https://docs.securepay.my/api/merchant/payment), [callback dan redirect](https://docs.securepay.my/api/url), [status](https://docs.securepay.my/api/transactions/transactions-status), [laman utama](https://www.securepay.my/).

## 6. Pesanan dan stok

| Status | Maksud | Seterusnya |
|---|---|---|
| `menunggu_bayaran` | Pesanan dicipta. Bayaran yang gagal boleh dicuba semula sebelum tempoh tamat | `dibayar`, `perlu_semakan`, `luput` |
| `perlu_semakan` | Bayaran diterima, tetapi jumlah berbeza atau pesanan sudah luput | `dibayar`, `dipulangkan` |
| `dibayar` | Callback sah diterima | `diproses`, `dipulangkan` |
| `diproses` | Sedang dibungkus | `dihantar`, `dipulangkan` |
| `dihantar` | Ada nombor penjejakan | `selesai`, `dipulangkan` |
| `selesai` | Diterima pelanggan | `dipulangkan` |
| `luput` | Tidak dibayar dalam tempoh | Buat pesanan baharu, atau `perlu_semakan` jika bayaran masuk lewat |
| `dipulangkan` | Wang dikembalikan | |

### Polisi stok

- Stok ditahan 30 minit apabila pelanggan menekan butang bayar di checkout. Meletakkan kitab dalam troli tidak menahan stok.
- Stok ditolak apabila bayaran penuh disahkan melalui callback.
- Pesanan yang tidak dibayar dalam 30 minit menjadi `luput` dan stok dilepaskan.
- Bayaran yang masuk lewat, atau jumlahnya berbeza, menjadi `perlu_semakan`. Staf menerimanya jika stok masih ada, atau memulangkan wang.

Tempoh tahan ditetapkan dalam `website/config/shop.php`.

## 7. Data utama

| Jadual | Medan penting |
|---|---|
| `users` | nama, emel, peranan, rahsia 2FA |
| `contacts` | nama, emel, telefon, tag, persetujuan pemasaran dan tarikhnya |
| `books` | judul, judul Arab, slug, ISBN, sinopsis, berat, stok, harga Semenanjung, harga Sabah/Sarawak |
| `orders` | nombor, contact, alamat, wilayah, subtotal, pos, jumlah, status |
| `order_items` | pesanan, kitab, **judul dan harga semasa dibeli**, kuantiti |
| `payments` | boleh milik pesanan atau pendaftaran, rujukan SecurePay (unik), jumlah, status, data callback |
| `events` | tajuk, jenis, mula, tamat, lokasi, had, yuran |
| `event_registrations` | program, contact, status, kehadiran |
| `articles` | tajuk, slug, isi, penulis, penyemak, status, tarikh terbit |
| `enquiries` | jenis, mesej, status, staf bertugas |
| `audit_logs` | siapa, tindakan, rekod, sebelum, selepas |

Simpan wang sebagai integer sen. Tukar kepada format `100.20` hanya ketika menghantar ke SecurePay v1.

## 8. Hosting cPanel

Domain sudah aktif dengan HTTPS dan pelayan LiteSpeed. Pada 30 Disember 2026 ia masih kosong dan memaparkan senarai fail ("Index of /"). Letak halaman "Akan datang" dan matikan directory listing.

**Semak pada pakej hosting sebelum mula:** PHP 8.3 atau 8.4 (Laravel 13 tidak berjalan pada 8.2), MySQL, cron, SSH atau Terminal, had storan, dan had emel sejam.

- Kod Laravel di luar `public_html`. Hanya folder `public` boleh dicapai.
- `.env` di luar webroot, `APP_DEBUG=false`.
- Cron setiap minit untuk scheduler, dan queue melalui `queue:work --stop-when-empty` kerana proses kekal biasanya tidak dibenarkan.
- Bina CSS dan JS di komputer sendiri, kemudian muat naik.
- Backup harian pangkalan data dan fail ke lokasi lain. Uji pulih sekali sebelum lancar.
- Emel melalui SMTP dengan SPF, DKIM dan DMARC.
- Sediakan subdomain staging berkata laluan untuk ujian sandbox.

## 9. Keselamatan dan undang-undang

- Fail kerja dalaman tidak dimuat naik ke hosting atau Git.
- Gunakan kata laluan cPanel yang unik, simpan dalam pengurus kata laluan, dan log masuk melalui HTTPS sahaja.
- Profil awam Ustaz tidak perlu memaparkan nombor KP, tarikh lahir atau alamat rumah.
- Alamat SSM sama dengan alamat kediaman. Pertimbangkan alamat surat-menyurat perniagaan sebelum memaparkannya.
- Papar nama perniagaan, no. SSM, emel, telefon, harga penuh dan terma. Semak keperluan semasa peraturan e-dagang dan PDPA dengan KPDN, JPDP atau penasihat undang-undang.
- Buletin memerlukan pilihan ikut serta yang tidak ditanda awal, dan pautan berhenti langgan.
- Sahkan tauliah dan kebenaran tempat bagi setiap program mengikut negeri.

## 10. Fasa pembangunan

| Fasa | Skop | Siap apabila |
|---|---|---|
| 0. Persediaan | Akaun SecurePay, logo vektor, data kitab, halaman "Akan datang" | Semua soalan di bahagian 11 berjawab |
| 1. Kedai | Halaman utama, kitab, checkout, SecurePay, admin pesanan | Bayaran berjaya, gagal, lewat dan callback berulang lulus di sandbox |
| 2. Ilmu dan program | Artikel, aktiviti, pendaftaran | Editor boleh terbit dan peserta boleh daftar tanpa bantuan |
| 3. CRM | Profil bergabung, tag, buletin, laporan | Staf boleh jejak seorang pelanggan merentas kitab dan program |

Status 30 Disember 2026: Fasa 1 dan 2 siap dibina dan diuji di komputer sendiri. Pakej staging sudah diuji pada pemasangan tempatan; belum dipasang di hosting.

Lancar selepas Fasa 1 supaya jualan boleh bermula lebih awal.

## 11. Soalan untuk pemilik

1. Harga, ISBN, berat dan stok setiap kitab?
2. Kadar pos dan syarikat kurier?
3. Akaun SecurePay sudah ada? Versi API dan yuran?
4. Berapa staf perlu log masuk, dan peranan masing-masing?
5. Program berbayar perlu ada pada pelancaran pertama?
6. Nombor WhatsApp, emel dan alamat untuk paparan awam?
7. Pautan media sosial rasmi?
