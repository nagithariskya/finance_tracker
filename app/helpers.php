<?php
// ============================================================
// app/helpers.php
// Fungsi-fungsi utilitas kecil yang dipakai di seluruh project
// ============================================================

// Pastikan session sudah dimulai sebelum pakai helper ini
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// CSRF TOKEN
// ============================================================

/**
 * Generate CSRF token baru dan simpan di session.
 * Panggil sekali di awal load halaman yang punya form.
 */
function csrf_generate(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Cetak hidden input CSRF untuk dimasukkan dalam form.
 * Penggunaan: <?= csrf_field() ?>
 */
function csrf_field(): string
{
    $token = csrf_generate();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Validasi CSRF token dari POST data.
 * Return false jika token tidak cocok atau tidak ada.
 */
function csrf_verify(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// ============================================================
// FLASH MESSAGES
// ============================================================

/**
 * Set flash message ke session (dipakai di handler setelah redirect).
 *
 * @param string $type    'success' | 'error' | 'warning' | 'info'
 * @param string $message Pesan yang ditampilkan
 */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Ambil dan hapus flash message dari session.
 * Return null jika tidak ada.
 */
function flash_get(): ?array
{
    if (!isset($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Render HTML untuk flash message.
 * Taruh di bagian atas halaman, setelah <body>.
 *
 * Contoh penggunaan di PHP view:
 *   <?= flash_render() ?>
 */
function flash_render(): string
{
    $flash = flash_get();
    if (!$flash) return '';

    $styles = [
        'success' => ['bg' => '#EEF5EC', 'border' => '#A8C5A0', 'color' => '#2e6b28', 'icon' => '✅'],
        'error'   => ['bg' => '#FEF0F4', 'border' => '#F4B8C8', 'color' => '#C82060', 'icon' => '❌'],
        'warning' => ['bg' => '#FEF9EC', 'border' => '#E8C870', 'color' => '#8a6a00', 'icon' => '⚠️'],
        'info'    => ['bg' => '#EAF1FB', 'border' => '#89B4E8', 'color' => '#185FA5', 'icon' => 'ℹ️'],
    ];

    $s    = $styles[$flash['type']] ?? $styles['info'];
    $msg  = htmlspecialchars($flash['message']);

    return <<<HTML
    <div id="flash-msg" style="
        position:fixed; bottom:24px; right:24px; z-index:999;
        background:{$s['bg']}; color:{$s['color']};
        border:1px solid {$s['border']};
        padding:12px 18px; border-radius:12px;
        font-size:13px; font-weight:500; font-family:'DM Sans',sans-serif;
        box-shadow:0 4px 16px rgba(0,0,0,.08);
        display:flex; align-items:center; gap:8px;
        animation:slideUp .3s ease;
    ">
        <span>{$s['icon']}</span>
        <span>{$msg}</span>
        <button onclick="document.getElementById('flash-msg').remove()"
                style="margin-left:8px;background:transparent;border:none;cursor:pointer;
                       font-size:14px;color:{$s['color']};opacity:.6;padding:0 2px;">✕</button>
    </div>
    <style>
        @keyframes slideUp { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:translateY(0)} }
    </style>
    HTML;
}

// ============================================================
// FORMAT HELPERS
// ============================================================

/** Format angka ke Rupiah: Rp 1.500.000 */
function rupiah(float $n): string
{
    return 'Rp ' . number_format($n, 0, ',', '.');
}

/** Nama bulan Indonesia */
function nama_bulan(int $m): string
{
    $list = ['','Januari','Februari','Maret','April','Mei','Juni',
             'Juli','Agustus','September','Oktober','November','Desember'];
    return $list[$m] ?? '';
}

/** Escape HTML untuk output aman */
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
