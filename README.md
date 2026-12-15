<div align="center">

# PNJ PRIME
### *Products, Research, Innovation & Market Excellence*

Platform *E-Commerce* Komersialisasi Produk Riset & Reservasi Fasilitas Laboratorium Terintegrasi  
**Unit Penunjang Akademik Rekayasa Teknologi dan Produk Unggulan (UPA-RTPU)**  
**Politeknik Negeri Jakarta**

[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Database-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)](https://www.postgresql.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-UI-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Railway](https://img.shields.io/badge/Deployed_on-Railway-0B0D0E?style=for-the-badge&logo=railway&logoColor=white)](https://pnj-prime-production.up.railway.app)

**[🌐 Akses Aplikasi Produksi (Live Demo)](https://pnj-prime-production.up.railway.app)**

</div>

---

## Daftar Isi

1. [Tentang Proyek](#tentang-proyek)
2. [Fitur Utama & Aturan Bisnis BLU](#fitur-utama--aturan-bisnis-blu)
3. [Arsitektur & Ekosistem 5 Portal (RBAC)](#arsitektur--ekosistem-5-portal-rbac)
4. [Tech Stack & Struktur Teknis](#tech-stack--struktur-teknis)
5. [Panduan Instalasi Lokal](#panduan-instalasi-lokal)
6. [Akun Demo (Hasil Seeder)](#akun-demo-hasil-seeder)
7. [Hasil Pengujian & Validasi Kualitas](#hasil-pengujian--validasi-kualitas)
8. [Ringkasan Manajemen Perubahan (Change Log)](#ringkasan-manajemen-perubahan-change-log)
9. [Tim Pengembang](#tim-pengembang)

---

## Tentang Proyek

**PNJ PRIME** dikembangkan sebagai proyek **Project-Based Learning (PBL) Semester 5 — Kelompok 2 (Kelas TI CCIT 5A)**, Jurusan Teknik Informatika dan Komputer, Politeknik Negeri Jakarta, bermitra dengan **UPA-RTPU PNJ**.

Sebelumnya, website eksisting UPA-RTPU hanya berfungsi sebagai katalog informasi pasif, proses kurasi produk riset dari P3M masih manual, verifikasi mitra industri B2B memakan waktu, penjadwalan 6 fasilitas laboratorium rawan bentrok (*double booking*), serta pencatatan administrasi dan perpajakan Badan Layanan Umum (BLU) belum terpusat.

**PNJ PRIME** hadir sebagai platform transaksi digital *end-to-end* yang menyatukan seluruh alur komersialisasi produk riset, reservasi laboratorium, tata kelola pajak BLU, dan kepatuhan privasi data dalam satu ekosistem terpadu.

---

## Fitur Utama & Aturan Bisnis BLU

* **Alur Kurasi Produk Riset 4 Tahap:**  
  `Pengajuan P3M` → `Kurasi Kelayakan Pasar Admin UPA-RTPU` → `Otorisasi SK Tarif & HPP Pimpinan RTPU` → `Tayang di Katalog Publik`.
* **Reservasi Cerdas 6 Fasilitas Laboratorium:**  
  Pengecekan ketersediaan slot kalender secara *real-time* di basis data PostgreSQL untuk mencegah *double booking*, dilengkapi penerbitan tiket masuk **QR Pass** setelah pelunasan.
* **Transaksi B2B Terstruktur & Otomatisasi Pajak BLU:**
  * Registrasi dan validasi dokumen legalitas **KYC Mitra Industri** (NPWP/NIB).
  * Informasi kesiapan pajak (*tax readiness*) langsung pada detail produk dan *checkout*.
  * **Pengajuan Penyesuaian Tarif Ongkir B2B** (*Kargo Rekanan Manual* atau *Ambil Mandiri Rp 0*) yang tersinkronisasi langsung dengan **Pusat Pesan Admin RTPU** dan **Inbox Mitra** (tarif berubah hanya setelah ACC resmi Admin RTPU).
  * Pelacakan status pesanan transparan (**State A – State E**).
  * Skema pembayaran **100% Lunas BLU** (tanpa DP parsial) dengan kalkulasi otomatis **PPN 11%**, **PPh 23 (2%)** untuk layanan/jasa lab, serta **e-Meterai Rp 10.000**.
  * Pencetakan dokumen resmi otomatis: **Invoice Resmi BLU**, **Berita Acara Serah Terima (BAST)**, dan **SK Tarif & HPP (format cetak A4)**.
* **Kepatuhan Privasi Data (UU PDP No. 27 Tahun 2022):**  
  Pengguna B2C maupun B2B dapat mengajukan permintaan penghapusan/anonimisasi data pribadi yang diverifikasi oleh Admin UPA-RTPU melalui `DataPrivacyService`—membersihkan identitas akun dan berkas KYC tanpa merusak jejak audit (*audit trail*) keuangan BLU.

---

## Arsitektur & Ekosistem 5 Portal (RBAC)

Akses seluruh pengguna dipisahkan secara ketat menggunakan *middleware* autentikasi (`auth`) dan penjagaan **Role-Based Access Control (RBAC)** pada setiap *Controller* portal agar setiap peran hanya dapat mengakses modul sesuai kewenangannya:

| Portal / Peran | Jalur Utama (*Route*) | Kapabilitas Utama |
| :--- | :--- | :--- |
| **Publik** | `/`, `/katalog`, `/katalog/{product}` | Eksplorasi katalog produk riset tayang, detail produk, filter 6 fasilitas lab, dan simulasi informasi layanan. |
| **Pembeli B2C** *(Mahasiswa & Dosen)* | `/b2c/dashboard`, `/b2c/katalog`, `/b2c/pesanan`, `/b2c/pembayaran`, `/b2c/privasi-data` | Pembelian produk siap jual, reservasi fasilitas lab skema 100% lunas, tiket masuk **QR Pass**, dan pengajuan privasi data UU PDP. |
| **Mitra Industri B2B** | `/login/mitra`, `/register/mitra`, `/b2b/dashboard`, `/b2b/reservasi-lab`, `/b2b/pesanan`, `/b2b/inbox`, `/b2b/privasi-data` | Registrasi & status verifikasi KYC, *checkout* B2B dengan *tax readiness*, pengajuan penyesuaian tarif ongkir dua arah, reservasi lab, dan pelacakan **State A–E**. |
| **Admin P3M** | `/admin-p3m/dashboard` *(alias `/p3m`)*, `/admin-p3m/pengajuan/baru`, `/admin-p3m/pemantauan`, `/admin-p3m/revisi/{product}`, `/admin-p3m/riwayat` | Pengajuan produk riset inovasi dosen berbasis master data, pemantauan progres kurasi 4 tahap, dan tindak lanjut revisi. |
| **Admin UPA-RTPU** | `/admin-rtpu/dashboard`, `/admin-rtpu/antrean`, `/admin-rtpu/kurasi`, `/admin-rtpu/pusat-pesan`, `/admin-rtpu/privasi-data`, `/admin-rtpu/cetak/invoice/{order}` | Pusat kendali operasional: kurasi produk, validasi KYC mitra, manajemen katalog & master data, persetujuan penyesuaian ongkir, validasi pesanan B2C/B2B, penerbitan **Invoice BLU & BAST**, serta eksekusi anonimisasi UU PDP. |
| **Kepala UPA-RTPU** | `/pimpinan` → `/pimpinan/dashboard`, `/pimpinan/sk-tarif`, `/pimpinan/approval-b2b`, `/pimpinan/laporan` | Otorisasi & penetapan **SK Tarif & HPP** (termasuk pratinjau cetak A4) serta persetujuan akhir pengajuan transaksi B2B. |
| **Direktur / Wadir** | `/pimpinan` → `/pimpinan/direktur` *(alias `/direktur`)* | Dasbor eksekutif monitoring realisasi pendapatan kas BLU & ekspor laporan dalam mode **100% Read-Only** (tanpa hak ubah/hapus data operasional). |

---

## Tech Stack & Struktur Teknis

* **Backend Framework:** Laravel 12 (PHP 8.2+), Arsitektur MVC + *Service Layer* (`DataPrivacyService`)
* **Frontend:** Blade Template Engine, Tailwind CSS v4, Vite 7
* **Database:** PostgreSQL (**33 file migrasi**, **27 model Eloquent**, **6 seeder**)
* **Organisasi Kode:** 10 file *Controller* (1 base `Controller` + 9 controller modular lintas portal), isolasi akses RBAC berbasis *middleware* `auth` & *role guard* per portal, rute terpecah modular, serta *storage* dokumen KYC/cetak
* **Deployment & Hosting:** Railway (Docker PHP 8.3 + Apache)

```text
PNJ-Prime/
├── app/
│   ├── Http/
│   │   └── Controllers/      # 10 file Controller (Auth, Katalog Publik, B2C, B2B, P3M, Admin RTPU, Pimpinan/Direktur, Privasi Data)
│   ├── Models/               # 27 Model Eloquent (User, PortalUser, Product, Order, Invoice, KalenderBooking, DataDeletionRequest, dll.)
│   └── Services/
│       └── DataPrivacyService.php  # Logika anonimisasi akun & pembersihan berkas KYC (UU PDP)
├── database/
│   ├── migrations/           # 33 file migrasi skema PostgreSQL
│   └── seeders/              # 6 file seeder data awal & akun demo
├── resources/
│   └── views/                # Antarmuka Blade + Tailwind CSS (86 file Blade lintas portal & template cetak A4)
└── routes/
    ├── web.php               # Rute publik, autentikasi (/login, /login/sso, /login/mitra), dan loader rute modular
    ├── b2c.php               # Rute portal Pembeli B2C (/b2c/*)
    ├── b2b.php               # Rute portal Mitra Industri B2B (/b2b/*)
    ├── p3m.php               # Rute portal Admin P3M (/admin-p3m/* & /p3m/*)
    ├── admin.php & rtpu.php  # Rute portal operasional Admin UPA-RTPU (/admin-rtpu/*)
    └── pimpinan.php          # Rute portal Kepala UPA-RTPU (/pimpinan/*) & Direktur (/pimpinan/direktur, /direktur)
```

---

## Panduan Instalasi Lokal

### Prasyarat
* PHP `>= 8.2` & Composer
* Node.js `>= 20.19` (atau `>= 22`) & NPM
* PostgreSQL `>= 14`

### Langkah Menjalankan Aplikasi

1. **Clone repository**
   ```bash
   git clone https://github.com/zulfarida0107/PNJ-Prime.git
   cd PNJ-Prime
   ```

2. **Install dependensi backend dan frontend**
   ```bash
   composer install
   npm install
   ```

3. **Salin dan konfigurasi file `.env`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi PostgreSQL di dalam `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=pnj_prime
   DB_USERNAME=postgres
   DB_PASSWORD=your_password
   ```

4. **Jalankan migrasi database, seeder, dan symbolic link storage**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Jalankan server pengembangan**
   ```bash
   npm run dev
   php artisan serve
   ```
   *(Atau jalankan sekaligus dengan `composer run dev` untuk menyalakan Laravel server, queue worker, pail log, dan Vite secara bersamaan.)*  
   Buka aplikasi di browser melalui `http://127.0.0.1:8000`.

---

## Akun Demo (Hasil Seeder)

Password default untuk seluruh 6 akun demo utama hasil `PnjPrimeFoundationSeeder`: **`password123`**

| Peran / Portal | Email Akun Demo | Catatan Akses |
| :--- | :--- | :--- |
| **Pembeli B2C (Mahasiswa)** | `bagas@pnj.ac.id` | Login via `/login` atau `/login/sso` (NIM `2107411058`) → Portal B2C (`/b2c/dashboard`) |
| **Mitra Industri B2B** | `budi@inovasiteknologi.co.id` | Login via `/login/mitra` atau `/login` (PT Inovasi Teknologi Nusantara, KYC terverifikasi) → `/b2b/dashboard` |
| **Admin P3M** | `admin.p3m@pnj.ac.id` | Login via `/login` atau `/login/sso` (NIP `198204152008012002`) → `/admin-p3m/dashboard` |
| **Admin UPA-RTPU** | `admin.rtpu@pnj.ac.id` | Login via `/login` atau `/login/sso` → Portal Operasional & Keuangan BLU (`/admin-rtpu/dashboard`) |
| **Kepala UPA-RTPU** | `pimpinan.rtpu@pnj.ac.id` | Login via `/login` atau `/login/sso` → otomatis ke `/pimpinan/dashboard` (Otorisasi SK Tarif & Approval B2B) |
| **Direktur PNJ** | `direktur@pnj.ac.id` | Login via `/login` atau `/login/sso` → otomatis ke `/pimpinan/direktur` atau `/direktur` (*100% Read-Only*) |

> *Catatan: `UserSeeder` juga menyediakan akun tambahan dengan password **`password`**: `mahasiswa@pnj.ac.id` (Mahasiswa B2C), `dosen@pnj.ac.id` (Dosen B2C), `mitra@industri.co.id` (Mitra B2B), dan `admin@pnj.ac.id` (Admin).*

---

## Hasil Pengujian & Validasi Kualitas

| Jenis Pengujian | Cakupan & Hasil | Keterangan |
| :--- | :--- | :--- |
| **Black-Box Testing Internal** | **56 / 58 Pass (96,55%)** | 9 modul teruji; 2 *fail* non-kritis (`TC-PUB-06` & `TC-B2C-06`), 0 *blocker*. |
| **Automation Testing (Katalon)** | **21 / 21 Passed (100%)** | Pengujian regresi otomatis lintas alur portal utama. |
| **User Acceptance Testing (UAT)** | **13 / 46 Skenario Tervalidasi (0 Fail)** | 6 *Pass* penuh & 7 *Pass with Note* bersama perwakilan UPA-RTPU & Dosen Pengampu (dari total 46 rancangan skenario lintas peran). |
| **Usability Testing (SUS)** | **Skor Rata-rata 62,5 (Grade D)** | Kualitas antarmuka UI/UX meraih skor **4/5** di kedua sesi; penyempurnaan proses bisnis B2C (**2/5**) ditetapkan sebagai prioritas pengembangan lanjutan. |

---

## Ringkasan Manajemen Perubahan (Change Log)

Penyesuaian utama selama siklus pengembangan proyek (`CR-001` s.d. `CR-007`) yang telah diterapkan pada rilis `v1.0`:
* **`CR-001` — Kepatuhan UU PDP:** Penambahan modul pengajuan penghapusan/anonimisasi data pribadi dan pembersihan berkas KYC melalui `DataPrivacyService` dengan menjaga retensi audit BLU.
* **`CR-002` — Penyesuaian Skema Pembayaran & Pajak BLU:** Transisi dari DP parsial ke pembayaran **100% Lunas BLU** serta otomatisasi kalkulasi PPN 11%, PPh 23 (2%), e-Meterai Rp 10.000, Invoice BLU, dan BAST.
* **`CR-003` — Pemisahan Portal Eksekutif:** Pemisahan tegas antara **Portal Pimpinan UPA-RTPU** (otorisasi SK Tarif/HPP & *approval* B2B) dan **Portal Direktur/Wadir** (mode *100% Read-Only*).

---

## Tim Pengembang

**Kelompok 2 — Kelas TI CCIT 5A (PBL Semester 5, Politeknik Negeri Jakarta)**

| No | Nama | NIM | Peran |
| :-: | :--- | :--- | :--- |
| 1 | **Nashwan Azzam Hilmy** | `2407412011` | Project Manager & Lead Analyst |
| 2 | **Fathi Khairan Pratama** | `2407412024` | DevOps & Backend Engineer |
| 3 | **Salwa Difalya Az Zahra** | `2407412016` | Frontend Developer & Tech Writer |
| 4 | **Zulfarida** | `2407412014` | UI/UX & Frontend Developer |
| 5 | **Kanaka Nakita Bhagala Khalis** | `2407412019` | Quality Assurance & Lead Tester |

**Dosen Pengampu & Perwakilan Mitra UPA-RTPU:** Bapak Asep Taufik Muharram, S.Kom., M.Kom.
