Tokoriko - Demo Toko Online (HTML + JS + PHP on XAMPP)

Setup singkat:

1. Copy folder ke `c:/xampp/htdocs/` sehingga path menjadi `c:/xampp/htdocs/tokoriko`.
2. Start Apache & MySQL lewat XAMPP Control Panel.
3. Import database: buka `http://localhost/phpmyadmin` -> jalankan `init_db.sql` atau gunakan mysql CLI.
   - DB name: `tokoriko`
   - Default admin: username `admin` password `admin123`
4. Akses situs: `http://localhost/tokoriko/`

Jika Anda sudah pernah mengimpor database versi lama, jalankan di phpMyAdmin:
```
ALTER TABLE transactions MODIFY status ENUM('pending','uploaded','approved','rejected') NOT NULL DEFAULT 'pending';
```

Fitur yang tersedia (demo):
- **Login admin & customer** lewat `login.html`.
- **Register pelanggan** lewat `register.html`.
- **Manajemen produk**: `admin.html` (hanya admin).
- **Keranjang belanja**: disimpan di session.
- **Checkout**: membuat transaksi, stok berkurang saat checkout.
- **Upload bukti pembayaran**: lewat `upload.html` ke `api/upload.php`.
- **Pilih ID transaksi langsung** pada halaman upload untuk mempercepat proses.
- **Laporan penjualan & top-selling**: tersedia di `api/reports.php` dan ditampilkan di `admin.html`.
- **Daftar transaksi pelanggan/admin**: `api/transactions.php`.
- **Dashboard pelanggan**: `dashboard.html` untuk melihat status transaksi sendiri.
- **Alur approval admin**: transaksi akan berstatus `pending`, kemudian `uploaded`, lalu `approved` atau `rejected`.

Catatan keamanan & pengembangan:
- Password disimpan MD5 untuk demo; ganti dengan `password_hash` untuk produksi.
- Perbaiki validasi upload dan batasi ukuran/tipe file.
- Tambahkan UI upload pembayaran pada halaman pelanggan jika mau.

Jika mau, saya bisa:
- Tambahkan halaman upload bukti pembayaran untuk pelanggan.
- Tambahkan daftar transaksi pelanggan dan admin approval flow.
- Perbaiki autentikasi ke JWT/session yang lebih aman.
