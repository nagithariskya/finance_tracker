-- ============================================================
-- FINANCE TRACKER - DATABASE SCHEMA
-- Author: Generated for Personal Finance Research
-- Description: Schema untuk pencatatan keuangan pribadi
--              dengan fitur Self-Reward tracking
-- ============================================================

-- Hapus tabel lama jika ada (urutan penting karena foreign key)
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS payment_methods;

-- ============================================================
-- TABEL: categories
-- Menyimpan kategori pengeluaran/pemasukan
-- ============================================================
CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)    NOT NULL,               -- Nama kategori (mis: Makan, Belanja)
    type        ENUM('income', 'expense') NOT NULL,     -- Jenis: pemasukan atau pengeluaran
    icon        VARCHAR(10)     DEFAULT '💰',            -- Emoji ikon untuk tampilan UI
    color       VARCHAR(7)      DEFAULT '#A8C5A0',       -- Hex color untuk chart
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_category_name (name, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABEL: transactions
-- Menyimpan semua data transaksi keuangan
-- ============================================================
CREATE TABLE transactions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_date DATE            NOT NULL,                           -- Tanggal transaksi
    amount          DECIMAL(15, 2)  NOT NULL CHECK (amount > 0),        -- Jumlah (selalu positif)
    type            ENUM('income', 'expense') NOT NULL,                 -- Jenis transaksi
    category_id     INT UNSIGNED    NOT NULL,                           -- FK ke tabel categories
    payment_method  ENUM('cash', 'qris', 'bca') NOT NULL DEFAULT 'cash', -- Metode pembayaran
    note            TEXT            NULL,                               -- Catatan opsional
    is_self_reward  TINYINT(1)      NOT NULL DEFAULT 0,                 -- 🎀 Flag Self-Reward
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Index untuk query yang sering dipakai
    INDEX idx_date          (transaction_date),
    INDEX idx_type          (type),
    INDEX idx_category      (category_id),
    INDEX idx_self_reward   (is_self_reward),
    INDEX idx_month         (YEAR(transaction_date), MONTH(transaction_date)),

    -- Foreign key ke tabel categories
    CONSTRAINT fk_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA AWAL: Kategori Default
-- ============================================================

-- Kategori Pemasukan
INSERT INTO categories (name, type, icon, color) VALUES
('Gaji / Beasiswa',     'income',  '💼', '#A8C5A0'),
('Uang Saku',           'income',  '👛', '#B8D4B0'),
('Freelance',           'income',  '💻', '#C8E4C0'),
('Transfer Masuk',      'income',  '📲', '#D8F4D0'),
('Lainnya',             'income',  '✨', '#E8FFE8');

-- Kategori Pengeluaran
INSERT INTO categories (name, type, icon, color) VALUES
('Makan & Minum',       'expense', '🍜', '#F4B8C8'),
('Belanja Fashion',     'expense', '👗', '#F9C4D4'),
('Skincare & Beauty',   'expense', '💄', '#FDD0E0'),
('Transportasi',        'expense', '🚗', '#E8C4D8'),
('Hiburan',             'expense', '🎬', '#DDB8CC'),
('Kesehatan',           'expense', '💊', '#D4B0C4'),
('Pendidikan',          'expense', '📚', '#CAA8BC'),
('Self-Reward 🎀',      'expense', '🎀', '#F7B8D0'),
('Tagihan & Utilitas',  'expense', '📱', '#C4A0B4'),
('Lainnya',             'expense', '🛍️', '#BCAAB0');

-- ============================================================
-- CONTOH QUERY YANG SERING DIGUNAKAN
-- ============================================================

-- [1] Total saldo, pemasukan, pengeluaran bulan ini
/*
SELECT
    SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END) AS total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense,
    SUM(CASE WHEN type = 'income'  THEN amount ELSE -amount END) AS total_balance
FROM transactions
WHERE YEAR(transaction_date)  = YEAR(CURDATE())
  AND MONTH(transaction_date) = MONTH(CURDATE());
*/

-- [2] Total pengeluaran Self-Reward bulan ini
/*
SELECT SUM(amount) AS self_reward_total
FROM transactions
WHERE type = 'expense'
  AND is_self_reward = 1
  AND YEAR(transaction_date)  = YEAR(CURDATE())
  AND MONTH(transaction_date) = MONTH(CURDATE());
*/

-- [3] Proporsi pengeluaran per kategori (untuk Pie Chart)
/*
SELECT
    c.name      AS category_name,
    c.icon,
    c.color,
    SUM(t.amount) AS total,
    ROUND(SUM(t.amount) * 100.0 / SUM(SUM(t.amount)) OVER (), 2) AS percentage
FROM transactions t
JOIN categories c ON t.category_id = c.id
WHERE t.type = 'expense'
  AND YEAR(t.transaction_date)  = YEAR(CURDATE())
  AND MONTH(t.transaction_date) = MONTH(CURDATE())
GROUP BY c.id, c.name, c.icon, c.color
ORDER BY total DESC;
*/
