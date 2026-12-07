
# Volunteer HIMALKOM - LPK Tepi Sawah

## Proyek Basis Data Fase 4

Sistem Informasi Pengelolaan Kegiatan Volunteer HIMALKOM
di LPK Tepi Sawah merupakan aplikasi berbasis website
yang dikembangkan untuk membantu pengelolaan data
mahasiswa, volunteer, pengurus LPK, orang tua, anak,
kegiatan, kehadiran, penugasan, dan koordinasi.

Aplikasi dikembangkan menggunakan PHP Native dengan
PostgreSQL sebagai Database Management System.

## Identitas Kelompok

- Mata Kuliah: Basis Data
- Tugas: Proyek Basis Data Fase 4
- Kelas: Paralel 3
- Anggota:
  1. Muhammad Hanif Ihsan - M0403251014
  2. Chalisa Zahra Harahap - M0403251076
  3. Peby Asyariah Chaidir - M0403251129

## Preview Website

![Dashboard Website](screenshots/dashboard.png)

## Teknologi yang Digunakan

- PHP Native
- PostgreSQL 16
- PDO PostgreSQL
- HTML5
- CSS3
- JavaScript
- Bootstrap 5
- Bootstrap Icons
- Chart.js
- XAMPP
- pgAdmin 4
- Visual Studio Code

## Fitur Website

### Dashboard

- Statistik seluruh tabel database
- Grafik kehadiran anak
- Grafik status volunteer
- Grafik jenjang pendidikan
- Grafik kegiatan bulanan
- Daftar kegiatan terbaru
- Rekapitulasi penugasan dan koordinasi

### Modul CRUD

1. Data Anak
2. Data Orang Tua
3. Data Volunteer
4. Data Kegiatan
5. Data Kehadiran
6. Penugasan Volunteer
7. Data Pengurus LPK
8. Data Mahasiswa HIMALKOM
9. Koordinasi HIMALKOM
10. Koordinasi Orang Tua

Setiap modul mendukung operasi Create, Read,
Update, dan Delete.

### Fitur Pendukung

- Pencarian dan filter data pada modul terkait
- Validasi formulir
- Notifikasi operasi CRUD
- Konfirmasi penghapusan
- Responsive sidebar
- Template antarmuka yang seragam
- PDO prepared statements

## Struktur Database

Database terdiri atas 11 tabel:

| No | Nama Tabel |
|----|------------|
| 1 | mahasiswa |
| 2 | mahasiswa_himalkom |
| 3 | mahasiswa_volunteer |
| 4 | pengurus_lpk |
| 5 | orang_tua |
| 6 | anak |
| 7 | kegiatan |
| 8 | kehadiran |
| 9 | volunteer_kegiatan |
| 10 | mahasiswa_himalkom_pengurus |
| 11 | pengurus_orangtua |

Implementasi database mencakup:

- Primary Key
- Foreign Key
- Composite Primary Key
- UNIQUE Constraint
- CHECK Constraint
- NOT NULL Constraint
- Relasi One-to-Many
- Relasi Many-to-Many
- Superclass dan Subclass
- Referential Integrity
- Indexing
- JOIN Query
- Aggregate Function

## Struktur Folder

```text
volunteer_lpk/
├── assets/
├── config/
│   └── database.example.php
├── database/
│   └── volunteer_lpk.sql
├── includes/
├── screenshots/
├── anak/
├── orang_tua/
├── volunteer/
├── kegiatan/
├── kehadiran/
├── penugasan/
├── pengurus_lpk/
├── himalkom/
├── koordinasi_himalkom/
├── koordinasi_orangtua/
├── index.php
├── .gitignore
└── README.md
```

## Panduan Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/USERNAME/volunteer_lpk.git
```

Letakkan folder proyek pada:

```text
C:\xampp\htdocs\volunteer_lpk
```

### 2. Persiapkan XAMPP

- Jalankan Apache.
- Aktifkan extension pdo_pgsql pada php.ini.
- Restart Apache setelah mengubah php.ini.

### 3. Persiapkan PostgreSQL

- Jalankan PostgreSQL.
- Buka pgAdmin 4.
- Buat database baru bernama volunteer_lpk.
- Buka Query Tool pada database tersebut.
- Jalankan file database/volunteer_lpk.sql.

File SQL hanya digunakan pada database baru yang kosong.

### 4. Konfigurasi Koneksi

Salin file:

```text
config/database.example.php
```

Menjadi:

```text
config/database.php
```

Sesuaikan host, port, username, dan password PostgreSQL.

### 5. Jalankan Website

Buka browser dan akses:

```text
http://localhost/volunteer_lpk/
```

Koneksi internet diperlukan untuk memuat library CDN
Bootstrap, Bootstrap Icons, dan Chart.js.

## Keamanan dan Privasi

File konfigurasi database lokal tidak disertakan
dalam repository.

Seluruh data pada file SQL demonstrasi bersifat fiktif.

Aplikasi ini merupakan proyek akademik untuk
demonstrasi lokal dan belum ditujukan sebagai
aplikasi produksi yang dapat diakses publik.

## Tujuan Pengembangan

- Mengimplementasikan rancangan basis data Fase 3.
- Mengintegrasikan PostgreSQL dengan aplikasi website.
- Mengimplementasikan operasi CRUD.
- Menerapkan relasi antarentitas.
- Menyajikan informasi melalui dashboard interaktif.

## Penutup

Website ini dikembangkan sebagai implementasi
Proyek Basis Data Fase 4 dengan studi kasus
pengelolaan kegiatan Volunteer HIMALKOM
di LPK Tepi Sawah.
