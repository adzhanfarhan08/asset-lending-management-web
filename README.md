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

Bagian ini menjelaskan bagaimana data bergerak sejak pengguna membuka aplikasi hingga tersimpan permanen, menggunakan perumpamaan **loket peminjaman kantor** agar mudah dipahami tanpa latar belakang teknis.

### 1. Analogi Sederhana (Loket Peminjaman Kantor)

Bayangkan aplikasi ini seperti **loket peminjaman inventaris kantor**. Saat karyawan ingin menambah stok atau meminjam barang, ia tidak langsung masuk ke gudang, melainkan melewati formulir, kurir dokumen, petugas pemeriksa, kepala bagian, hingga pencatatan di buku arsip.

| Bagian Aplikasi | Peran dalam Analogi Loket Kantor | Tugas Utama |
| :--- | :--- | :--- |
| Tampilan Depan (`Frontend`) | Formulir dan layar aplikasi | Menyediakan kotak isian, tombol kirim, dan menampilkan status terbaru di layar. |
| Jalur Pengiriman Aman | Kurir terenkripsi (`HTTPS` + sesi login) | Mengantar data secara tertutup agar tidak disadap dan memastikan pengirim sudah login. |
| Pemeriksa Izin & Kelengkapan | Petugas loket | Memastikan jabatan pengguna berhak dan seluruh kolom diisi dengan format aman. |
| Pengelola Aturan (`Backend`) | Kepala bagian | Mengecek batas stok, mengunci stok sesaat agar tidak terjadi rebutan data, dan menentukan status. |
| Gudang Data (`Database`) | Buku arsip permanen (`PostgreSQL`) | Menyimpan daftar aset, jumlah stok, dan seluruh riwayat transaksi secara permanen. |

### 2. Diagram Alur Terpadu

```mermaid
flowchart TB
    A["1. Pengguna Buka<br/>Aplikasi"] --> B{"Sudah Login?"}
    B -->|Belum| B1["Arahkan ke<br/>Halaman Masuk"]
    B -->|Ya| C["2. Isi Formulir<br/>di Browser"]
    C --> C1["Input/Edit Stok atau<br/>Pinjam/Setujui/Kembali"]
    C1 --> D["3. Kirim Aman ke Server<br/>(HTTPS + Sesi Login)"]
    D --> E{"4. Cek Hak Akses<br/>Jabatan (RBAC)"}
    E -->|Tidak Berhak| E1["Akses Ditolak<br/>(403)"]
    E -->|Berhak| F{"5. Cek Kelengkapan<br/>& Karakter Aman"}
    F -->|Tidak Valid| F1["Kirim Pesan Peringatan<br/>ke Layar"]
    F -->|Valid| G{"Jenis Aksi?"}
    G -->|Input/Edit Stok| H1["6A. Validasi Batas Stok<br/>(>= Dipinjam + Rusak)<br/>& Hitung Tersedia"]
    G -->|Pinjam/Kembali| H2["6B. Kunci Sementara<br/>Stok Aset & Status"]
    H1 --> I["7. Simpan Permanen ke<br/>Database PostgreSQL"]
    H2 --> I
    I --> J["8. Kirim Konfirmasi<br/>& Data Terbaru"]
    J --> K["Tampilan Layar &<br/>Notifikasi Diperbarui"]
```

### 3. Batasan Akses Setiap Pengguna

| Pengguna | Yang Bisa Dilakukan | Yang Tidak Bisa Dilakukan |
| :--- | :--- | :--- |
| `Staff` | Melihat daftar aset dan mengajukan permohonan peminjaman aset. | Menambah atau mengubah stok aset, menyetujui peminjaman, memproses pengembalian, melihat laporan, mengelola pengguna, dan mengubah pengaturan. |
| `Manager` | Melihat, menambah, dan mengubah stok aset; meminjam langsung; menyetujui atau menolak pengajuan; memproses pengembalian dengan cek kondisi; serta melihat laporan. | Mengelola akun pengguna dan mengubah pengaturan sistem. |
| `Admin` | Seluruh akses `Manager` ditambah mengelola akun pengguna dan mengubah pengaturan sistem. | Tidak ada batasan operasional (akses penuh seluruh fitur). |
| `Owner` | Seluruh akses penuh atas aset, peminjaman, persetujuan, pengembalian, laporan, pengguna, dan pengaturan sistem. | Tidak ada batasan operasional (akses penuh seluruh fitur). |

### 4. Penjelasan Rinci Tiap Tahap

1. **Pengguna Membuka Aplikasi & Cek Status Login**
   Saat aplikasi dibuka, sistem langsung memeriksa apakah pengguna sudah masuk menggunakan akunnya. Jika belum, pengguna otomatis diarahkan ke halaman masuk (*Login*) sebelum dapat mengakses data inventaris.

