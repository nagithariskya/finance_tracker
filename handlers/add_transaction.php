<?php
// ============================================================
// handlers/add_transaction.php
// Handler POST untuk menambah transaksi baru
// Mendukung: regular form submit & AJAX (fetch API)
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Finance.php';
require_once __DIR__ . '/../app/Validator.php';

session_start();

// ── Deteksi apakah request dari AJAX ────────────────────────
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

/**
 * Kirim response — JSON untuk AJAX, redirect untuk form biasa.
 */
function respond(bool $success, string $message, array $data = [], int $status = 200): void
{
    global $is_ajax;

    if ($is_ajax) {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
        exit;
    }

    // Regular form: redirect dengan flash message di session
    $_SESSION['flash'] = ['type' => $success ? 'success' : 'error', 'message' => $message];
    $redirect = $_POST['redirect'] ?? '../views/dashboard.php';
    header('Location: ' . $redirect);
    exit;
}

// ── 1. Hanya terima POST ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Method tidak diizinkan.', [], 405);
}

// ── 2. Validasi CSRF Token ───────────────────────────────────
// Token dibuat di form dengan: $_SESSION['csrf_token'] = bin2hex(random_bytes(32))
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    respond(false, 'Sesi tidak valid. Muat ulang halaman dan coba lagi.', [], 403);
}
// Regenerate token setelah dipakai (one-time use)
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// ── 3. Sanitasi & Ambil Input ────────────────────────────────
$input = [
    'transaction_date' => trim($_POST['transaction_date'] ?? ''),
    'amount'           => trim($_POST['amount']           ?? ''),
    'type'             => trim($_POST['type']             ?? ''),
    'category_id'      => trim($_POST['category_id']      ?? ''),
    'payment_method'   => trim($_POST['payment_method']   ?? ''),
    'note'             => trim($_POST['note']             ?? ''),
    'is_self_reward'   => isset($_POST['is_self_reward']) ? 1 : 0,
];

// ── 4. Validasi Input ────────────────────────────────────────
$validator = new Validator($input);

$validator
    ->required('transaction_date', 'Tanggal wajib diisi.')
    ->date('transaction_date',     'Format tanggal tidak valid.')
    ->notFuture('transaction_date','Tanggal tidak boleh lebih dari hari ini.')
    ->required('amount',           'Jumlah wajib diisi.')
    ->numeric('amount',            'Jumlah harus berupa angka.')
    ->min('amount', 1,             'Jumlah minimal Rp 1.')
    ->max('amount', 999999999,     'Jumlah terlalu besar.')
    ->required('type',             'Tipe transaksi wajib dipilih.')
    ->in('type', ['income', 'expense'], 'Tipe tidak valid.')
    ->required('category_id',      'Kategori wajib dipilih.')
    ->numeric('category_id',       'Kategori tidak valid.')
    ->required('payment_method',   'Metode pembayaran wajib dipilih.')
    ->in('payment_method', ['cash', 'qris', 'bca'], 'Metode pembayaran tidak valid.')
    ->maxLength('note', 500,       'Catatan maksimal 500 karakter.');

// Self-reward hanya boleh ada pada transaksi tipe expense
if ($input['is_self_reward'] && $input['type'] !== 'expense') {
    $input['is_self_reward'] = 0;
}

if ($validator->fails()) {
    respond(false, 'Data tidak valid.', ['errors' => $validator->errors()], 422);
}

// ── 5. Simpan ke Database ────────────────────────────────────
try {
    $finance = new Finance();
    $new_id  = $finance->addTransaction($input);

    respond(true, 'Transaksi berhasil disimpan! ✨', ['id' => $new_id]);

} catch (InvalidArgumentException $e) {
    respond(false, $e->getMessage(), [], 422);
} catch (Exception $e) {
    error_log('Add transaction error: ' . $e->getMessage());
    respond(false, 'Terjadi kesalahan server. Silakan coba lagi.', [], 500);
}
