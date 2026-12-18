<a id="readme-top"></a>

<!-- PROJECT SHIELDS -->
[![Deploy][deploy-shield]][deploy-url]
[![Last Commit][last-commit-shield]][commits-url]
[![Issues][issues-shield]][issues-url]
[![Website][website-shield]][website-url]

<!-- PROJECT LOGO -->
<br />
<div align="center">
  <h1 align="center">Midnight Echoes</h1>

  <p align="center">
    Website pemesanan tiket konser dengan akun Supabase Auth dan sisa tiket yang berubah secara realtime.
    <br />
    <a href="#tentang-project"><strong>Baca dokumentasi »</strong></a>
    <br />
    <br />
    <a href="https://keaneticket.fsd.my.id">Lihat Website</a>
    &middot;
    <a href="https://keaneticket.fsd.my.id/live">Monitor Realtime</a>
    &middot;
    <a href="https://github.com/Kenn-jpg/Ticket-Concert/issues/new?labels=bug">Laporkan Bug</a>
  </p>
</div>

<!-- TABLE OF CONTENTS -->
<details>
  <summary>Daftar Isi</summary>
  <ol>
    <li>
      <a href="#tentang-project">Tentang Project</a>
      <ul>
        <li><a href="#fitur">Fitur</a></li>
        <li><a href="#dibuat-dengan">Dibuat Dengan</a></li>
        <li><a href="#arsitektur">Arsitektur</a></li>
      </ul>
    </li>
    <li>
      <a href="#memulai">Memulai</a>
      <ul>
        <li><a href="#prasyarat">Prasyarat</a></li>
        <li><a href="#instalasi">Instalasi</a></li>
        <li><a href="#menyiapkan-supabase">Menyiapkan Supabase</a></li>
        <li><a href="#environment-variable">Environment Variable</a></li>
      </ul>
    </li>
    <li><a href="#penggunaan">Penggunaan</a></li>
    <li><a href="#testing">Testing</a></li>
    <li><a href="#deployment">Deployment</a></li>
    <li><a href="#roadmap">Roadmap</a></li>
    <li><a href="#kontak">Kontak</a></li>
    <li><a href="#acknowledgments">Acknowledgments</a></li>
  </ol>
</details>



<!-- ABOUT THE PROJECT -->
## Tentang Project

