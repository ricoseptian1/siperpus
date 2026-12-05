# PERANCANGAN E-PUSTAKA

## 1. Identitas Proyek

**Nama:** E-Pustaka  
**Topik:** Aplikasi Pengelolaan Perpustakaan Berbasis Web  
**Pengguna utama:** Admin/Petugas Perpustakaan  
**Teknologi:** PHP, MySQL/MariaDB, HTML5, CSS3, JavaScript, Chart.js

## 2. Tujuan

E-Pustaka dirancang untuk membantu petugas mengelola data buku, anggota, kategori, peminjaman, pengembalian, dan laporan secara terintegrasi melalui dashboard web.

## 3. Hirarki Menu

```text
Dashboard
│
├── Data Master
│   ├── Data Buku
│   ├── Data Anggota
│   └── Kategori
│
├── Transaksi
│   ├── Peminjaman
│   └── Pengembalian
│
├── Laporan
│   └── Laporan Perpustakaan
│
├── Pengaturan
└── Logout
```

## 4. User Flow Admin

```mermaid
flowchart TD
    A[Login Admin] --> B{Validasi Username & Password}
    B -->|Valid| C[Dashboard]
    B -->|Tidak Valid| A
    C --> D[Data Master]
    C --> E[Transaksi]
    C --> F[Laporan]
    C --> G[Pengaturan]
    D --> D1[Data Buku]
    D --> D2[Data Anggota]
    D --> D3[Kategori]
    E --> E1[Peminjaman]
    E --> E2[Pengembalian]
    C --> H[Logout]
    H --> A
```

## 5. ER-D

```mermaid
erDiagram
    ADMIN {
        int id PK
        varchar username
        varchar password
        varchar nama
    }
    KATEGORI {
        int id PK
        varchar nama
    }
    BUKU {
        int id PK
        varchar judul
        varchar penulis
        varchar kategori
        int stok
        int tahun
    }
    ANGGOTA {
        int id PK
        varchar nama
        varchar kelas
        varchar telp
    }
    PEMINJAMAN {
        int id PK
        int buku_id FK
        int anggota_id FK
        date tgl_pinjam
        date tgl_kembali
        date tanggal_dikembalikan
        enum status
    }
    BUKU ||--o{ PEMINJAMAN : dipinjam
    ANGGOTA ||--o{ PEMINJAMAN : melakukan
```

> Catatan: `kategori` pada tabel buku menyimpan nama kategori agar sederhana untuk project tugas. Tabel `kategori` digunakan sebagai data master dan dapat dikembangkan menjadi foreign key pada tahap berikutnya.

## 6. Design System

### Color Palette

| Elemen | HEX |
|---|---|
| Background | `#0D0B18` |
| Sidebar | `#171426` |
| Card/Panel | `#191726` |
| Primary | `#4B68FF` |
| Primary Light | `#687CFF` |
| Cyan | `#19C7DB` |
| Success | `#20D3A3` |
| Warning | `#F2AD3D` |
| Danger | `#FF5969` |
| Text | `#F7F5FF` |
| Muted | `#9994AD` |

### Typography

- Font utama: Inter
- Heading halaman: 22–24 px, weight 700–800
- Heading card: 14–16 px, weight 600–700
- Body: 12–14 px
- Caption: 9–11 px

### Reusable Components

1. Primary Button
2. Outline Button
3. Danger Button
4. Form Input
5. Select
6. Statistic Card
7. Data Table
8. Badge Status
9. Sidebar Navigation
10. Topbar
11. Alert/Notification
12. Modal/Confirm dialog menggunakan JavaScript

## 7. Wireframe Dashboard

![Wireframe Dashboard](../assets/img/wireframe-dashboard.svg)

**File wireframe:** `assets/img/wireframe-dashboard.svg`  
Wireframe ini menjadi acuan layout dashboard pada tahap slicing.

## 8. Rancangan Halaman

### Dashboard

Menampilkan:
- Total buku
- Buku dipinjam
- Anggota aktif
- Buku terlambat
- Grafik peminjaman
- Buku terbaru
- Riwayat peminjaman
- Akses cepat

### Data Master Buku

Menampilkan tabel buku dengan fitur tambah, edit, hapus, dan pencarian.

### Data Master Anggota

Menampilkan data anggota dengan fitur tambah, edit, hapus, dan pencarian.

### Form Input/Edit

Form digunakan untuk manipulasi data buku dan anggota. Validasi dasar dilakukan oleh HTML5 dan JavaScript.

### Transaksi Peminjaman

Petugas memilih buku dan anggota, memasukkan tanggal pinjam serta jatuh tempo. Stok buku berkurang otomatis.

### Pengembalian

Petugas memproses pengembalian. Status transaksi berubah menjadi `Kembali` dan stok buku bertambah otomatis.

### Laporan

Menampilkan ringkasan data dan tabel transaksi serta tombol cetak menggunakan `window.print()`.

## 9. Link Figma Publik

`[https://www.figma.com/design/feKfAvzAY5fGvrSkn8luuC/Untitled?node-id=2-42&t=8S0qG331BUj73Fsm-1]`

## 11. Slicing & Layouting

File acuan Milestone 2:

- `layout.html`
- `assets/css/style.css`

Struktur layout terdiri dari Sidebar, Header/Topbar, Content Area, Card, Table, Form, dan Footer/area konten.

## 12. Implementasi Interaktivitas

Milestone 3 menggunakan JavaScript pada `assets/js/app.js` untuk:

- Toggle sidebar pada layar kecil
- Toggle password
- Konfirmasi hapus/pengembalian
- Validasi form
- Auto-dismiss alert
- Chart.js pada dashboard

## 13. Struktur Folder

```text
e-pustaka/
├── docs/
│   └── PERANCANGAN.md
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── app.js
│   └── img/
│       └── wireframe-dashboard.svg
├── pages/
│   ├── dashboard.php
│   ├── master/
│   │   ├── buku.php
│   │   ├── anggota.php
│   │   └── kategori.php
│   ├── transaksi/
│   │   ├── peminjaman.php
│   │   └── pengembalian.php
│   ├── laporan/
│   │   └── laporan.php
│   └── pengaturan.php
├── layout.html
├── config.php
├── login.php
├── logout.php
├── index.php
├── database.sql
└── README.md
```