2. **Mengisi Formulir di Browser**
   Pengguna yang sudah login memilih menu yang sesuai, lalu mengisi formulir di layar, misalnya formulir **Input/Edit Stok Aset** atau formulir **Pinjam/Setujui/Kembalikan** barang.

3. **Mengirim Data Lewat Jalur Aman**
   Begitu tombol kirim ditekan, data dikirim melalui jalur terenkripsi (`HTTPS`) bersama tanda pengenal sesi login pengguna. Cara ini mencegah pihak luar mengintip data di tengah jalan dan memastikan permintaan berasal dari akun yang sah.

4. **Memeriksa Hak Akses Jabatan (`RBAC`)**
   Server memeriksa jabatan pengguna. Jika `Staff` mencoba membuka atau mengirim formulir persetujuan peminjaman atau perubahan stok aset, server langsung menghentikan proses dan menampilkan pesan **Akses Ditolak (403)**.

5. **Cek Kelengkapan & Karakter Aman**
   Server memeriksa seluruh isian sebelum diproses lebih lanjut. Permintaan otomatis ditolak disertai pesan peringatan di layar apabila ditemukan:
   - Kolom wajib yang dibiarkan kosong atau format tanggal yang tidak sesuai.
   - Angka jumlah unit kurang dari `1`.
   - Kode aset yang sudah terdaftar (duplikat) atau mengandung simbol aneh di luar aturan penamaan.
   - Teks yang mengandung karakter atau skrip berbahaya seperti `<script>` untuk mencegah penyusupan kode.

6. **Pemrosesan Logika Bisnis (Berdasarkan Jenis Aksi)**
   - **6A. Alur Input & Edit Stok Aset**: Saat aset baru ditambahkan, seluruh unit otomatis dihitung sebagai **stok tersedia**. Saat total stok aset diubah (edit), sistem memastikan jumlah total stok baru tidak boleh lebih kecil dari **`unit yang sedang dipinjam + unit rusak`**. Jika lebih kecil, perubahan ditolak agar catatan barang yang berada di tangan peminjam tidak hilang.
   - **6B. Kunci Sementara Stok Aset (Pinjam & Kembali)**: Sebelum mengubah angka stok pada proses peminjaman atau pengembalian, sistem mengunci catatan aset tersebut selama sepersekian detik. Sebagai contoh, jika dua pengguna menekan tombol pinjam untuk **1 unit terakhir** pada detik yang sama, sistem memprosesnya secara bergiliran satu per satu. Pengguna pertama mendapatkan barangnya, sedangkan pengguna kedua diberi tahu bahwa stok sudah habis sehingga angka stok tidak pernah menjadi minus.

7. **Menyimpan Permanen ke Database PostgreSQL**
   Setelah seluruh aturan terpenuhi, transaksi dicatat secara permanen ke dalam buku arsip digital (`PostgreSQL`), baik berupa penambahan data aset baru, pembaruan angka stok tersedia, maupun perubahan status peminjaman.

8. **Mengirim Konfirmasi & Memperbarui Layar**
   Server mengirim konfirmasi berhasil beserta angka terbaru kembali ke browser tanpa memuat ulang seluruh halaman. Pengguna langsung melihat notifikasi berhasil dan pembaruan stok atau status di layar.

### 5. Contoh Skenario Nyata (`AST-001`)

1. **Input Stok Awal oleh `Manager`**
   `Manager` mendaftarkan aset baru berupa **3 unit** MacBook Pro berkode `AST-001`. Setelah lolos pemeriksaan izin dan kelengkapan, sistem mencatat total stok **`3`** dengan stok tersedia **`3/3`** di database.

2. **Pengajuan Peminjaman oleh `Staff`**
   Seorang `Staff` mengisi formulir untuk meminjam **1 unit** `AST-001`. Karena `Staff` tidak memiliki izin menyetujui peminjaman, pengajuan disimpan dengan status **`Menunggu`** dan stok tersedia di database tetap **`3/3`**.

3. **Persetujuan oleh `Manager` + Pengisian Jatuh Tempo**
   `Manager` membuka menu Persetujuan, memeriksa pengajuan `Staff`, lalu wajib mengisi **Tanggal Jatuh Tempo** sebelum menekan tombol setuju. Sistem mengunci sementara catatan `AST-001`, mengubah status menjadi **`Disetujui`**, dan menurunkan stok tersedia menjadi **`2/3`**.

4. **Pengembalian dengan Cek Kondisi**
   Saat barang dikembalikan, atasan (`Manager`, `Admin`, atau `Owner`) memeriksa kondisi fisik unit dan memilih hasil pengecekan:
   - Jika kondisi **`Baik`** atau **`Layak`**: pengembalian dicatat selesai dan stok tersedia kembali menjadi **`3/3`**.
   - Jika kondisi **`Rusak`**: unit ditandai sebagai **unit rusak**, sehingga stok tersedia tetap **`2/3`** dan unit tersebut tidak dapat dipinjamkan kembali sampai diperbaiki.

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
