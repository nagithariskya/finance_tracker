<?php
// ============================================================
// views/transactions.php
// Halaman History & Filter Transaksi
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Finance.php';

$finance = new Finance();

// ── Ambil nilai filter dari URL query string ─────────────────
// Contoh: transactions.php?year=2025&month=7&category_id=3&type=expense
$filters = [
    'year'        => isset($_GET['year'])        ? (int) $_GET['year']        : (int) date('Y'),
    'month'       => isset($_GET['month'])       ? (int) $_GET['month']       : (int) date('n'),
    'category_id' => isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0,
    'type'        => $_GET['type']        ?? '',
    'is_self_reward' => $_GET['is_self_reward'] ?? '',
];

// ── Pagination ───────────────────────────────────────────────
$per_page = 15;
$page     = max(1, (int) ($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

// ── Ambil data dari class Finance ────────────────────────────
$transactions = $finance->getTransactions($filters, $per_page, $offset);
$total_count  = $finance->countTransactions($filters); // lihat method baru di Finance.php
$total_pages  = (int) ceil($total_count / $per_page);

// Ambil semua kategori untuk dropdown filter
$categories   = $finance->getCategories();

// Ringkasan bulan yang dipilih (untuk stat mini di atas tabel)
$summary      = $finance->getMonthlySummary($filters['year'], $filters['month']);
$self_reward  = $finance->getSelfRewardSummary($filters['year'], $filters['month']);

// ── Helper: format rupiah ────────────────────────────────────
function formatRupiah(float $num): string {
    return 'Rp ' . number_format($num, 0, ',', '.');
}

// ── Helper: nama bulan Indonesia ────────────────────────────
function namaBulan(int $m): string {
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    return $bulan[$m] ?? '';
}

// ── Helper: bangun URL filter (pertahankan filter lain) ──────
function filterUrl(array $overrides = []): string {
    global $filters;
    $params = array_merge(array_filter($filters, fn($v) => $v !== '' && $v !== 0), $overrides);
    return '?' . http_build_query($params);
}

// ── Badge warna metode pembayaran ────────────────────────────
function methodBadge(string $method): string {
    $map = [
        'cash' => ['💵', '#EEF5EC', '#2e6b28', 'Cash'],
        'qris' => ['📱', '#EAF1FB', '#1a5095', 'QRIS'],
        'bca'  => ['🏦', '#FEF0F4', '#a0204a', 'BCA'],
    ];
    [$icon, $bg, $color, $label] = $map[$method] ?? ['💳', '#f5f5f5', '#555', $method];
    return "<span style='background:{$bg};color:{$color};font-size:11px;padding:2px 8px;border-radius:99px;font-weight:500;'>{$icon} {$label}</span>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi 🌸 — Finance Tracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sage:  { DEFAULT: '#A8C5A0', light: '#C8DFC4', dark: '#7EA876', faint: '#EEF5EC' },
                        blush: { DEFAULT: '#F4B8C8', light: '#FAD6E2', dark: '#E8829E', faint: '#FEF0F4' },
                        cream: { DEFAULT: '#FAF7F4', warm: '#F5EFE8' },
                    },
                    fontFamily: {
                        serif: ['Cormorant Garamond', 'Georgia', 'serif'],
                        sans:  ['DM Sans', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <style>
        :root { --sage: #A8C5A0; --blush: #F4B8C8; --cream: #FAF7F4; --text-main: #4A4040; --text-muted: #9B8E8E; }
        body { background-color: var(--cream); color: var(--text-main); font-family: 'DM Sans', sans-serif; }
        body::before { content:''; position:fixed; inset:0; z-index:0; background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.75' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.03'/%3E%3C/svg%3E"); pointer-events:none; }
        .card { background:rgba(255,255,255,0.80); backdrop-filter:blur(12px); border:1px solid rgba(168,197,160,0.22); border-radius:1.5rem; box-shadow:0 4px 24px rgba(168,197,160,0.08); }
        .nav-link { display:flex; align-items:center; gap:.75rem; padding:.625rem 1rem; border-radius:.875rem; font-size:.875rem; font-weight:500; color:var(--text-muted); transition:all .2s; cursor:pointer; }
        .nav-link:hover, .nav-link.active { background:rgba(168,197,160,.18); color:#5A8A54; }
        .nav-link.active { font-weight:600; }
        .form-input { width:100%; padding:.5rem .875rem; border:1.5px solid rgba(168,197,160,.4); border-radius:.75rem; background:rgba(255,255,255,.85); font-family:'DM Sans',sans-serif; font-size:.8125rem; color:var(--text-main); outline:none; transition:border-color .2s, box-shadow .2s; }
        .form-input:focus { border-color:var(--sage); box-shadow:0 0 0 3px rgba(168,197,160,.2); }
        .btn-sage { background:linear-gradient(135deg,var(--sage),#7EA876); color:#fff; border-radius:.875rem; box-shadow:0 4px 14px rgba(168,197,160,.4); transition:all .25s; border:none; cursor:pointer; }
        .btn-sage:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(168,197,160,.5); }
        .btn-ghost { background:transparent; border:1.5px solid rgba(168,197,160,.4); border-radius:.875rem; color:var(--text-muted); cursor:pointer; transition:all .2s; }
        .btn-ghost:hover { background:rgba(168,197,160,.1); }
        .tbl-row { transition:background .15s; }
        .tbl-row:hover { background:rgba(168,197,160,.07); }
        .badge-income  { background:#EEF5EC; color:#3a6b38; font-size:11px; padding:2px 8px; border-radius:99px; font-weight:500; }
        .badge-expense { background:#FEF0F4; color:#C85080; font-size:11px; padding:2px 8px; border-radius:99px; font-weight:500; }
        .badge-reward  { background:#FDE8F0; color:#C82060; font-size:10px; padding:1px 7px; border-radius:99px; font-weight:500; }
        .page-btn { width:32px; height:32px; border-radius:.625rem; display:flex; align-items:center; justify-content:center; font-size:.8125rem; cursor:pointer; transition:all .2s; border:1px solid rgba(168,197,160,.3); color:var(--text-muted); background:transparent; }
        .page-btn:hover { background:rgba(168,197,160,.15); }
        .page-btn.active { background:var(--sage); color:#fff; border-color:var(--sage); font-weight:600; }
        .page-btn.disabled { opacity:.4; pointer-events:none; }
        .delete-btn { opacity:0; transition:opacity .2s; background:rgba(244,184,200,.2); border:none; border-radius:.5rem; width:28px; height:28px; display:flex; align-items:center; justify-content:center; cursor:pointer; color:#C85080; }
        .tbl-row:hover .delete-btn { opacity:1; }
        @keyframes fadeUp { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        .fade-up { animation:fadeUp .4s ease forwards; }
        .d1{animation-delay:.05s;opacity:0} .d2{animation-delay:.1s;opacity:0} .d3{animation-delay:.15s;opacity:0}
        ::-webkit-scrollbar{width:5px} ::-webkit-scrollbar-thumb{background:rgba(168,197,160,.4);border-radius:99px}

        /* ── Confirm delete overlay ── */
        #confirm-overlay { position:fixed; inset:0; z-index:50; background:rgba(74,64,64,.35); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; opacity:0; pointer-events:none; transition:opacity .25s; }
        #confirm-overlay.open { opacity:1; pointer-events:all; }
        #confirm-box { background:#FAF7F4; border-radius:1.5rem; box-shadow:0 20px 60px rgba(0,0,0,.12); width:90%; max-width:360px; padding:1.5rem; transform:scale(.96); transition:transform .25s; }
        #confirm-overlay.open #confirm-box { transform:scale(1); }
    </style>
</head>
<body class="min-h-screen relative overflow-x-hidden">

<div class="relative z-10 flex h-screen overflow-hidden">

    <!-- ── SIDEBAR ──────────────────────────────────────────── -->
    <aside class="w-60 flex-shrink-0 flex flex-col p-5 border-r border-sage/20 bg-cream/80 backdrop-blur-sm">
        <div class="mb-8">
            <h1 class="font-serif text-2xl font-semibold text-sage-dark leading-tight">
                Keuanganku<br>
                <span class="text-blush-dark text-lg font-normal italic">🌸 Finance Tracker</span>
            </h1>
        </div>
        <nav class="flex flex-col gap-1">
            <a href="dashboard.php" class="nav-link"><span class="text-lg">🏠</span> Dashboard</a>
            <div class="nav-link active"><span class="text-lg">📋</span> Transaksi</div>
            <a href="analytics.php" class="nav-link"><span class="text-lg">📊</span> Analitik</a>
            <a href="self_reward.php" class="nav-link"><span class="text-lg">🎀</span> Self-Reward</a>
        </nav>
        <div class="mt-auto">
            <div class="flex items-center gap-3 p-3 rounded-2xl bg-sage-faint">
                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-sage to-blush flex items-center justify-center text-white text-sm font-bold">A</div>
                <div>
                    <p class="text-xs font-medium">Finance Tracker</p>
                    <p class="text-xs text-text-muted"><?= namaBulan($filters['month']) . ' ' . $filters['year'] ?></p>
                </div>
            </div>
        </div>
    </aside>

    <!-- ── MAIN ─────────────────────────────────────────────── -->
    <main class="flex-1 overflow-y-auto p-6 lg:p-8">

        <!-- Header -->
        <div class="flex items-center justify-between mb-6 fade-up">
            <div>
                <h2 class="font-serif text-3xl font-semibold">Riwayat Transaksi</h2>
                <p class="text-sm text-text-muted mt-1">
                    <?= namaBulan($filters['month']) . ' ' . $filters['year'] ?>
                    &mdash; <?= $total_count ?> transaksi ditemukan
                </p>
            </div>
            <!-- Tombol Tambah -->
            <a href="dashboard.php#add" class="btn-sage px-5 py-2.5 text-sm font-medium flex items-center gap-2 no-underline">
                <span>+</span> Tambah Transaksi
            </a>
        </div>

        <!-- ── MINI SUMMARY CARDS ──────────────────────────── -->
        <div class="grid grid-cols-4 gap-4 mb-6 fade-up d1">

            <div class="card p-4" style="background:linear-gradient(135deg,#A8C5A0,#7EA876);border:none;">
                <p class="text-xs text-white/80 mb-1">Saldo Bulan Ini</p>
                <p class="font-serif text-xl font-semibold text-white">
                    <?= formatRupiah($summary['total_balance']) ?>
                </p>
            </div>

            <div class="card p-4" style="background:linear-gradient(135deg,#C8E6C4,#A8D4A0);border:none;">
                <p class="text-xs mb-1" style="color:#3a5c38;opacity:.8">💚 Pemasukan</p>
                <p class="font-serif text-xl font-semibold" style="color:#2e6b28;">
                    <?= formatRupiah($summary['total_income']) ?>
                </p>
            </div>

            <div class="card p-4" style="background:linear-gradient(135deg,#FAD6E2,#F4B8C8);border:none;">
                <p class="text-xs mb-1" style="color:#7a2a40;opacity:.8">🌸 Pengeluaran</p>
                <p class="font-serif text-xl font-semibold" style="color:#7a2a40;">
                    <?= formatRupiah($summary['total_expense']) ?>
                </p>
            </div>

            <div class="card p-4" style="background:linear-gradient(135deg,#FDE8F0,#F9C8DA);border:none;">
                <p class="text-xs mb-1" style="color:#8a1a40;opacity:.8">🎀 Self-Reward</p>
                <p class="font-serif text-xl font-semibold" style="color:#8a1a40;">
                    <?= formatRupiah($self_reward['self_reward_total']) ?>
                </p>
                <p class="text-xs mt-1" style="color:#8a1a40;opacity:.7">
                    <?= $self_reward['percentage_of_expense'] ?>% dari pengeluaran
                </p>
            </div>
        </div>

        <!-- ── FILTER BAR ──────────────────────────────────── -->
        <div class="card p-4 mb-5 fade-up d2">
            <form method="GET" action="" class="flex flex-wrap gap-3 items-end">

                <!-- Tahun -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs text-text-muted font-medium">Tahun</label>
                    <select name="year" class="form-input" style="width:100px">
                        <?php for ($y = date('Y'); $y >= 2023; $y--): ?>
                            <option value="<?= $y ?>" <?= $filters['year'] == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <!-- Bulan -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs text-text-muted font-medium">Bulan</label>
                    <select name="month" class="form-input" style="width:130px">
                        <option value="">Semua Bulan</option>
                        <?php
                        $months = ['Januari','Februari','Maret','April','Mei','Juni',
                                   'Juli','Agustus','September','Oktober','November','Desember'];
                        foreach ($months as $i => $m):
                        ?>
                            <option value="<?= $i+1 ?>" <?= $filters['month'] == $i+1 ? 'selected' : '' ?>>
                                <?= $m ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Tipe -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs text-text-muted font-medium">Tipe</label>
                    <select name="type" class="form-input" style="width:130px">
                        <option value="">Semua Tipe</option>
                        <option value="income"  <?= $filters['type'] === 'income'  ? 'selected' : '' ?>>💚 Pemasukan</option>
                        <option value="expense" <?= $filters['type'] === 'expense' ? 'selected' : '' ?>>🌸 Pengeluaran</option>
                    </select>
                </div>

                <!-- Kategori -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs text-text-muted font-medium">Kategori</label>
                    <select name="category_id" class="form-input" style="width:180px">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $filters['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['icon'] . ' ' . $cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Self-Reward -->
                <div class="flex flex-col gap-1">
                    <label class="text-xs text-text-muted font-medium">Self-Reward</label>
                    <select name="is_self_reward" class="form-input" style="width:150px">
                        <option value="">Semua</option>
                        <option value="1" <?= $filters['is_self_reward'] === '1' ? 'selected' : '' ?>>🎀 Hanya Reward</option>
                        <option value="0" <?= $filters['is_self_reward'] === '0' ? 'selected' : '' ?>>Bukan Reward</option>
                    </select>
                </div>

                <!-- Tombol -->
                <div class="flex gap-2 items-end">
                    <button type="submit" class="btn-sage px-4 py-2 text-sm font-medium">
                        Filter
                    </button>
                    <a href="transactions.php" class="btn-ghost px-4 py-2 text-sm">
                        Reset
                    </a>
                </div>

            </form>
        </div>

        <!-- ── TABEL TRANSAKSI ─────────────────────────────── -->
        <div class="card overflow-hidden fade-up d3">

            <!-- Toolbar atas tabel -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-sage/15">
                <p class="text-sm font-medium">
                    Menampilkan
                    <span class="text-sage-dark font-semibold"><?= count($transactions) ?></span>
                    dari
                    <span class="text-sage-dark font-semibold"><?= $total_count ?></span>
                    transaksi
                </p>
                <!-- Export CSV (opsional — bisa dikembangkan) -->
                <a href="handlers/export_csv.php<?= filterUrl() ?>" class="btn-ghost text-xs px-3 py-1.5 flex items-center gap-1.5 no-underline">
                    📥 Export CSV
                </a>
            </div>

            <?php if (empty($transactions)): ?>
            <!-- Empty State -->
            <div class="flex flex-col items-center justify-center py-20 text-center">
                <p class="text-5xl mb-4">🌸</p>
                <p class="font-serif text-xl text-text-main mb-2">Belum ada transaksi</p>
                <p class="text-sm text-text-muted">Tidak ada data yang cocok dengan filter yang dipilih.</p>
                <a href="transactions.php" class="mt-4 btn-ghost text-sm px-4 py-2 no-underline">Reset Filter</a>
            </div>

            <?php else: ?>
            <!-- Tabel -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-sage/15">
                            <th class="text-left text-xs font-medium text-text-muted px-6 py-3 w-10">#</th>
                            <th class="text-left text-xs font-medium text-text-muted px-4 py-3">Tanggal</th>
                            <th class="text-left text-xs font-medium text-text-muted px-4 py-3">Keterangan</th>
                            <th class="text-left text-xs font-medium text-text-muted px-4 py-3">Kategori</th>
                            <th class="text-left text-xs font-medium text-text-muted px-4 py-3">Metode</th>
                            <th class="text-right text-xs font-medium text-text-muted px-4 py-3">Jumlah</th>
                            <th class="text-center text-xs font-medium text-text-muted px-4 py-3">Tipe</th>
                            <th class="px-4 py-3 w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $row_num = $offset + 1;
                        foreach ($transactions as $tx):
                            $is_income = $tx['type'] === 'income';
                            $amount_str = ($is_income ? '+' : '−') . formatRupiah($tx['amount']);
                            $amount_color = $is_income ? '#2e6b28' : '#C85080';
                            $date_fmt = date('d M Y', strtotime($tx['transaction_date']));
                        ?>
                        <tr class="tbl-row border-b border-sage/10 group">

                            <!-- No. -->
                            <td class="px-6 py-3.5 text-xs text-text-muted"><?= $row_num++ ?></td>

                            <!-- Tanggal -->
                            <td class="px-4 py-3.5">
                                <span class="text-sm text-text-main"><?= $date_fmt ?></span>
                            </td>

                            <!-- Keterangan -->
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="text-lg"><?= $tx['category_icon'] ?></span>
                                    <div>
                                        <p class="text-sm font-medium text-text-main">
                                            <?= htmlspecialchars($tx['note'] ?: $tx['category_name']) ?>
                                        </p>
                                        <?php if ($tx['is_self_reward']): ?>
                                        <span class="badge-reward">Self-Reward 🎀</span>
                                        <?php endif; ?>
                                        <?php if ($tx['note'] && $tx['note'] !== $tx['category_name']): ?>
                                        <p class="text-xs text-text-muted"><?= htmlspecialchars($tx['category_name']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>

                            <!-- Kategori -->
                            <td class="px-4 py-3.5">
                                <span style="background:<?= htmlspecialchars($tx['category_color']) ?>22;color:<?= htmlspecialchars($tx['category_color']) ?>;font-size:11px;padding:3px 9px;border-radius:99px;font-weight:500;">
                                    <?= htmlspecialchars($tx['category_name']) ?>
                                </span>
                            </td>

                            <!-- Metode -->
                            <td class="px-4 py-3.5">
                                <?= methodBadge($tx['payment_method']) ?>
                            </td>

                            <!-- Jumlah -->
                            <td class="px-4 py-3.5 text-right">
                                <span class="font-semibold text-sm" style="color:<?= $amount_color ?>">
                                    <?= $amount_str ?>
                                </span>
                            </td>

                            <!-- Tipe Badge -->
                            <td class="px-4 py-3.5 text-center">
                                <span class="<?= $is_income ? 'badge-income' : 'badge-expense' ?>">
                                    <?= $is_income ? 'Masuk' : 'Keluar' ?>
                                </span>
                            </td>

                            <!-- Delete Button -->
                            <td class="px-4 py-3.5 text-center">
                                <button class="delete-btn"
                                        onclick="confirmDelete(<?= $tx['id'] ?>, '<?= htmlspecialchars(addslashes($tx['note'] ?: $tx['category_name'])) ?>')"
                                        title="Hapus transaksi">
                                    ✕
                                </button>
                            </td>

                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- ── PAGINATION ─────────────────────────────── -->
            <?php if ($total_pages > 1): ?>
            <div class="flex items-center justify-between px-6 py-4 border-t border-sage/15">
                <p class="text-xs text-text-muted">
                    Halaman <?= $page ?> dari <?= $total_pages ?>
                </p>
                <div class="flex items-center gap-1.5">

                    <!-- Prev -->
                    <a href="<?= filterUrl(['page' => $page - 1]) ?>"
                       class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">
                        ‹
                    </a>

                    <!-- Page numbers (tampilkan max 5 halaman) -->
                    <?php
                    $start_p = max(1, $page - 2);
                    $end_p   = min($total_pages, $start_p + 4);
                    if ($start_p > 1): ?>
                        <a href="<?= filterUrl(['page' => 1]) ?>" class="page-btn">1</a>
                        <?php if ($start_p > 2): ?><span class="text-text-muted text-sm px-1">…</span><?php endif; ?>
                    <?php endif; ?>

                    <?php for ($p = $start_p; $p <= $end_p; $p++): ?>
                        <a href="<?= filterUrl(['page' => $p]) ?>"
                           class="page-btn <?= $p === $page ? 'active' : '' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($end_p < $total_pages): ?>
                        <?php if ($end_p < $total_pages - 1): ?><span class="text-text-muted text-sm px-1">…</span><?php endif; ?>
                        <a href="<?= filterUrl(['page' => $total_pages]) ?>" class="page-btn"><?= $total_pages ?></a>
                    <?php endif; ?>

                    <!-- Next -->
                    <a href="<?= filterUrl(['page' => $page + 1]) ?>"
                       class="page-btn <?= $page >= $total_pages ? 'disabled' : '' ?>">
                        ›
                    </a>

                </div>
            </div>
            <?php endif; ?>

            <?php endif; // end empty check ?>
        </div>
        <!-- END TABEL -->

    </main>
</div>

<!-- ── CONFIRM DELETE MODAL ─────────────────────────────────── -->
<div id="confirm-overlay" onclick="cancelDelete(event)">
    <div id="confirm-box">
        <p class="font-serif text-xl font-semibold text-text-main mb-2">Hapus Transaksi?</p>
        <p class="text-sm text-text-muted mb-5">
            Transaksi "<span id="confirm-name" class="font-medium text-text-main"></span>" akan dihapus permanen dan tidak bisa dikembalikan.
        </p>
        <div class="flex gap-3">
            <button onclick="cancelDelete()" class="btn-ghost flex-1 py-2.5 text-sm font-medium">
                Batal
            </button>
            <!-- Form DELETE — POST ke handler PHP -->
            <form id="delete-form" method="POST" action="handlers/delete_transaction.php" class="flex-1">
                <input type="hidden" name="id" id="delete-id">
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                <button type="submit" style="width:100%;background:linear-gradient(135deg,#F4B8C8,#E8829E);color:white;border:none;border-radius:.875rem;padding:.625rem 0;font-size:.875rem;font-weight:500;cursor:pointer;">
                    Hapus
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// ── Confirm Delete ──────────────────────────────────────────
function confirmDelete(id, name) {
    document.getElementById('delete-id').value   = id;
    document.getElementById('confirm-name').textContent = name;
    document.getElementById('confirm-overlay').classList.add('open');
}
function cancelDelete(e) {
    if (e && e.target !== document.getElementById('confirm-overlay')) return;
    document.getElementById('confirm-overlay').classList.remove('open');
}

// ── Flash message setelah delete ────────────────────────────
const params = new URLSearchParams(window.location.search);
if (params.get('deleted') === '1') {
    const toast = document.createElement('div');
    toast.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:99;background:#EEF5EC;color:#2e6b28;border:1px solid rgba(168,197,160,.5);padding:12px 20px;border-radius:12px;font-size:13px;font-weight:500;box-shadow:0 4px 16px rgba(0,0,0,.08);animation:fadeUp .3s ease';
    toast.textContent = '✅ Transaksi berhasil dihapus!';
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
    // Hapus query param dari URL biar tidak muncul terus
    history.replaceState({}, '', window.location.pathname + '?' + [...params.entries()].filter(([k]) => k !== 'deleted').map(([k,v]) => `${k}=${v}`).join('&'));
}
</script>
</body>
</html>
