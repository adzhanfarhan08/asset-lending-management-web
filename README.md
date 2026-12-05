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

Bagian ini menjelaskan bagaimana data bergerak sejak pengguna menekan tombol di layar hingga tersimpan permanen, menggunakan perumpamaan loket peminjaman kantor agar mudah dipahami tanpa latar belakang teknis.

### 1. Analogi Sederhana (Loket Peminjaman Kantor)

Bayangkan aplikasi ini seperti **loket peminjaman inventaris kantor**. Saat seorang karyawan ingin meminjam barang, ia tidak langsung masuk ke gudang, melainkan melewati formulir, kurir dokumen, petugas pemeriksa, kepala bagian, hingga pencatatan di buku arsip.

| Bagian Aplikasi | Peran dalam Analogi Loket Kantor | Tugas Utama |
| :--- | :--- | :--- |
| Tampilan Depan (`Frontend`) | Formulir & layar aplikasi yang dilihat pengguna | Menyediakan kotak isian, tombol kirim, dan menampilkan status terbaru. |
| Jalur Pengiriman Aman | Kurir terenkripsi (HTTPS + tanda sesi login) | Mengantar data formulir secara tertutup agar tidak disadap dan memastikan pengirim benar-benar sudah login. |
| Pemeriksa Izin & Kelengkapan | Petugas loket yang mengecek jabatan dan kelengkapan kolom | Memastikan peminta punya hak akses dan semua kolom diisi dengan format yang wajar serta aman. |
| Pengelola Aturan (`Backend`) | Kepala bagian yang mengecek stok dan mencegah rebutan data | Menjalankan aturan peminjaman, mengunci stok sesaat agar dua orang tidak mengambil barang terakhir secara bersamaan. |
| Gudang Data (`Database`) | Buku arsip permanen (PostgreSQL) | Menyimpan catatan resmi daftar aset, jumlah stok, dan seluruh riwayat transaksi secara permanen. |

### 2. Diagram Alur Detail

```mermaid
flowchart TB
    A["1. Isi Formulir<br/>di Browser"] --> B["2. Kirim via Jalur<br/>Aman Terenkripsi"]
    B --> C{"3. Cek Jabatan<br/>(RBAC)"}
    C -->|Ditolak| D["Tampilkan Pesan<br/>Akses Ditolak"]
    C -->|Diizinkan| E{"4. Cek Kelengkapan<br/>& Karakter Aman"}
    E -->|Tidak Valid| F["Tampilkan Pesan<br/>Perbaikan Isian"]
    E -->|Valid| G["5. Kunci Sementara<br/>Stok Aset"]
    G --> H["6. Simpan Transaksi<br/>& Update Database"]
    H --> I["7. Perbarui Layar<br/>& Pop-up Notifikasi"]
```

### 3. Penjelasan 7 Tahap Detail

1. **Mengisi Formulir di Browser**
   Pengguna membuka aplikasi lewat browser lalu mengisi formulir, misalnya memilih barang yang ingin dipinjam, jumlah unit, dan catatan keperluan. Layar aplikasi membantu memastikan kolom wajib sudah terisi sebelum tombol kirim dapat ditekan.

2. **Mengirim Data Lewat Jalur Aman**
   Begitu tombol kirim ditekan, data dibungkus menggunakan jalur terenkripsi (HTTPS) bersama tanda pengenal sesi login pengguna. Cara ini mencegah pihak luar mengintip data di tengah jalan dan memastikan permintaan datang dari akun yang sah.

3. **Memeriksa Jabatan dan Hak Akses (RBAC)**
   Server memeriksa jabatan pengguna yang sedang login. Sebagai contoh, `staff` hanya boleh mengajukan peminjaman, sedangkan persetujuan peminjaman atau penambahan aset baru hanya boleh dilakukan oleh `manager`, `admin`, atau `owner`.

4. **Memeriksa Kelengkapan dan Karakter Aman**
   Server mengecek kembali apakah semua data sudah lengkap, format tanggal benar, dan tidak mengandung karakter berbahaya atau pola perintah tersembunyi. Jika ada isian yang keliru, proses dihentikan dan pengguna diminta memperbaiki isiannya.

5. **Mengunci Sementara Stok Aset**
   Sebelum mengubah jumlah barang, sistem mengunci sementara catatan aset tersebut selama sepersekian detik. Tujuannya agar jika dua orang mengajukan peminjaman untuk barang terakhir pada waktu yang sama persis, sistem memprosesnya satu per satu tanpa bentrok.

6. **Menyimpan Transaksi dan Memperbarui Database**
   Setelah aturan terpenuhi, sistem mencatat transaksi ke dalam buku arsip permanen (PostgreSQL). Jika peminjaman disetujui, stok tersedia langsung dikurangi; jika masih menunggu persetujuan atasan, stok belum berubah dan pengajuan dicatat berstatus menunggu.

7. **Memperbarui Tampilan dan Pop-up Notifikasi**
   Server mengirim konfirmasi berhasil beserta data terbaru kembali ke browser tanpa perlu memuat ulang seluruh halaman. Pengguna langsung melihat pop-up notifikasi sukses dan angka stok atau status terbaru di layar.

### 4. Contoh Skenario Nyata (Meminjam 1 Unit MacBook Pro `AST-001`)

Misalkan kantor memiliki **3 unit** MacBook Pro berkode `AST-001` yang seluruhnya tersedia (`3/3`). Berikut perjalanan datanya dari awal hingga barang dikembalikan:

1. **Tahap Pengajuan oleh `staff`**
   Seorang `staff` mengisi formulir untuk meminjam 1 unit `AST-001`. Setelah melewati pemeriksaan izin dan kelengkapan, transaksi disimpan dengan status **`Menunggu`** dan stok tersedia di database tetap **`3/3`** karena belum disetujui atasan.

2. **Tahap Persetujuan oleh `manager`**
   `manager` membuka menu Persetujuan, meninjau pengajuan `staff`, lalu wajib mengisi **Tanggal Jatuh Tempo** sebelum menekan setuju. Sistem mengunci sementara catatan `AST-001`, mengubah status peminjaman menjadi **`Disetujui`**, dan menurunkan stok tersedia menjadi **`2/3`**.

3. **Tahap Pengembalian dan Pengecekan Kondisi**
   Saat barang dikembalikan, atasan (`manager`, `admin`, atau `owner`) memeriksa kondisi fisik laptop dan memilih salah satu hasil:
   - Jika kondisi **`Baik`** (atau **`Layak`**): sistem mencatat pengembalian selesai dan mengembalikan stok tersedia menjadi **`3/3`**.
   - Jika kondisi **`Rusak`**: sistem menandai unit tersebut sebagai **unit rusak**, sehingga stok tersedia tetap **`2/3`** dan tidak dapat dipinjamkan sampai diperbaiki.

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
