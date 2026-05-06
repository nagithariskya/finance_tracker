<?php
// ============================================================
// handlers/export_csv.php
// Export data transaksi ke file CSV
// Dipanggil via: export_csv.php?year=2025&month=7&type=expense
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Finance.php';

$finance = new Finance();

// Ambil filter dari GET (sama seperti halaman transactions.php)
$filters = [
    'year'           => isset($_GET['year'])        ? (int) $_GET['year']        : (int) date('Y'),
    'month'          => isset($_GET['month'])       ? (int) $_GET['month']       : 0,
    'category_id'    => isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0,
    'type'           => $_GET['type']        ?? '',
    'is_self_reward' => $_GET['is_self_reward'] ?? '',
];

// Ambil SEMUA data (tanpa pagination) untuk export
$transactions = $finance->getTransactions($filters, limit: 9999, offset: 0);

// ── Set header untuk download file ──────────────────────────
$filename = 'transaksi_' . date('Y-m') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// BOM untuk Excel agar baca UTF-8 dengan benar
echo "\xEF\xBB\xBF";

// Buka output stream
$output = fopen('php://output', 'w');

// ── Header baris pertama CSV ─────────────────────────────────
fputcsv($output, [
    'ID',
    'Tanggal',
    'Tipe',
    'Kategori',
    'Jumlah (Rp)',
    'Metode Bayar',
    'Self-Reward',
    'Catatan',
]);

// ── Isi baris data ───────────────────────────────────────────
foreach ($transactions as $tx) {
    fputcsv($output, [
        $tx['id'],
        $tx['transaction_date'],
        $tx['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran',
        $tx['category_icon'] . ' ' . $tx['category_name'],
        number_format($tx['amount'], 0, ',', '.'),
        strtoupper($tx['payment_method']),
        $tx['is_self_reward'] ? 'Ya' : 'Tidak',
        $tx['note'] ?? '',
    ]);
}

fclose($output);
exit;
