# 🌸 Finance Tracker — Struktur Proyek

## Struktur Folder

```
finance-tracker/
│
├── 📁 config/
│   └── database.php          # Koneksi PDO ke MySQL
│
├── 📁 app/
│   └── Finance.php           # Core business logic (class Finance)
│
├── 📁 database/
│   └── schema.sql            # Query SQL untuk membuat tabel & data awal
│
├── 📁 views/
│   ├── dashboard.html        # Halaman utama Dashboard (UI lengkap)
│   ├── transactions.php      # Halaman history & filter transaksi
│   └── layout/
│       ├── header.php        # HTML head + Tailwind import
│       └── sidebar.php       # Navigasi sidebar
│
├── 📁 handlers/              # Handler POST dari form (AJAX endpoint)
│   ├── add_transaction.php   # Simpan transaksi baru
│   ├── delete_transaction.php
│   └── get_chart_data.php    # Endpoint JSON untuk Chart.js
│
├── 📁 public/               # File yang bisa diakses browser langsung
│   ├── css/
│   │   └── app.css          # CSS tambahan jika perlu
│   ├── js/
│   │   └── app.js           # JavaScript tambahan
│   └── images/
│
├── index.php                 # Entry point utama (redirect ke dashboard)
└── README.md
```

## Cara Setup

1. **Import database:**
   ```bash
   mysql -u root -p < database/schema.sql
   ```

2. **Edit konfigurasi di `config/database.php`:**
   ```php
   define('DB_USER', 'root');    // username MySQL kamu
   define('DB_PASS', '');        // password MySQL kamu
   define('DB_NAME', 'finance_tracker');
   ```

3. **Jalankan dengan PHP built-in server (untuk development):**
   ```bash
   php -S localhost:8000 -t public
   ```

4. **Atau gunakan XAMPP/Laragon:**
   - Taruh folder di `htdocs/`
   - Akses di `http://localhost/finance-tracker/`

## Cara Integrasi PHP ke Dashboard

Di `views/dashboard.html`, cari komentar bertanda:
```
<!-- INTEGRASI PHP: ... -->
```
dan ikuti petunjuknya untuk menghubungkan ke backend.
