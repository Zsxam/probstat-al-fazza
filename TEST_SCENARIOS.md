# Dokumentasi Skenario Pengujian Aplikasi (Test Scenarios) — Al-Fazza Bakery

Dokumen ini memuat **61 skenario pengujian (*Test Scenarios / Test Cases*)** yang mencakup seluruh fitur, peran pengguna (*Guest/Pelanggan*, *Kasir*, dan *Admin*), validasi input, keamanan (*Role-Based Access Control*, Token, Signature Midtrans), hingga integritas data (*Soft Deletes* & *Pessimistic Locking*).

- **Total Skenario:** 61 Test Cases
- **Status Pengujian:** 61 PASS (100% Lulus) | 0 FAIL
- **Tanggal Pengujian:** 26 November 2026

---

## Ringkasan Kategori Pengujian

| Kategori | Kode | Jumlah Skenario | Status |
| :--- | :---: | :---: | :---: |
| 1. Migrasi Database & Data Seeder | `TC-DB` | 4 | ✅ 4/4 PASS |
| 2. Halaman Publik & Katalog Pelanggan | `TC-PUB` | 13 | ✅ 13/13 PASS |
| 3. Autentikasi & Hak Akses (RBAC Middleware) | `TC-AUTH` | 9 | ✅ 9/9 PASS |
| 4. Mesin Kasir (Point of Sales / POS) | `TC-POS` | 5 | ✅ 5/5 PASS |
| 5. Dashboard & Manajemen Produk Admin | `TC-PRD` | 7 | ✅ 7/7 PASS |
| 6. Manajemen Inventori & Pergerakan Stok | `TC-STK` | 5 | ✅ 5/5 PASS |
| 7. Manajemen Pesanan & Laporan Keuangan | `TC-ORD` | 7 | ✅ 7/7 PASS |
| 8. Checkout, Webhook Midtrans, Invoice, Review & Soft-Delete | `TC-CHK` | 11 | ✅ 11/11 PASS |
| **TOTAL** | | **61** | **✅ 61/61 PASS** |

---

## 1. Migrasi Database & Data Seeder (`TC-DB`)

| ID | Fitur / Modul | Skenario Pengujian | Input / Prasyarat | Hasil yang Diharapkan (Expected) | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: |
| `TC-DB-01` | Migrasi Skema Database | Menjalankan migrasi seluruh tabel dari awal (`migrate:fresh`) | Skema 8 file migrasi Laravel | Seluruh tabel (`users`, `products`, `inventory_logs`, `transactions`, `transaction_details`, `reviews`, dll.) terbentuk tanpa error SQL | Seluruh tabel berhasil dibuat | ✅ PASS |
| `TC-DB-02` | Seeder Pengguna (`UserSeeder`) | Menjalankan seeding akun default | `UserSeeder::run()` | Terbentuk 2 akun: 1 Admin (`adminalfazza@gmail.com`) dan 1 Kasir (`kasiralfazza@gmail.com`) | `Users count: 2` | ✅ PASS |
| `TC-DB-03` | Seeder Produk (`ProductSeeder`) | Menjalankan seeding katalog produk | `ProductSeeder::run()` | Terbentuk 52 varian produk di 4 kategori (`bolu`, `pastry`, `cookies`, `roti`) dengan stok awal 50 pcs | `Products count: 52` | ✅ PASS |
| `TC-DB-04` | Seeder Transaksi (`TransactionSeeder`) | Menjalankan seeding data transaksi awal beserta rinciannya | `TransactionSeeder::run()` | Terbentuk 3 transaksi awal (`kasir`, `online`, `custom-order`) dengan perhitungan `subtotal` dan `total_amount` yang konsisten | `Transactions count: 3` | ✅ PASS |

---

## 2. Halaman Publik & Katalog Pelanggan (`TC-PUB`)

