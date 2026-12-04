# Panduan Operasional dan Arsitektur Projek

Dokumen ini menjadi sumber kebenaran utama (*Single Source of Truth*) bagi agen AI dan pengembang pada repositori **Asset Lending Management**.

## Tech Stack

| Komponen | Teknologi |
| :--- | :--- |
| Backend Framework | Laravel 13 (PHP 8.3+) |
| Frontend Bridge | Inertia.js 3 (`inertiajs/inertia-laravel`, `@inertiajs/vue3`) |
| Frontend Framework | Vue 3.5 |
| Styling | Tailwind CSS 4 (ShadCN Zinc Light/Dark Mode) |
| Build Tool | Vite 8 |
| Database Utama | PostgreSQL 16 |
| Database Testing | SQLite `:memory:` (konfigurasi `phpunit.xml`) |
| Otorisasi RBAC | Spatie Laravel Permission 8.5 |

## Struktur Modul Inti

| Kategori | Komponen | Lokasi |
| :--- | :--- | :--- |
| Models | `User`, `Asset`, `Loan` | `app/Models/` |
| Controllers | `DashboardController`, `AssetController`, `LoanController`, `ApprovalController`, `ReportController` | `app/Http/Controllers/` |
| Auth Controller | `Auth/LoginController` | `app/Http/Controllers/Auth/` |
| Validation Rules | `SafeText` | `app/Rules/` |
| Inertia Pages | `Dashboard`, `Assets/Index`, `Loans/Index`, `Approvals/Index`, `Reports/Index`, `Auth/Login` | `resources/js/Pages/` |

## Matriks RBAC (4 Role, 8 Permission)

| Role | Jumlah Permission | Daftar Permission |
| :--- | :--- | :--- |
| `owner` | 8 (Penuh) | `assets.view`, `assets.manage`, `loans.request`, `loans.approve`, `loans.return`, `users.manage`, `reports.view`, `settings.manage` |
| `admin` | 8 (Penuh) | `assets.view`, `assets.manage`, `loans.request`, `loans.approve`, `loans.return`, `users.manage`, `reports.view`, `settings.manage` |
| `manager` | 6 | `assets.view`, `assets.manage`, `loans.request`, `loans.approve`, `loans.return`, `reports.view` |
| `staff` | 2 | `assets.view`, `loans.request` |

## Aturan Logika Bisnis Kritis

1. **Stok Multi-Unit**: Setiap aset melacak `quantity` (total unit), `available_quantity` (unit tersedia), dan `damaged_quantity` (unit rusak).
2. **Penentuan Jatuh Tempo**: Field `due_at` wajib diisi oleh atasan (`owner`, `admin`, atau `manager`) saat menyetujui peminjaman, baik melalui persetujuan manual maupun peminjaman langsung oleh atasan.
3. **Pengembalian Parsial dan Cek Kondisi**: Pengembalian mendukung jumlah parsial (`returned_quantity`) serta mewajibkan pengecekan kondisi unit (`good`, `fair`, atau `damaged`). Unit dengan kondisi `damaged` otomatis menambah `damaged_quantity` dan tidak dikembalikan ke `available_quantity`.
4. **Perpanjangan Jatuh Tempo**: Peminjam dapat mengajukan perpanjangan tanggal jatuh tempo melalui `requested_due_at` dengan pelacakan `extension_status` hingga diputuskan oleh atasan.
5. **Anti Hapus Aset Berriwayat**: Aset yang memiliki riwayat peminjaman tidak boleh dihapus untuk menjaga integritas data audit dan laporan.
6. **Konkurensi Database**: Seluruh mutasi stok aset dan transaksi peminjaman/pengembalian wajib dibungkus dalam `DB::transaction` dengan `lockForUpdate()` pada record aset terkait.

## Standar Keamanan

- **Validasi Input Teks**: Gunakan rule `App\Rules\SafeText` untuk menyaring input teks bebas dari pola berbahaya.
- **Format Kode Aset**: Validasi kode aset menggunakan regex ketat sesuai standar penamaan inventaris.
- **Validasi Tanggal**: Seluruh input tanggal wajib mengikuti format `Y-m-d`.
- **Anti CSV Formula Injection**: Ekspor laporan CSV wajib mensterilkan nilai sel yang diawali karakter `=`, `+`, `-`, atau `@`.
- **Isolasi Container & Header HTTP**: File `.dockerignore` mengecualikan file sensitif dan artefak lokal dari image Docker, sedangkan `docker/nginx/default.conf` menerapkan `server_tokens off`, `X-Frame-Options`, `X-Content-Type-Options`, dan `Referrer-Policy`.

## Diagram Alur Peminjaman dan Persetujuan

```mermaid
flowchart TB
    A["Pengguna Ajukan<br/>Peminjaman"] --> B{"Punya Izin<br/>loans.approve?"}
    B -->|Ya| C["Isi due_at dan<br/>Langsung Disetujui"]
    B -->|Tidak| D["Status Pending<br/>Tunggu Atasan"]
    D --> E{"Keputusan<br/>Atasan"}
    E -->|Tolak| F["Status Rejected"]
    E -->|Setuju| G["Atasan Isi<br/>due_at Wajib"]
    C --> H["DB::transaction +<br/>lockForUpdate Stok"]
    G --> H
    H --> I["Status Active<br/>Kurangi Stok"]
    I --> J{"Butuh<br/>Perpanjangan?"}
    J -->|Ya| K["Ajukan<br/>requested_due_at"]
    K --> L["Review<br/>extension_status"]
    L --> M["Proses<br/>Pengembalian"]
    J -->|Tidak| M
    M --> N["Input returned_quantity<br/>dan Kondisi Unit"]
    N --> O{"Kondisi<br/>damaged?"}
    O -->|Ya| P["Tambah<br/>damaged_quantity"]
    O -->|Tidak| Q["Kembalikan ke<br/>available_quantity"]
```

## Perintah Host (`Makefile`)

Jalankan perintah berikut dari root direktori projek pada host:

| Perintah | Fungsi |
| :--- | :--- |
| `make dev` | Menjalankan server pengembangan lokal (`composer dev`) |
| `make build` | Mem-build aset frontend production (`npm run build`) |
| `make fresh` | Mereset database dan menjalankan ulang migrasi beserta seeder |
| `make test` | Menjalankan seluruh test suite PHPUnit (`composer test`) |
| `make lint` | Memformat kode PHP menggunakan Laravel Pint |
| `make lint-check` | Memeriksa kepatuhan formatting kode PHP tanpa mengubah file |
