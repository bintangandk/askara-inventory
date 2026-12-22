# Furni Inventory — Sistem Inventori Toko Furniture

Aplikasi inventori sederhana berbasis Laravel 13 untuk toko furniture. Sistem ini mengelola master barang (termasuk foto opsional), mencatat transaksi barang masuk (`IN`) dan keluar (`OUT`), menghitung stok akhir secara langsung dari histori transaksi di database, menolak transaksi yang tidak valid (stok negatif atau kode barang tidak ditemukan), serta mencatat seluruh penolakan beserta alasannya dalam satu halaman riwayat terpadu.

---

## Prasyarat

- PHP >= 8.3 (diuji pada PHP 8.5)
- Composer
- MySQL via MAMP (port default `8889`, user `root`, password `root`) atau MySQL 8+

---

## Langkah Instalasi

1. **Clone repository & masuk ke folder proyek:**
   ```bash
   git clone <repository-url>
   cd furni-inventory
   ```

2. **Install dependensi PHP:**
   ```bash
   composer install
   ```

3. **Salin file environment & generate application key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi database MAMP di `.env`:**
   Pastikan bagian database mengarah ke MySQL MAMP (port `8889`):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=8889
   DB_DATABASE=askara_inventory
   DB_USERNAME=root
   DB_PASSWORD=root
   ```

5. **Buat database lokal dan database testing:**
   Buat database `askara_inventory` (untuk development) dan `inventory_test` (untuk PHPUnit) di MySQL MAMP.

6. **Jalankan migrasi & seeder:**
   ```bash
   php artisan migrate:fresh --seed
   ```
   Seeder akan mengisi 3 barang awal (`BRG001`, `BRG002`, `BRG003`) dan memproses 5 transaksi melalui `TransactionService::record()`. Hasil stok akhir setelah seed:
   - `BRG001` (Meja Kantor): **25** (In Stock)
   - `BRG002` (Kursi Kantor): **37** (In Stock)
   - `BRG003` (Lemari Arsip): **10** (In Stock)
   - `rejected_transactions`: **1 baris** (`BRG003` `OUT` `12`, `INSUFFICIENT_STOCK`)

7. **Buat symbolic link storage (wajib agar foto barang tampil):**
   ```bash
   php artisan storage:link
   ```

---

## Menjalankan Aplikasi

Jalankan server lokal Laravel (tanpa perlu Vite/build step karena Bootstrap 5 dimuat lokal):

```bash
php artisan serve
```

Akses aplikasi di browser melalui URL yang ditampilkan (default: `http://127.0.0.1:8000`).

---

## Menjalankan Test (PHPUnit)

Pastikan database `inventory_test` sudah dibuat di MySQL MAMP (`127.0.0.1:8889`), lalu jalankan:

```bash
php artisan test
```

---

## Daftar Halaman & Route

| Halaman | Method & URI | Nama Route | Keterangan |
|---|---|---|---|
| Stok Barang (Inventory) | `GET /` | `inventory.index` | Ringkasan kartu, filter status (`in-stock`, `low-stock`, `out-of-stock`, `below-threshold`), pencarian, dan tabel stok |
| Master Barang | `GET /products` | `products.index` | Daftar barang dengan foto/placeholder, pencarian, dan aksi ubah/hapus |
| Tambah Barang | `GET /products/create`, `POST /products` | `products.create`, `products.store` | Form tambah barang dengan foto opsional |
| Ubah Barang | `GET /products/{product}/edit`, `PUT /products/{product}` | `products.edit`, `products.update` | Form ubah barang (kode read-only; stok awal terkunci jika sudah ada transaksi) |
| Hapus Barang | `DELETE /products/{product}` | `products.destroy` | Hapus barang (ditolak jika sudah memiliki transaksi) |
| Input Transaksi | `GET /transactions/create`, `POST /transactions` | `transactions.create`, `transactions.store` | Form input kode barang (teks), jenis (`IN`/`OUT`), dan jumlah |
| Riwayat Transaksi | `GET /transactions` | `transactions.index` | Gabungan transaksi berhasil & ditolak (`UNION ALL`) dengan filter status |

---

## Skenario Demo

1. Buka **Stok Barang** (`/`): tampil `BRG001 = 25`, `BRG002 = 37`, `BRG003 = 10` (semua `In Stock`).
2. Buka **Riwayat Transaksi** (`/transactions`): transaksi ke-5 (`BRG003 OUT 12`) tampil berstatus **Ditolak** beserta alasannya.
3. Buka **Master Barang** (`/products`), tambah produk baru dengan foto (mis. `BRG004` Rak Buku, stok awal `15`), lalu tambah satu produk tanpa foto untuk melihat placeholder.
4. Input `OUT` `BRG003` sejumlah `3`: berhasil, stok menjadi `7`, status berubah menjadi **Low Stock** dan muncul pada tab **Low Stock** maupun **Stok < 10**.
5. Input `OUT` `BRG003` sejumlah `7`: berhasil, stok menjadi `0`, status berubah menjadi **Out of Stock**.
6. Input `OUT` `BRG003` sejumlah `1`: ditolak (`INSUFFICIENT_STOCK`), tercatat di Riwayat Transaksi.
7. Input kode `BRG999`: ditolak (`PRODUCT_NOT_FOUND`), tercatat di Riwayat Transaksi.
8. Coba hapus `BRG001` (sudah memiliki transaksi): ditolak. Hapus produk baru yang belum memiliki transaksi: berhasil beserta penghapusan file fotonya.

---

## Keputusan Desain & Arsitektur

- **Tanpa Kolom `current_stock`:** Stok akhir selalu dihitung dari histori (`initial_stock + SUM(IN) - SUM(OUT)`) melalui `Product::withStock()` dalam satu query agregat SQL (tanpa N+1).
- **Atomicity & Concurrency:** `TransactionService::record()` menggunakan `DB::transaction` dengan `lockForUpdate()` pada baris produk. Penolakan (`TransactionRejectedException`) memicu rollback transaksi lalu dicatat ke `rejected_transactions` **di luar** transaksi yang di-rollback.
- **Ledger & Audit Log Terpisah:** `stock_transactions` hanya menyimpan transaksi valid (append-only), sedangkan `rejected_transactions` menyimpan log penolakan. Halaman Riwayat Transaksi menggabungkan keduanya via `UNION ALL`.
- **Ambang Batas Status Stok:** Menggunakan enum `App\Enums\StockStatus` dan `config/inventory.php` (`low_stock_threshold = 10`).
- **Struktur View Satu Arah:** `pages` → `components/modules` → `components/shared`, tanpa query atau logika bisnis di Blade.
