<?php
// ============================================================
// handlers/delete_transaction.php
// Handler POST untuk menghapus satu transaksi
// ============================================================

require_once __DIR__ . '/../config/database.php';

// Hanya terima POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$id       = isset($_POST['id'])       ? (int) $_POST['id']       : 0;
$redirect = isset($_POST['redirect']) ? $_POST['redirect']        : '../views/transactions.php';

if ($id <= 0) {
    header('Location: ' . $redirect . '&error=invalid_id');
    exit;
}

try {
    $db   = getDB();
    $stmt = $db->prepare("DELETE FROM transactions WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        // Tambahkan query param untuk menampilkan toast notifikasi
        $separator = str_contains($redirect, '?') ? '&' : '?';
        header('Location: ' . $redirect . $separator . 'deleted=1');
    } else {
        header('Location: ' . $redirect . '&error=not_found');
    }
} catch (Exception $e) {
    error_log('Delete transaction error: ' . $e->getMessage());
    header('Location: ' . $redirect . '&error=server_error');
}

exit;
