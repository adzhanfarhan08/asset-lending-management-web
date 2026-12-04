# Asset Lending Management

Aplikasi web manajemen inventaris dan peminjaman aset perusahaan berbasis Laravel 13, Inertia.js 3, Vue 3.5, dan Tailwind CSS 4.

## Fitur Utama

- **Antarmuka ShadCN Zinc**: Dukungan tema Light Mode dan Dark Mode yang konsisten di seluruh halaman.
- **Manajemen Aset Multi-Unit**: Pelacakan total unit, unit tersedia, dan unit rusak dilengkapi fitur sorting serta filtering.
- **Peminjaman Otomatis dan Persetujuan**: Peminjaman oleh atasan langsung berstatus aktif, sedangkan pengajuan oleh `staff` masuk antrean persetujuan.
- **Pengembalian Parsial dan Cek Kondisi**: Mendukung pengembalian sebagian unit dengan verifikasi kondisi wajib (`good`, `fair`, atau `damaged`).
- **Perpanjangan Jatuh Tempo**: Pengajuan perubahan tanggal jatuh tempo (`requested_due_at`) dengan pelacakan status persetujuan (`extension_status`).
- **Laporan dan Ekspor CSV**: Rekapitulasi data peminjaman dan aset beserta ekspor CSV yang dilindungi dari CSV Formula Injection.

## Alur Bisnis Peminjaman

```mermaid
flowchart TB
    A["Pengguna Login"] --> B["Pilih Aset dan<br/>Jumlah Unit"]
    B --> C{"Role<br/>Staff?"}
    C -->|Ya| D["Status Pending<br/>Menunggu Atasan"]
    C -->|Tidak| E["Atasan Isi<br/>due_at Wajib"]
    D --> F{"Persetujuan<br/>Atasan"}
    F -->|Tolak| G["Peminjaman<br/>Ditolak"]
    F -->|Setuju| E
    E --> H["Stok Dikunci dan<br/>Status Active"]
    H --> I{"Ajukan<br/>Perpanjangan?"}
    I -->|Ya| J["Proses<br/>extension_status"]
    J --> K["Pengembalian<br/>Parsial/Penuh"]
    I -->|Tidak| K
    K --> L["Cek Kondisi:<br/>good, fair, damaged"]
    L --> M["Update Stok dan<br/>Riwayat Laporan"]
```

## Matriks RBAC

| Role | Akses Utama |
| :--- | :--- |
| `owner` | Akses penuh seluruh 8 permission (aset, peminjaman, persetujuan, pengembalian, user, laporan, pengaturan) |
| `admin` | Akses penuh seluruh 8 permission (aset, peminjaman, persetujuan, pengembalian, user, laporan, pengaturan) |
| `manager` | 6 permission (`assets.view`, `assets.manage`, `loans.request`, `loans.approve`, `loans.return`, `reports.view`) |
| `staff` | 2 permission (`assets.view`, `loans.request`) |

## Akun Demo

Gunakan akun berikut setelah menjalankan seeder (`RolePermissionSeeder`).

| Role | Email | Password |
| :--- | :--- | :--- |
| Owner | `owner@assetlending.demo` | Sesuai `DEMO_USER_PASSWORD` (lihat keterangan pengumpulan) |
| Admin | `admin@assetlending.demo` | Sesuai `DEMO_USER_PASSWORD` (lihat keterangan pengumpulan) |
| Manager | `manager@assetlending.demo` | Sesuai `DEMO_USER_PASSWORD` (lihat keterangan pengumpulan) |
| Staff | `staff@assetlending.demo` | Sesuai `DEMO_USER_PASSWORD` (lihat keterangan pengumpulan) |

## Instalasi dan Pengembangan via Host (`Makefile`)

Pastikan PHP 8.3+, Composer, Node.js, dan database PostgreSQL 16 (atau konfigurasi `.env` lokal) sudah tersedia pada host.

1. Setup awal projek (install dependensi PHP/Node, salin `.env`, generate app key, migrasi, dan seed):

```bash
make setup
```

2. Jalankan server pengembangan lokal:

```bash
make dev
```

3. Perintah utilitas harian:

| Perintah | Deskripsi |
| :--- | :--- |
| `make build` | Build aset frontend untuk production |
| `make fresh` | Reset database dan jalankan ulang migrasi beserta seeder |
| `make test` | Jalankan test suite PHPUnit (menggunakan SQLite `:memory:`) |
| `make lint` | Format kode PHP menggunakan Laravel Pint |
| `make lint-check` | Cek formatting kode PHP tanpa mengubah file |

## Persiapan Deploy Demo di VPS

Pastikan variabel environment berikut telah dikonfigurasi pada file `.env` server sebelum menjalankan deployment:

- `APP_ENV=production` — Mengaktifkan mode produksi Laravel.
- `APP_DEBUG=false` — Menonaktifkan tampilan detail error untuk keamanan.
- `APP_URL` — Diisi dengan domain atau URL HTTPS publik aplikasi demo.
- `SESSION_SECURE_COOKIE=true` — Memastikan cookie sesi hanya dikirim melalui HTTPS.
- `DEMO_USER_PASSWORD` — Password awal untuk seluruh akun demo saat seeding dijalankan.