[![Halaman utama Midnight Echoes][product-screenshot]](https://keaneticket.fsd.my.id)

**Midnight Echoes** adalah website penjualan tiket untuk konser fiktif *Midnight Echoes* di Jiexpo Kemayoran, Jakarta. Project ini dibuat sebagai tugas individu mata kuliah **Cloud Computing** (Semester 5, Universitas Ciputra), dengan tugas lanjutan *"Continue your individual website, add Supabase Authentication and Realtime Database"*.

Pengunjung membuat akun, membeli tiket Regular, Premium, atau VIP, membayar (simulasi), lalu menerima e-ticket lewat email. Kuota tiket dihitung per hari. Setiap pembelian dicatat di Supabase, dan semua halaman yang sedang terbuka langsung memperbarui sisa tiket tanpa refresh.

### Fitur

* **Akun dengan Supabase Auth**: daftar, masuk, keluar, konfirmasi email, dan kirim ulang email konfirmasi.
* **Fallback saat email gangguan**: kalau Supabase tidak bisa mengirim email (SMTP error atau rate limit), akun langsung diaktifkan lewat Admin API sehingga user tetap bisa masuk.
* **Sisa tiket realtime**: penjualan disimpan di tabel `ticket_sales` dan disiarkan lewat Supabase Realtime ke setiap pengunjung.
* **Monitor realtime** di `/live`: sisa tiket, pembelian terbaru, dan log event Supabase Realtime.
* **Pemesanan tiket**: 3 jenis tiket, maksimal 6 tiket per pesanan, dan tidak bisa melebihi sisa kuota hari itu.
* **Pembayaran (simulasi)**: QRIS, transfer bank, atau e-wallet, dengan link pembayaran bertanda tangan (*signed URL*).
* **E-ticket lewat email** dengan template sendiri. Kalau email gagal terkirim, pembayaran tetap berhasil dan halaman pembayaran menjadi e-ticket.
* **Tiket saya**: daftar semua pesanan milik akun yang sedang masuk.
* **Detail UI**: toast notification yang meluncur dari atas, dialog konfirmasi saat keluar, dan checklist syarat password saat mendaftar.

| Masuk | Monitor realtime |
| :---: | :---: |
| ![Halaman masuk][login-screenshot] | ![Monitor realtime][live-screenshot] |

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>

### Dibuat Dengan

* [![Laravel][Laravel-shield]][Laravel-url]
* [![PHP][PHP-shield]][PHP-url]
* [![Supabase][Supabase-shield]][Supabase-url]
* [![GitHub Actions][Actions-shield]][Actions-url]
* [![CloudPanel][CloudPanel-shield]][CloudPanel-url]

Halaman dibuat dengan Blade dan CSS/JavaScript biasa tanpa framework frontend. Supabase JS (`@supabase/supabase-js@2`) dimuat dari CDN untuk berlangganan ke Realtime. Email dikirim lewat SMTP Purelymail.

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>

### Arsitektur

```mermaid
flowchart LR
    B[Browser] -- halaman, form --> L[Laravel]
    L -- "Auth REST: signup, login, resend" --> SA[Supabase Auth]
    L -- "Admin API: fallback akun" --> SA
    SA -- email konfirmasi --> M[SMTP Purelymail]
    L -- e-ticket --> M
    L -- "INSERT penjualan (secret key)" --> DB[(Supabase Postgres<br/>ticket_sales)]
    DB -- Realtime --> B
    L --- LD[(Database Laravel<br/>users, registrations)]
```

* **Laravel** menyimpan akun (dengan `supabase_id`) dan pesanan di database Laravel, lalu login memakai session Laravel biasa.
* **Supabase Auth** menangani password dan konfirmasi email. Laravel memanggil REST API `/auth/v1` dari server, jadi key Supabase tidak pernah dipakai untuk auth di browser.
* **Supabase Realtime**: hanya server (dengan secret key) yang boleh menulis ke `ticket_sales`. Browser hanya membaca dan berlangganan dengan publishable key. Tabel ini tidak berisi data pribadi.

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>



<!-- GETTING STARTED -->
## Memulai

### Prasyarat

* PHP 8.3 atau lebih baru (production dan CI memakai PHP 8.5)
* Composer
* Node.js 20 dan npm
* Satu project [Supabase](https://supabase.com)

### Instalasi

1. Clone repository
   ```sh
   git clone https://github.com/Kenn-jpg/Ticket-Concert.git
   cd Ticket-Concert
   ```
2. Install dependency, buat `.env`, generate key, jalankan migrasi, dan build asset
   ```sh
   composer run setup
   ```
3. Isi variabel Supabase di `.env` (lihat [Environment Variable](#environment-variable)), lalu jalankan
   ```sh
   php artisan config:clear
   ```
4. Jalankan server development
   ```sh
   composer run dev
   ```
   Website terbuka di `http://localhost:8000`.

### Menyiapkan Supabase

1. Buat tabel penjualan di **SQL Editor**:
   ```sql
   create table public.ticket_sales (
     id bigint generated always as identity primary key,
     ticket_type text not null check (ticket_type in ('regular', 'premium', 'vip')),
     quantity smallint not null check (quantity > 0),
     sold_on date not null default (now() at time zone 'Asia/Jakarta')::date,
     created_at timestamptz not null default now()
   );

   create index ticket_sales_sold_on_idx on public.ticket_sales (sold_on, ticket_type);

   -- Anyone may read sales (no personal data); only the Laravel server (secret key) may write.
   alter table public.ticket_sales enable row level security;
   create policy "Anyone can read ticket sales" on public.ticket_sales for select to anon, authenticated using (true);

   -- Broadcast inserts through Supabase Realtime.
   alter publication supabase_realtime add table public.ticket_sales;
   ```
2. Di **Authentication → Sign In / Providers**, aktifkan Email dan **Confirm email**.
3. Di **Authentication → URL Configuration**, isi **Site URL** dengan URL website, lalu tambahkan `<APP_URL>/login` ke **Redirect URLs**.
4. *(Opsional)* Di **Authentication → Emails → SMTP Settings**, isi SMTP sendiri. Untuk template email konfirmasi, salin isi [`resources/views/mail-template/supabase-confirm-signup.html`](resources/views/mail-template/supabase-confirm-signup.html) ke template **Confirm signup**.

### Environment Variable

| Variabel | Keterangan |
| --- | --- |
| `SUPABASE_URL` | URL project, mis. `https://<ref>.supabase.co` |
| `SUPABASE_KEY` | Publishable key (`sb_publishable_...`). Dipakai browser untuk Realtime dan server untuk Auth. |
| `SUPABASE_SECRET_KEY` | Secret key (`sb_secret_...`). **Hanya di server**, jangan di-commit dan jangan dikirim ke browser. |
| `MAIL_*` | SMTP untuk e-ticket. Untuk lokal, `MAIL_MAILER=log` menulis email ke `storage/logs`. |
| `APP_URL` | URL website, dipakai untuk link pembayaran dan redirect konfirmasi email. |

Tanpa `SUPABASE_URL` dan `SUPABASE_SECRET_KEY`, pemesanan tetap jalan, tetapi sisa tiket tidak dilacak (kuota dianggap penuh).

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>



<!-- USAGE EXAMPLES -->
## Penggunaan

1. Buka `/register`, buat akun, lalu klik link konfirmasi di email.
2. Masuk di `/login`.
3. Di halaman utama, pilih jenis dan jumlah tiket, lalu lanjut ke pembayaran.
4. Pilih metode pembayaran dan bayar. E-ticket dikirim ke email akun.
5. Buka `/tiket-saya` untuk melihat semua pesanan.
6. Untuk melihat realtime, buka `/live` di tab lain lalu beli tiket. Sisa tiket dan log berubah tanpa refresh.

| Route | Keterangan |
| --- | --- |
| `GET /` | Halaman utama dan form pemesanan |
| `GET /live` | Monitor penjualan realtime |
| `GET /register`, `GET /login` | Daftar dan masuk (khusus tamu) |
| `POST /email/confirmation` | Kirim ulang email konfirmasi |
| `GET /tiket-saya` | Daftar pesanan (perlu login) |
| `GET /registrations/{id}/payment` | Halaman pembayaran (signed URL) |

| Tiket | Harga | Kuota per hari |
| --- | ---: | ---: |
| Regular | Rp350.000 | 100 |
| Premium | Rp750.000 | 50 |
| VIP | Rp1.500.000 | 20 |

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>



<!-- TESTING -->
## Testing

Test memakai PHPUnit. Request ke Supabase di-fake dengan `Http::fake()`, jadi test tidak menyentuh project Supabase asli.

```sh
php artisan test --compact
```

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>



<!-- DEPLOYMENT -->
## Deployment

Website di-host di VPS dengan **CloudPanel** dan di-deploy otomatis oleh [GitHub Actions](.github/workflows/deploy.yaml) setiap ada push ke `main` (bisa juga dijalankan manual lewat *Run workflow*):

1. Menjalankan test dengan MySQL dan build asset.
2. Menyusun `vendor/` (tanpa dependency dev), lalu mengirimnya ke server lewat SCP.
3. Lewat SSH: `git pull`, `php artisan package:discover`, `php artisan migrate --force`, dan `php artisan config:cache`.

Secret yang dibutuhkan di repository: `SSH_HOST`, `SSH_USERNAME`, dan `SSH_PASSWORD`. File `.env` production diatur langsung di server.

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>



<!-- ROADMAP -->
## Roadmap

- [x] Form pemesanan dan pembayaran tiket
- [x] E-ticket lewat email
- [x] Deploy otomatis dengan GitHub Actions
- [x] Sisa tiket realtime dengan Supabase Realtime
- [x] Akun dengan Supabase Auth dan konfirmasi email
- [x] Fallback saat layanan email gangguan
- [ ] Payment gateway sungguhan
- [ ] QR code di e-ticket untuk check-in

Lihat [issue yang terbuka](https://github.com/Kenn-jpg/Ticket-Concert/issues) untuk usulan fitur dan bug yang diketahui.

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>



<!-- CONTACT -->
## Kontak

Keane Juan - [@Kenn-jpg](https://github.com/Kenn-jpg)

Website: [https://keaneticket.fsd.my.id](https://keaneticket.fsd.my.id)

Repository: [https://github.com/Kenn-jpg/Ticket-Concert](https://github.com/Kenn-jpg/Ticket-Concert)

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>



<!-- ACKNOWLEDGMENTS -->
## Acknowledgments

* [Best-README-Template](https://github.com/othneildrew/Best-README-Template)
* [Laravel Documentation](https://laravel.com/docs)
* [Supabase Auth](https://supabase.com/docs/guides/auth) dan [Supabase Realtime](https://supabase.com/docs/guides/realtime)
* [Purelymail](https://purelymail.com)
* [Shields.io](https://shields.io)
* Mata kuliah Cloud Computing, Universitas Ciputra

<p align="right">(<a href="#readme-top">kembali ke atas</a>)</p>



<!-- MARKDOWN LINKS & IMAGES -->
[deploy-shield]: https://img.shields.io/github/actions/workflow/status/Kenn-jpg/Ticket-Concert/deploy.yaml?branch=main&style=for-the-badge&label=deploy
[deploy-url]: https://github.com/Kenn-jpg/Ticket-Concert/actions/workflows/deploy.yaml
[last-commit-shield]: https://img.shields.io/github/last-commit/Kenn-jpg/Ticket-Concert?style=for-the-badge
[commits-url]: https://github.com/Kenn-jpg/Ticket-Concert/commits/main
[issues-shield]: https://img.shields.io/github/issues/Kenn-jpg/Ticket-Concert?style=for-the-badge
[issues-url]: https://github.com/Kenn-jpg/Ticket-Concert/issues
[website-shield]: https://img.shields.io/website?url=https%3A%2F%2Fkeaneticket.fsd.my.id&style=for-the-badge&label=website
[website-url]: https://keaneticket.fsd.my.id
[product-screenshot]: .github/images/home.png
[login-screenshot]: .github/images/login.png
[live-screenshot]: .github/images/live.png
[Laravel-shield]: https://img.shields.io/badge/Laravel_13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white
[Laravel-url]: https://laravel.com
[PHP-shield]: https://img.shields.io/badge/PHP_8.5-777BB4?style=for-the-badge&logo=php&logoColor=white
[PHP-url]: https://www.php.net
[Supabase-shield]: https://img.shields.io/badge/Supabase-3FCF8E?style=for-the-badge&logo=supabase&logoColor=white
[Supabase-url]: https://supabase.com
[Actions-shield]: https://img.shields.io/badge/GitHub_Actions-2088FF?style=for-the-badge&logo=githubactions&logoColor=white
[Actions-url]: https://github.com/features/actions
[CloudPanel-shield]: https://img.shields.io/badge/CloudPanel-1F2937?style=for-the-badge
[CloudPanel-url]: https://www.cloudpanel.io
