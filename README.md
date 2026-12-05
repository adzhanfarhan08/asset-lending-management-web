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

## Alur Pergerakan Data (Penjelasan Non-Teknis)

```mermaid
flowchart TB
    A["1. Pengguna Mengisi<br/>Formulir di Browser"] --> B["2. Data Dikirim<br/>Aman ke Server"]
    B --> C["3. Cek Hak Akses<br/>dan Validasi Input"]
    C -->|"Tidak Valid"| D["Kirim Pesan Error<br/>ke Layar Pengguna"]
    C -->|"Valid"| E["4. Proses Aturan<br/>dan Kunci Stok"]
    E --> F["Simpan Permanen<br/>ke Database"]
    F --> G["5. Kirim Konfirmasi<br/>dan Data Terbaru"]
    G --> H["Tampilan Layar<br/>Diperbarui Otomatis"]
```

1. **Pengisian Formulir di Layar (Tampilan Depan / Frontend)**
   Pengguna membuka halaman aplikasi di browser dan mengisi formulir, misalnya memilih aset "Laptop Kerja" sebanyak 1 unit untuk dipinjam atau mengisi data aset baru. Sebelum dikirim, tampilan layar membantu memastikan kolom wajib sudah terisi.

2. **Pengiriman Data Secara Aman**
   Saat tombol kirim ditekan, data formulir dikirim menuju server menggunakan jalur terenkripsi serta dilengkapi tanda pengenal sesi login yang sah. Hal ini memastikan data tidak disadap dan hanya berasal dari pengguna yang sedang aktif.

3. **Pengecekan Hak Akses dan Kelengkapan Data**
   Server memverifikasi hak akses pengguna (misalnya hanya `owner`, `admin`, atau `manager` yang boleh menambah aset) serta memeriksa kewajaran format isian seperti tanggal dan teks. Jika ada data yang kurang tepat, server menolak proses dan menampilkan pesan perbaikan di layar.

4. **Pemrosesan Aturan dan Penyimpanan ke Database**
   Server menjalankan aturan bisnis secara berurutan, termasuk mengunci sementara stok aset agar tidak terjadi rebutan data jika ada dua pengguna yang meminjam bersamaan. Pada pengajuan peminjaman `staff`, data dicatat dengan status menunggu persetujuan atasan; sedangkan saat disetujui atau saat penambahan aset baru, jumlah stok langsung diperbarui dan disimpan permanen ke database.

5. **Konfirmasi dan Pembaruan Tampilan**
   Setelah penyimpanan berhasil, server mengirim notifikasi sukses beserta data terbaru kembali ke browser tanpa memuat ulang seluruh halaman. Layar pengguna langsung menampilkan status peminjaman atau jumlah stok aset yang sudah diperbarui.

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