| ID | Fitur / Modul | Skenario Pengujian | Endpoint / Method | Hasil yang Diharapkan (Expected) | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: |
| `TC-PUB-01` | Halaman Beranda | Mengakses halaman utama toko | `GET /` | Halaman tampil (`HTTP 200`), memuat 6 produk terbaru dan 4 produk terlaris berdasarkan total `qty` terjual dari transaksi `success` | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-02` | Filter Kategori Bolu | Menampilkan katalog kategori Bolu | `GET /kategori?jenis=bolu` | Halaman tampil (`HTTP 200`), hanya memuat produk dengan `kategori = bolu` dan judul "Aneka Bolu" | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-03` | Filter Kategori Pastry | Menampilkan katalog kategori Pastry | `GET /kategori?jenis=pastry` | Halaman tampil (`HTTP 200`), hanya memuat produk dengan `kategori = pastry` dan judul "Aneka Pastry" | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-04` | Filter Kategori Cookies | Menampilkan katalog kategori Cookies | `GET /kategori?jenis=cookies` | Halaman tampil (`HTTP 200`), hanya memuat produk dengan `kategori = cookies` dan judul "Aneka Cookies" | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-05` | Filter Kategori Roti | Menampilkan katalog kategori Roti | `GET /kategori?jenis=roti` | Halaman tampil (`HTTP 200`), hanya memuat produk dengan `kategori = roti` dan judul "Aneka Roti" | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-06` | Kategori Tanpa Parameter | Mengakses URL `/kategori` tanpa query `jenis` | `GET /kategori` | Halaman tetap merender dengan aman tanpa crash/exception (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-07` | Detail Produk Valid | Membuka halaman detail produk yang terdaftar | `GET /detail/1` | Halaman tampil (`HTTP 200`), memuat informasi bahan, saran penyimpanan, deskripsi, distribusi rating bintang (1–5), daftar ulasan, dan 4 rekomendasi produk lain | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-08` | Detail Produk Tidak Valid | Membuka halaman detail dengan ID produk yang tidak ada | `GET /detail/99999` | Sistem menampilkan halaman `404 Not Found` (`findOrFail`) | `HTTP 404 Not Found` | ✅ PASS |
| `TC-PUB-09` | Halaman Tentang Kami | Membuka halaman profil dan sejarah UMKM | `GET /about` | Halaman profil, visi misi, dan peta lokasi tampil (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-10` | Halaman Form Checkout | Membuka halaman pengisian data pengiriman | `GET /checkout` | Halaman form checkout dan ringkasan pesanan tampil (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-11` | Halaman Custom Cake | Membuka halaman pemesanan kue kustom | `GET /custom-order` | Halaman form spesifikasi Custom Cake dan petunjuk harga ukuran tampil (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-PUB-12` | API Cek Stok Produk (Valid) | Memeriksa sisa stok produk secara real-time via API | `GET /api/check-stock/1` | Mengembalikan respons JSON `{"stok": 50}` dengan status `HTTP 200` | `HTTP 200` (`{"stok":50}`) | ✅ PASS |
| `TC-PUB-13` | API Cek Stok Produk (Invalid) | Memeriksa sisa stok untuk ID produk yang tidak ditemukan | `GET /api/check-stock/99999` | Mengembalikan JSON `{"error": "Produk tidak ditemukan"}` dengan status `HTTP 404` | `HTTP 404 Not Found` | ✅ PASS |

---

## 3. Autentikasi & Hak Akses / RBAC Middleware (`TC-AUTH`)

| ID | Fitur / Modul | Skenario Pengujian | Endpoint / Method | Hasil yang Diharapkan (Expected) | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: |
| `TC-AUTH-01` | Halaman Login (Guest) | Membuka halaman login saat belum masuk | `GET /login` | Form login tampil normal (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-AUTH-02` | Login Password Salah | Mencoba login dengan email benar tetapi password salah | `POST /login` | Login ditolak, sesi tidak terbuat (`Auth::check() == false`), redirect kembali ke `/login` dengan pesan error | `HTTP 302` (Auth gagal) | ✅ PASS |
| `TC-AUTH-03` | Login Admin Berhasil | Login menggunakan kredensial akun `role = admin` | `POST /login` | Sesi terbuat dan otomatis diarahkan (`redirect`) ke `/admin/dashboard` | `HTTP 302 -> /admin/dashboard` | ✅ PASS |
| `TC-AUTH-04` | Login Kasir Berhasil | Login menggunakan kredensial akun `role = kasir` | `POST /login` | Sesi terbuat dan otomatis diarahkan (`redirect`) ke `/kasir/pos` | `HTTP 302 -> /kasir/pos` | ✅ PASS |
| `TC-AUTH-05` | Proteksi Halaman Admin (Guest) | Pengunjung belum login mencoba mengakses `/admin/dashboard` | `GET /admin/dashboard` | Ditolak oleh middleware `auth` dan diarahkan ke halaman `/login` (`HTTP 302`) | `HTTP 302 -> /login` | ✅ PASS |
| `TC-AUTH-06` | Proteksi Halaman Kasir (Guest) | Pengunjung belum login mencoba mengakses `/kasir/pos` | `GET /kasir/pos` | Ditolak oleh middleware `auth` dan diarahkan ke halaman `/login` (`HTTP 302`) | `HTTP 302 -> /login` | ✅ PASS |
| `TC-AUTH-07` | Proteksi Silang Role (Kasir ke Admin) | User ber-role `kasir` mencoba mengakses `/admin/dashboard` | `GET /admin/dashboard` | Ditolak oleh `RoleMiddleware` dengan status `HTTP 403 Forbidden` | `HTTP 403 Forbidden` | ✅ PASS |
| `TC-AUTH-08` | Proteksi Silang Role (Admin ke Kasir) | User ber-role `admin` mencoba mengakses `/kasir/pos` | `GET /kasir/pos` | Ditolak oleh `RoleMiddleware` dengan status `HTTP 403 Forbidden` | `HTTP 403 Forbidden` | ✅ PASS |
| `TC-AUTH-09` | Proses Logout | User yang sedang login menekan tombol keluar | `POST /logout` | Sesi dihapus (`invalidate`), CSRF token di-regenerate, dan redirect ke `/login` | `HTTP 302 -> /login` | ✅ PASS |

---

## 4. Mesin Kasir / Point of Sales (`TC-POS`)

| ID | Fitur / Modul | Skenario Pengujian | Endpoint / Method | Hasil yang Diharapkan (Expected) | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: |
| `TC-POS-01` | Antarmuka Mesin Kasir | Kasir membuka halaman utama POS | `GET /kasir/pos` | Menampilkan semua produk yang memiliki `stok > 0` (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-POS-02` | Transaksi Tunai (Cash) POS | Kasir memproses pembelian 2 pcs produk secara Tunai | `POST /kasir/proses` | Transaksi tersimpan (`payment_status = success`, `order_status = selesai`), stok produk otomatis berkurang 2 pcs (50 $\rightarrow$ 48), dan redirect ke halaman selesai | `HTTP 302` (Stok 50 $\rightarrow$ 48) | ✅ PASS |
| `TC-POS-03` | Pencatatan Log Stok Kasir | Memeriksa tabel `inventory_logs` usai transaksi POS | Cek DB `InventoryLog` | Tercatat log otomatis bertipe `keluar` sejumlah 2 pcs dengan keterangan `"Terjual via Kasir (POS-...)"` | Log stok keluar tercatat | ✅ PASS |
| `TC-POS-04` | Halaman Struk Selesai Kasir | Menampilkan rincian transaksi selesai di layar kasir | `GET /kasir/selesai/{id}` | Menampilkan rincian item, total bayar, nominal tunai, dan kembalian (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-POS-05` | Cetak Struk Thermal (PDF) | Mencetak struk transaksi kasir ke format PDF | `GET /kasir/cetak/{id}` | Menghasilkan stream dokumen `application/pdf` dengan ukuran kertas thermal dinamis sesuai jumlah item | `HTTP 200` (`application/pdf`) | ✅ PASS |

---

## 5. Dashboard & Manajemen Produk Admin (`TC-PRD`)

| ID | Fitur / Modul | Skenario Pengujian | Endpoint / Method | Hasil yang Diharapkan (Expected) | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: |
| `TC-PRD-01` | Dashboard Ringkasan Admin | Admin membuka halaman utama dashboard | `GET /admin/dashboard` | Menampilkan total varian produk, peringatan stok menipis ($< 10$), jumlah pesanan baru, pendapatan bulan ini, dan grafik pendapatan 7 hari terakhir (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-PRD-02` | Daftar Semua Produk | Admin membuka halaman daftar produk | `GET /admin/produk` | Menampilkan tabel produk dengan pagination 10 item per halaman (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-PRD-03` | Filter & Pencarian Produk | Mencari produk berdasarkan kata kunci, kategori, dan filter stok menipis | `GET /admin/produk?search=Cheese&kategori=bolu&stok_menipis=1` | Query memfilter data dengan tepat tanpa error (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-PRD-04` | Form Tambah Produk Baru | Admin membuka halaman form tambah produk | `GET /admin/produk/tambah` | Form input produk beserta fitur tag bahan dan preview gambar tampil (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-PRD-05` | Form Edit Produk | Admin membuka halaman edit untuk produk tertentu | `GET /admin/produk/{id}/edit` | Form terisi data produk saat ini dan menampilkan informasi stok (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-PRD-06` | Proses Update Data Produk | Admin memperbarui nama, harga, deskripsi, dan bahan produk | `PUT /admin/produk/{id}` | Data produk di database berhasil diperbarui dan redirect ke daftar produk (`HTTP 302`) | `HTTP 302` (Data ter-update) | ✅ PASS |
| `TC-PRD-07` | Hapus Produk (`SoftDeletes`) | Admin menghapus produk dari katalog | `DELETE /admin/produk/{id}` | Kolom `deleted_at` terisi (produk hilang dari katalog publik namun data & gambar fisik tetap tersimpan untuk histori transaksi lama) | `HTTP 302` (SoftDeleted) | ✅ PASS |

---

## 6. Manajemen Inventori & Pergerakan Stok (`TC-STK`)

| ID | Fitur / Modul | Skenario Pengujian | Endpoint / Method | Hasil yang Diharapkan (Expected) | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: |
| `TC-STK-01` | Riwayat Pergerakan Stok | Admin membuka halaman log barang masuk/keluar | `GET /admin/stok` | Menampilkan tabel riwayat perubahan stok secara kronologis (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-STK-02` | Form Catat Stok Manual | Admin membuka form pencatatan stok baru | `GET /admin/stok/tambah` | Menampilkan dropdown produk beserta sisa stok aktualnya (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-STK-03` | Pencatatan Stok Masuk (Produksi) | Admin mencatat barang masuk `+15 pcs` pada produk | `POST /admin/stok` (`tipe=masuk`, `jumlah=15`) | Stok produk bertambah 15 pcs (50 $\rightarrow$ 65) dengan *Pessimistic Locking* dan tercatat di `inventory_logs` | `HTTP 302` (Stok 50 $\rightarrow$ 65) | ✅ PASS |
| `TC-STK-04` | Pencatatan Stok Keluar (Rusak/Expired) | Admin mencatat barang keluar `-5 pcs` pada produk | `POST /admin/stok` (`tipe=keluar`, `jumlah=5`) | Stok produk berkurang 5 pcs (65 $\rightarrow$ 60) dan tercatat di `inventory_logs` | `HTTP 302` (Stok 65 $\rightarrow$ 60) | ✅ PASS |
| `TC-STK-05` | Validasi Stok Keluar Melebihi Sisa Stok | Admin mencoba mengeluarkan `9999 pcs` saat stok hanya `50 pcs` | `POST /admin/stok` (`tipe=keluar`, `jumlah=9999`) | Transaksi database di-rollback, muncul pesan error `"Stok produk tidak mencukupi untuk dikeluarkan"`, stok tetap 50 | Rollback berhasil, stok tetap 50 | ✅ PASS |

---

## 7. Manajemen Pesanan & Laporan Keuangan (`TC-ORD`)

| ID | Fitur / Modul | Skenario Pengujian | Endpoint / Method | Hasil yang Diharapkan (Expected) | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: |
| `TC-ORD-01` | Daftar Pesanan Masuk | Admin membuka halaman manajemen pesanan | `GET /admin/pesanan` | Menampilkan seluruh pesanan yang berstatus `payment_status = success` (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-ORD-02` | Filter & Pencarian Pesanan | Memfilter pesanan berdasarkan status, jenis pesanan, dan nomor invoice | `GET /admin/pesanan?status=selesai&jenis=kasir&search=INV` | Menampilkan hasil filter yang sesuai (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-ORD-03` | Update Status Pesanan Pelanggan | Admin mengubah status pesanan menjadi `selesai` | `PUT /admin/pesanan/{id}/status` | `order_status` berubah menjadi `selesai` di database dan memicu pengiriman email notifikasi status pesanan | `HTTP 302` (`order_status = selesai`) | ✅ PASS |
| `TC-ORD-04` | Halaman Laporan Keuangan | Admin membuka halaman laporan penjualan | `GET /admin/laporan` | Menampilkan total pendapatan, total transaksi sukses, dan tabel rincian transaksi (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-ORD-05` | Filter Rentang Waktu Laporan | Memfilter laporan penjualan berdasarkan waktu (`minggu`, `bulan`, `tahun`, atau tanggal kustom) | `GET /admin/laporan?range=bulan` | Total pendapatan dan daftar transaksi terhitung sesuai periode filter (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-ORD-06` | Cetak Laporan Keuangan PDF | Mengekspor laporan keuangan sesuai filter aktif ke PDF | `GET /admin/laporan/pdf` | Menghasilkan dokumen PDF (`application/pdf`) berisi tabel transaksi dan ringkasan pendapatan | `HTTP 200` (`application/pdf`) | ✅ PASS |
| `TC-ORD-07` | Export Laporan Keuangan CSV/Excel | Mengunduh data laporan penjualan ke format CSV | `GET /admin/laporan/excel` | Menghasilkan stream file `.csv` (`text/csv`) lengkap dengan UTF-8 BOM dan delimiter `;` untuk Excel Indonesia | `HTTP 200` (`text/csv`) | ✅ PASS |

---

## 8. Checkout, Webhook Midtrans, Invoice, Review & Integritas Soft-Delete (`TC-CHK`)

| ID | Fitur / Modul | Skenario Pengujian | Endpoint / Method | Hasil yang Diharapkan (Expected) | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: |
| `TC-CHK-01` | Validasi Checkout Keranjang Kosong | Mengirim request checkout dengan array `items` kosong | `POST /checkout/process` | Ditolak oleh `ProcessCheckoutRequest` dengan status `HTTP 422 Unprocessable Entity` | `HTTP 422` | ✅ PASS |
| `TC-CHK-02` | Validasi Format Nomor HP Checkout | Mengirim request checkout dengan nomor HP tidak valid (kurang dari 10 digit / berisi huruf) | `POST /checkout/process` | Ditolak oleh validasi regex `/^[0-9]{10,13}$/` dengan status `HTTP 422` | `HTTP 422` | ✅ PASS |
| `TC-CHK-03` | Validasi Checkout Melebihi Stok | Pelanggan mencoba membeli `9999 pcs` produk yang stoknya hanya `50 pcs` | `POST /checkout/process` | Ditolak oleh `CheckoutService` dengan pesan `"Stok Cheese Cake tidak mencukupi! Sisa stok: 50"` (`HTTP 500`) | `HTTP 500` (Pesan stok tidak cukup) | ✅ PASS |
| `TC-CHK-04` | Validasi Ukuran Custom Cake | Mengirim request custom cake dengan ukuran di luar daftar resmi (`99 cm`) | `POST /checkout/custom/process` | Ditolak oleh `CustomCheckoutRequest` (`in:16 cm,18 cm,20 cm,22 cm,24 cm,30 cm`) dengan status `HTTP 422` | `HTTP 422` | ✅ PASS |
| `TC-CHK-05` | Keamanan Webhook Midtrans | Mengirim payload callback Midtrans dengan `signature_key` palsu/tidak valid | `POST /midtrans/callback` | Signature SHA-512 tidak cocok, status transaksi tidak diubah, dan dicatat di log error | Signature palsu ditolak dengan aman | ✅ PASS |
| `TC-CHK-06` | Keamanan Token Halaman Invoice | Mengakses URL `/checkout/invoice/{inv}` tanpa token atau dengan token salah | `GET /checkout/invoice/{inv}?token=wrong` | Akses ditolak dengan `HTTP 403 Forbidden` (`Akses Ditolak: Token keamanan tidak valid`) | `HTTP 403 Forbidden` | ✅ PASS |
| `TC-CHK-07` | Halaman Invoice dengan Token Valid | Mengakses URL `/checkout/invoice/{inv}` menggunakan token rahasia transaksi yang sesuai | `GET /checkout/invoice/{inv}?token={valid}` | Halaman invoice tampil lengkap dengan badge status pembayaran dan rincian pesanan (`HTTP 200`) | `HTTP 200 OK` | ✅ PASS |
| `TC-CHK-08` | Proteksi Review Sebelum Pesanan Selesai | Pelanggan mencoba membuka halaman review saat `order_status` masih `baru`/`diproses`/`dikirim` | `GET /review/{inv}/{product_id}` | Ditolak dan diarahkan kembali ke halaman invoice dengan pesan error (`HTTP 302`) | `HTTP 302` (Review ditolak) | ✅ PASS |
| `TC-CHK-09` | Pengiriman Review & Update Rating Produk | Pelanggan memberikan rating bintang 5 dan komentar pada pesanan yang sudah `selesai` | `POST /review/{inv}/{product_id}` | Ulasan tersimpan di tabel `reviews`, rata-rata rating produk di tabel `products` terhitung ulang otomatis | `HTTP 302` (Review tersimpan) | ✅ PASS |
| `TC-CHK-10` | Pencegahan Duplikasi Review | Pelanggan mencoba mengirim ulasan kedua kali untuk produk dan invoice yang sama | `POST /review/{inv}/{product_id}` | Ditolak oleh sistem & constraint `unique(['transaction_id', 'product_id'])`; jumlah review tetap 1 | Duplikasi berhasil dicegah | ✅ PASS |
| `TC-CHK-11` | Integritas Histori Produk yang Dihapus (`SoftDelete`) | Membuka halaman Invoice Pelanggan, Pesanan Admin, Log Stok, Struk Selesai Kasir, dan PDF Struk Kasir setelah produk di dalamnya dihapus oleh Admin | `GET /checkout/invoice/...`, `/admin/pesanan`, `/admin/stok`, `/kasir/selesai/...`, `/kasir/cetak/...` | Seluruh halaman tetap tampil `HTTP 200` tanpa error `null property` berkat relasi `withTrashed()` | Seluruh 5 halaman `HTTP 200 OK` | ✅ PASS |

