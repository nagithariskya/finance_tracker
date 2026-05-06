<?php
// ============================================================
// app/Finance.php
// Core business logic untuk Finance Tracker
// ============================================================

require_once __DIR__ . '/../config/database.php';

class Finance
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    // ============================================================
    // RINGKASAN DASHBOARD
    // ============================================================

    /**
     * Mengambil ringkasan keuangan bulan ini:
     * total pemasukan, pengeluaran, dan saldo.
     *
     * @param int $year  Tahun (default: tahun ini)
     * @param int $month Bulan (default: bulan ini)
     * @return array ['total_income', 'total_expense', 'total_balance']
     */
    public function getMonthlySummary(int $year = 0, int $month = 0): array
    {
        $year  = $year  ?: (int) date('Y');
        $month = $month ?: (int) date('n');

        $sql = "
            SELECT
                COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense,
                COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE -amount END), 0) AS total_balance
            FROM transactions
            WHERE YEAR(transaction_date)  = :year
              AND MONTH(transaction_date) = :month
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':year' => $year, ':month' => $month]);

        return $stmt->fetch();
    }

    // ============================================================
    // SELF-REWARD TRACKING 🎀
    // ============================================================

    /**
     * Menghitung total pengeluaran yang ditandai sebagai Self-Reward.
     * Fitur ini untuk melacak kebiasaan self-reward dalam riset akademik.
     *
     * @param int $year  Tahun
     * @param int $month Bulan
     * @return array ['self_reward_total', 'self_reward_count', 'percentage_of_expense']
     */
    public function getSelfRewardSummary(int $year = 0, int $month = 0): array
    {
        $year  = $year  ?: (int) date('Y');
        $month = $month ?: (int) date('n');

        $sql = "
            SELECT
                COALESCE(SUM(amount), 0)  AS self_reward_total,
                COUNT(*)                  AS self_reward_count,
                -- Persentase self-reward dari total pengeluaran bulan ini
                ROUND(
                    COALESCE(SUM(amount), 0) * 100.0 /
                    NULLIF((
                        SELECT SUM(amount) FROM transactions
                        WHERE type = 'expense'
                          AND YEAR(transaction_date)  = :year2
                          AND MONTH(transaction_date) = :month2
                    ), 0),
                2) AS percentage_of_expense
            FROM transactions
            WHERE type = 'expense'
              AND is_self_reward = 1
              AND YEAR(transaction_date)  = :year
              AND MONTH(transaction_date) = :month
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':year'   => $year,
            ':month'  => $month,
            ':year2'  => $year,
            ':month2' => $month,
        ]);

        return $stmt->fetch();
    }

    // ============================================================
    // DATA UNTUK CHART.JS (PIE CHART)
    // ============================================================

    /**
     * Mengambil proporsi pengeluaran per kategori untuk Pie Chart.
     * Format output sudah siap dipakai langsung oleh Chart.js.
     *
     * @param int $year
     * @param int $month
     * @return array Format: ['labels' => [...], 'data' => [...], 'colors' => [...]]
     */
    public function getExpenseByCategory(int $year = 0, int $month = 0): array
    {
        $year  = $year  ?: (int) date('Y');
        $month = $month ?: (int) date('n');

        $sql = "
            SELECT
                c.name          AS category_name,
                c.icon,
                c.color,
                SUM(t.amount)   AS total
            FROM transactions t
            JOIN categories c ON t.category_id = c.id
            WHERE t.type = 'expense'
              AND YEAR(t.transaction_date)  = :year
              AND MONTH(t.transaction_date) = :month
            GROUP BY c.id, c.name, c.icon, c.color
            ORDER BY total DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':year' => $year, ':month' => $month]);
        $rows = $stmt->fetchAll();

        // Format output agar langsung bisa dipakai Chart.js
        $result = ['labels' => [], 'data' => [], 'colors' => [], 'icons' => []];
        foreach ($rows as $row) {
            $result['labels'][] = $row['icon'] . ' ' . $row['category_name'];
            $result['data'][]   = (float) $row['total'];
            $result['colors'][] = $row['color'];
            $result['icons'][]  = $row['icon'];
        }

        return $result;
    }

    // ============================================================
    // HISTORY & FILTER TRANSAKSI
    // ============================================================

    /**
     * Mengambil daftar transaksi dengan opsi filter.
     *
     * @param array $filters ['year', 'month', 'category_id', 'type', 'is_self_reward']
     * @param int   $limit   Jumlah data per halaman
     * @param int   $offset  Offset untuk pagination
     * @return array
     */
    public function getTransactions(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $conditions = ['1=1']; // Base condition agar query selalu valid
        $params     = [];

        // Filter bulan & tahun
        if (!empty($filters['year'])) {
            $conditions[] = 'YEAR(t.transaction_date) = :year';
            $params[':year'] = (int) $filters['year'];
        }
        if (!empty($filters['month'])) {
            $conditions[] = 'MONTH(t.transaction_date) = :month';
            $params[':month'] = (int) $filters['month'];
        }

        // Filter kategori
        if (!empty($filters['category_id'])) {
            $conditions[] = 't.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }

        // Filter tipe (income/expense)
        if (!empty($filters['type'])) {
            $conditions[] = "t.type = :type";
            $params[':type'] = $filters['type'];
        }

        // Filter khusus Self-Reward
        if (isset($filters['is_self_reward']) && $filters['is_self_reward'] !== '') {
            $conditions[] = 't.is_self_reward = :is_self_reward';
            $params[':is_self_reward'] = (int) $filters['is_self_reward'];
        }

        $whereClause = implode(' AND ', $conditions);

        $sql = "
            SELECT
                t.id,
                t.transaction_date,
                t.amount,
                t.type,
                t.payment_method,
                t.note,
                t.is_self_reward,
                c.name  AS category_name,
                c.icon  AS category_icon,
                c.color AS category_color
            FROM transactions t
            JOIN categories c ON t.category_id = c.id
            WHERE {$whereClause}
            ORDER BY t.transaction_date DESC, t.created_at DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);

        // Bind params dinamis
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ============================================================
    // TAMBAH TRANSAKSI
    // ============================================================

    /**
     * Menyimpan transaksi baru ke database.
     *
     * @param array $data Data transaksi dari form input
     * @return int ID transaksi yang baru dibuat
     */
    public function addTransaction(array $data): int
    {
        // Validasi field wajib
        $required = ['transaction_date', 'amount', 'type', 'category_id', 'payment_method'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new InvalidArgumentException("Field '{$field}' wajib diisi.");
            }
        }

        $sql = "
            INSERT INTO transactions
                (transaction_date, amount, type, category_id, payment_method, note, is_self_reward)
            VALUES
                (:transaction_date, :amount, :type, :category_id, :payment_method, :note, :is_self_reward)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':transaction_date' => $data['transaction_date'],
            ':amount'           => abs((float) $data['amount']), // Pastikan selalu positif
            ':type'             => $data['type'],
            ':category_id'      => (int) $data['category_id'],
            ':payment_method'   => $data['payment_method'],
            ':note'             => $data['note'] ?? null,
            ':is_self_reward'   => isset($data['is_self_reward']) ? 1 : 0,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Menghitung total transaksi sesuai filter (untuk pagination).
     *
     * @param array $filters Filter yang sama dengan getTransactions()
     * @return int Total jumlah baris
     */
    public function countTransactions(array $filters = []): int
    {
        $conditions = ['1=1'];
        $params     = [];

        if (!empty($filters['year'])) {
            $conditions[] = 'YEAR(t.transaction_date) = :year';
            $params[':year'] = (int) $filters['year'];
        }
        if (!empty($filters['month'])) {
            $conditions[] = 'MONTH(t.transaction_date) = :month';
            $params[':month'] = (int) $filters['month'];
        }
        if (!empty($filters['category_id'])) {
            $conditions[] = 't.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['type'])) {
            $conditions[] = "t.type = :type";
            $params[':type'] = $filters['type'];
        }
        if (isset($filters['is_self_reward']) && $filters['is_self_reward'] !== '') {
            $conditions[] = 't.is_self_reward = :is_self_reward';
            $params[':is_self_reward'] = (int) $filters['is_self_reward'];
        }

        $whereClause = implode(' AND ', $conditions);
        $sql  = "SELECT COUNT(*) FROM transactions t WHERE {$whereClause}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil semua kategori berdasarkan tipe.
     *
     * @param string $type 'income' atau 'expense'
     * @return array
     */
    public function getCategories(string $type = ''): array
    {
        if ($type) {
            $stmt = $this->db->prepare("SELECT * FROM categories WHERE type = :type ORDER BY name");
            $stmt->execute([':type' => $type]);
        } else {
            $stmt = $this->db->query("SELECT * FROM categories ORDER BY type, name");
        }
        return $stmt->fetchAll();
    }
}
