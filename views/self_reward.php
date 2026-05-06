<?php
// ============================================================
// views/self_reward.php
// Halaman Analitik Self-Reward — untuk riset perilaku keuangan
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Finance.php';

$finance = new Finance();
$db      = getDB();

// ── Tahun yang sedang dilihat (default: tahun ini) ───────────
$year = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');

// ============================================================
// QUERY 1: Tren bulanan Self-Reward vs Total Pengeluaran
// Untuk: Line Chart perbandingan 12 bulan
// ============================================================
$stmt = $db->prepare("
    SELECT
        MONTH(transaction_date)                                        AS month_num,
        SUM(amount)                                                    AS total_expense,
        SUM(CASE WHEN is_self_reward = 1 THEN amount ELSE 0 END)      AS reward_total,
        COUNT(CASE WHEN is_self_reward = 1 THEN 1 END)                 AS reward_count,
        ROUND(
            SUM(CASE WHEN is_self_reward = 1 THEN amount ELSE 0 END)
            * 100.0 / NULLIF(SUM(amount), 0)
        , 1)                                                           AS reward_pct
    FROM transactions
    WHERE type = 'expense'
      AND YEAR(transaction_date) = :year
    GROUP BY MONTH(transaction_date)
    ORDER BY month_num
");
$stmt->execute([':year' => $year]);
$monthly_raw = $stmt->fetchAll();

// Isi 12 bulan — bulan tanpa data diisi 0
$monthly = [];
$monthly_map = array_column($monthly_raw, null, 'month_num');
for ($m = 1; $m <= 12; $m++) {
    $monthly[$m] = $monthly_map[$m] ?? [
        'month_num'    => $m,
        'total_expense'=> 0,
        'reward_total' => 0,
        'reward_count' => 0,
        'reward_pct'   => 0,
    ];
}

// ============================================================
// QUERY 2: Self-Reward per Kategori (untuk Pie/Bar chart)
// ============================================================
$stmt = $db->prepare("
    SELECT
        c.name          AS category_name,
        c.icon,
        c.color,
        COUNT(*)        AS tx_count,
        SUM(t.amount)   AS total
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.type = 'expense'
      AND t.is_self_reward = 1
      AND YEAR(t.transaction_date) = :year
    GROUP BY c.id, c.name, c.icon, c.color
    ORDER BY total DESC
    LIMIT 8
");
$stmt->execute([':year' => $year]);
$by_category = $stmt->fetchAll();

// ============================================================
// QUERY 3: Self-Reward per Metode Pembayaran
// ============================================================
$stmt = $db->prepare("
    SELECT
        payment_method,
        COUNT(*)      AS tx_count,
        SUM(amount)   AS total
    FROM transactions
    WHERE type = 'expense'
      AND is_self_reward = 1
      AND YEAR(transaction_date) = :year
    GROUP BY payment_method
    ORDER BY total DESC
");
$stmt->execute([':year' => $year]);
$by_method = $stmt->fetchAll();

// ============================================================
// QUERY 4: Ringkasan tahunan Self-Reward
// ============================================================
$stmt = $db->prepare("
    SELECT
        COUNT(*)                                                       AS total_count,
        COALESCE(SUM(amount), 0)                                       AS total_amount,
        COALESCE(AVG(amount), 0)                                       AS avg_amount,
        COALESCE(MAX(amount), 0)                                       AS max_amount,
        ROUND(
            SUM(amount) * 100.0 /
            NULLIF((SELECT SUM(amount) FROM transactions
                    WHERE type='expense' AND YEAR(transaction_date)=:year2), 0)
        , 1)                                                           AS yearly_pct
    FROM transactions
    WHERE type = 'expense'
      AND is_self_reward = 1
      AND YEAR(transaction_date) = :year
");
$stmt->execute([':year' => $year, ':year2' => $year]);
$yearly = $stmt->fetch();

// ============================================================
// QUERY 5: Hari dalam seminggu (pola kapan self-reward terjadi)
// ============================================================
$stmt = $db->prepare("
    SELECT
        DAYOFWEEK(transaction_date) AS dow,   -- 1=Minggu, 2=Senin, ...
        COUNT(*)        AS tx_count,
        SUM(amount)     AS total
    FROM transactions
    WHERE type = 'expense'
      AND is_self_reward = 1
      AND YEAR(transaction_date) = :year
    GROUP BY DAYOFWEEK(transaction_date)
    ORDER BY dow
");
$stmt->execute([':year' => $year]);
$by_dow_raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR | PDO::FETCH_UNIQUE);
// PDO tidak mendukung FETCH_UNIQUE + FETCH_KEY_PAIR bersamaan, query ulang:
$stmt->execute([':year' => $year]);
$by_dow_rows = $stmt->fetchAll();
$by_dow = array_fill(1, 7, ['tx_count' => 0, 'total' => 0]);
foreach ($by_dow_rows as $row) { $by_dow[$row['dow']] = $row; }

// ── Helper functions ─────────────────────────────────────────
function formatRupiah(float $n): string {
    return 'Rp ' . number_format($n, 0, ',', '.');
}
function namaBulan(int $m): string {
    return ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][$m] ?? '';
}

// Siapkan data JSON untuk Chart.js
$chart_monthly_labels  = array_map(fn($m) => namaBulan($m), range(1, 12));
$chart_monthly_expense = array_map(fn($d) => (float)$d['total_expense'], $monthly);
$chart_monthly_reward  = array_map(fn($d) => (float)$d['reward_total'],  $monthly);
$chart_monthly_pct     = array_map(fn($d) => (float)$d['reward_pct'],    $monthly);

$chart_cat_labels = array_map(fn($r) => $r['icon'].' '.$r['category_name'], $by_category);
$chart_cat_data   = array_map(fn($r) => (float)$r['total'],                 $by_category);
$chart_cat_colors = array_map(fn($r) => $r['color'],                        $by_category);

$dow_names  = [1=>'Min',2=>'Sen',3=>'Sel',4=>'Rab',5=>'Kam',6=>'Jum',7=>'Sab'];
$chart_dow_labels = array_values(array_map(fn($i) => $dow_names[$i], range(1,7)));
$chart_dow_data   = array_values(array_map(fn($i) => (float)$by_dow[$i]['tx_count'], range(1,7)));

// Temukan hari paling sering
$max_dow_count = max(array_column($by_dow, 'tx_count') ?: [0]);
$peak_dow = 1;
foreach ($by_dow as $d => $row) {
    if ($row['tx_count'] == $max_dow_count && $max_dow_count > 0) { $peak_dow = $d; break; }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Self-Reward Analytics 🎀 — Finance Tracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sage:  { DEFAULT:'#A8C5A0', light:'#C8DFC4', dark:'#7EA876', faint:'#EEF5EC' },
                        blush: { DEFAULT:'#F4B8C8', light:'#FAD6E2', dark:'#E8829E', faint:'#FEF0F4' },
                        cream: { DEFAULT:'#FAF7F4' },
                    },
                    fontFamily: {
                        serif: ['Cormorant Garamond','Georgia','serif'],
                        sans:  ['DM Sans','sans-serif'],
                    },
                }
            }
        }
    </script>
    <style>
        :root { --sage:#A8C5A0; --blush:#F4B8C8; --cream:#FAF7F4; --text-main:#4A4040; --text-muted:#9B8E8E; }
        body { background:var(--cream); color:var(--text-main); font-family:'DM Sans',sans-serif; }
        body::before { content:''; position:fixed; inset:0; z-index:0; background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.75' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.03'/%3E%3C/svg%3E"); pointer-events:none; }
        .card { background:rgba(255,255,255,.82); backdrop-filter:blur(12px); border:1px solid rgba(168,197,160,.22); border-radius:1.5rem; box-shadow:0 4px 24px rgba(168,197,160,.08); }
        .nav-link { display:flex; align-items:center; gap:.75rem; padding:.625rem 1rem; border-radius:.875rem; font-size:.875rem; font-weight:500; color:var(--text-muted); transition:all .2s; cursor:pointer; text-decoration:none; }
        .nav-link:hover, .nav-link.active { background:rgba(168,197,160,.18); color:#5A8A54; }
        .nav-link.active { font-weight:600; }

        /* Insight card */
        .insight { border-left: 3px solid var(--blush); background:rgba(244,184,200,.08); border-radius:0 1rem 1rem 0; padding:.875rem 1rem; }
        .insight.green { border-left-color:var(--sage); background:rgba(168,197,160,.08); }
        .insight.amber { border-left-color:#E8C870; background:rgba(232,200,112,.08); }

        /* Progress bar */
        .progress-track { height:8px; background:rgba(168,197,160,.2); border-radius:99px; overflow:hidden; }
        .progress-fill  { height:100%; border-radius:99px; transition:width .8s cubic-bezier(.4,0,.2,1); }

        /* Heatmap cell */
        .heat-cell { border-radius:.5rem; transition:transform .2s; cursor:default; }
        .heat-cell:hover { transform:scale(1.15); }

        @keyframes fadeUp { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        .fade-up { animation:fadeUp .45s ease forwards; }
        .d1{animation-delay:.05s;opacity:0} .d2{animation-delay:.1s;opacity:0}
        .d3{animation-delay:.15s;opacity:0} .d4{animation-delay:.2s;opacity:0}
        ::-webkit-scrollbar{width:5px} ::-webkit-scrollbar-thumb{background:rgba(168,197,160,.4);border-radius:99px}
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
            <a href="dashboard.php"   class="nav-link">          <span class="text-lg">🏠</span> Dashboard</a>
            <a href="transactions.php" class="nav-link">          <span class="text-lg">📋</span> Transaksi</a>
            <a href="analytics.php"   class="nav-link">          <span class="text-lg">📊</span> Analitik</a>
            <div class="nav-link active"><span class="text-lg">🎀</span> Self-Reward</div>
        </nav>

        <!-- Filter Tahun di sidebar -->
        <div class="mt-6 pt-5 border-t border-sage/20">
            <p class="text-xs text-text-muted font-medium mb-2">Tampilkan Tahun</p>
            <form method="GET">
                <select name="year" onchange="this.form.submit()"
                        class="w-full text-sm px-3 py-2 rounded-xl border border-sage/30 bg-white/80 outline-none focus:border-sage">
                    <?php for ($y = (int)date('Y'); $y >= 2023; $y--): ?>
                        <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </form>
        </div>

        <div class="mt-auto">
            <div class="flex items-center gap-3 p-3 rounded-2xl bg-sage-faint">
                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-sage to-blush flex items-center justify-center text-white text-sm font-bold">A</div>
                <div>
                    <p class="text-xs font-medium">Finance Tracker</p>
                    <p class="text-xs text-text-muted">Self-Reward <?= $year ?></p>
                </div>
            </div>
        </div>
    </aside>

    <!-- ── MAIN ─────────────────────────────────────────────── -->
    <main class="flex-1 overflow-y-auto p-6 lg:p-8">

        <!-- Header -->
        <div class="mb-7 fade-up">
            <div class="flex items-end justify-between">
                <div>
                    <h2 class="font-serif text-3xl font-semibold leading-tight">
                        Self-Reward Analytics
                        <span class="text-2xl">🎀</span>
                    </h2>
                    <p class="text-sm text-text-muted mt-1 font-light italic">
                        "Melacak kebiasaan memberi hadiah untuk diri sendiri — <?= $year ?>"
                    </p>
                </div>
                <!-- Chip riset -->
                <span style="background:linear-gradient(135deg,#FDE8F0,#F9C8DA);color:#8a1a40;font-size:12px;padding:6px 14px;border-radius:99px;font-weight:500;">
                    📚 Riset Akademik
                </span>
            </div>
        </div>

        <!-- ── KPI CARDS ───────────────────────────────────── -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

            <div class="card p-5 fade-up d1" style="background:linear-gradient(135deg,#F4B8C8,#E8829E);border:none;">
                <p class="text-xs text-white/80 mb-1">Total Self-Reward</p>
                <p class="font-serif text-2xl font-semibold text-white">
                    <?= formatRupiah($yearly['total_amount']) ?>
                </p>
                <p class="text-xs text-white/70 mt-2">Sepanjang <?= $year ?></p>
            </div>

            <div class="card p-5 fade-up d2">
                <p class="text-xs text-text-muted mb-1">🔢 Jumlah Transaksi</p>
                <p class="font-serif text-2xl font-semibold"><?= (int)$yearly['total_count'] ?>x</p>
                <p class="text-xs text-text-muted mt-2">Self-reward tahun ini</p>
            </div>

            <div class="card p-5 fade-up d3">
                <p class="text-xs text-text-muted mb-1">📊 Rata-rata / Transaksi</p>
                <p class="font-serif text-2xl font-semibold">
                    <?= formatRupiah($yearly['avg_amount']) ?>
                </p>
                <p class="text-xs text-text-muted mt-2">Per kejadian reward</p>
            </div>

            <div class="card p-5 fade-up d4" style="background:linear-gradient(135deg,#FDE8F0,#F9C8DA);border:none;">
                <p class="text-xs mb-1" style="color:#8a1a40;opacity:.8">📈 % dari Pengeluaran</p>
                <p class="font-serif text-2xl font-semibold" style="color:#8a1a40;">
                    <?= $yearly['yearly_pct'] ?? 0 ?>%
                </p>
                <p class="text-xs mt-2" style="color:#8a1a40;opacity:.7">Proporsi tahunan</p>
            </div>
        </div>

        <!-- ── ROW 1: LINE CHART + INSIGHT ────────────────── -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">

            <!-- LINE CHART: Tren Bulanan -->
            <div class="lg:col-span-2 card p-6 fade-up d1">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="font-serif text-lg font-semibold">Tren Bulanan <?= $year ?></h3>
                        <p class="text-xs text-text-muted">Perbandingan total pengeluaran vs self-reward</p>
                    </div>
                    <!-- Legend manual -->
                    <div class="flex gap-4 text-xs text-text-muted">
                        <span class="flex items-center gap-1.5">
                            <span class="w-3 h-3 rounded-full inline-block" style="background:#F4B8C8"></span>Self-Reward
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="w-3 h-3 rounded-full inline-block" style="background:#A8C5A0"></span>Total Pengeluaran
                        </span>
                    </div>
                </div>
                <div style="height:220px;">
                    <canvas id="lineChart"></canvas>
                </div>
            </div>

            <!-- INSIGHT PANEL -->
            <div class="card p-5 flex flex-col gap-3 fade-up d2">
                <h3 class="font-serif text-lg font-semibold">💡 Insight Riset</h3>

                <?php
                // Hitung bulan paling banyak reward
                $max_reward_month = 1;
                $max_reward_val   = 0;
                foreach ($monthly as $m => $d) {
                    if ((float)$d['reward_total'] > $max_reward_val) {
                        $max_reward_val   = (float)$d['reward_total'];
                        $max_reward_month = $m;
                    }
                }
                $months_full = ['','Januari','Februari','Maret','April','Mei','Juni',
                                'Juli','Agustus','September','Oktober','November','Desember'];
                $top_cat_name = $by_category[0]['icon'] . ' ' . $by_category[0]['category_name'] ?? '—';
                $avg_pct = $yearly['yearly_pct'] ?? 0;
                ?>

                <div class="insight">
                    <p class="text-xs font-medium mb-0.5" style="color:#C82060">Bulan Paling Boros</p>
                    <p class="text-sm font-semibold text-text-main">
                        <?= $months_full[$max_reward_month] ?> <?= $year ?>
                    </p>
                    <p class="text-xs text-text-muted"><?= formatRupiah($max_reward_val) ?> self-reward</p>
                </div>

                <?php if (!empty($by_category)): ?>
                <div class="insight">
                    <p class="text-xs font-medium mb-0.5" style="color:#C82060">Kategori Terfavorit</p>
                    <p class="text-sm font-semibold text-text-main"><?= $top_cat_name ?></p>
                    <p class="text-xs text-text-muted"><?= formatRupiah($by_category[0]['total']) ?> total</p>
                </div>
                <?php endif; ?>

                <div class="insight <?= $avg_pct <= 20 ? 'green' : ($avg_pct <= 35 ? 'amber' : '') ?>">
                    <p class="text-xs font-medium mb-0.5" style="color:<?= $avg_pct <= 20 ? '#3a6b28' : ($avg_pct <= 35 ? '#8a6a00' : '#C82060') ?>">
                        <?= $avg_pct <= 20 ? '✅ Terkendali' : ($avg_pct <= 35 ? '⚠️ Perlu Perhatian' : '🔴 Tinggi') ?>
                    </p>
                    <p class="text-sm font-semibold text-text-main"><?= $avg_pct ?>% dari pengeluaran</p>
                    <p class="text-xs text-text-muted">
                        <?= $avg_pct <= 20
                            ? 'Proporsi self-reward masih sehat.'
                            : ($avg_pct <= 35
                                ? 'Mulai pertimbangkan batasan anggaran.'
                                : 'Self-reward mendominasi pengeluaran.') ?>
                    </p>
                </div>

                <div class="insight green">
                    <p class="text-xs font-medium mb-0.5" style="color:#3a6b28">📅 Hari Tersering</p>
                    <p class="text-sm font-semibold text-text-main">
                        <?= ['','Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'][$peak_dow] ?>
                    </p>
                    <p class="text-xs text-text-muted"><?= $by_dow[$peak_dow]['tx_count'] ?> kali terjadi</p>
                </div>
            </div>
        </div>

        <!-- ── ROW 2: KATEGORI + METODE + DAY CHART ──────── -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">

            <!-- PIE: Kategori -->
            <div class="card p-5 fade-up d1">
                <h3 class="font-serif text-lg font-semibold mb-4">Kategori Self-Reward</h3>
                <div style="height:170px;display:flex;align-items:center;justify-content:center;">
                    <canvas id="catPieChart"></canvas>
                </div>
                <div id="cat-legend" class="mt-3 flex flex-col gap-1.5"></div>
            </div>

            <!-- BAR: Hari dalam Seminggu -->
            <div class="card p-5 fade-up d2">
                <h3 class="font-serif text-lg font-semibold mb-1">Pola Hari</h3>
                <p class="text-xs text-text-muted mb-4">Kapan self-reward paling sering terjadi</p>
                <div style="height:180px;">
                    <canvas id="dowChart"></canvas>
                </div>
            </div>

            <!-- Metode Pembayaran -->
            <div class="card p-5 fade-up d3">
                <h3 class="font-serif text-lg font-semibold mb-4">Metode Bayar</h3>
                <?php
                $method_labels = ['cash'=>'💵 Cash','qris'=>'📱 QRIS','bca'=>'🏦 BCA'];
                $total_reward_all = array_sum(array_column($by_method, 'total')) ?: 1;
                foreach ($by_method as $bm):
                    $pct   = round($bm['total'] / $total_reward_all * 100);
                    $label = $method_labels[$bm['payment_method']] ?? $bm['payment_method'];
                    $color = match($bm['payment_method']) { 'cash'=>'#A8C5A0','qris'=>'#89B4E8','bca'=>'#F4B8C8', default=>'#ccc' };
                ?>
                <div class="mb-4">
                    <div class="flex justify-between items-center mb-1.5">
                        <span class="text-sm font-medium"><?= $label ?></span>
                        <span class="text-sm text-text-muted"><?= $pct ?>% · <?= formatRupiah($bm['total']) ?></span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $color ?>"></div>
                    </div>
                    <p class="text-xs text-text-muted mt-1"><?= $bm['tx_count'] ?> transaksi</p>
                </div>
                <?php endforeach; ?>

                <?php if (empty($by_method)): ?>
                <p class="text-sm text-text-muted text-center py-8">Belum ada data 🌸</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── ROW 3: PERSENTASE PER BULAN ────────────────── -->
        <div class="card p-6 mb-5 fade-up d2">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="font-serif text-lg font-semibold">Proporsi Self-Reward Tiap Bulan</h3>
                    <p class="text-xs text-text-muted">Persentase dari total pengeluaran — ideal &lt;20%</p>
                </div>
                <div class="flex items-center gap-3 text-xs text-text-muted">
                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full inline-block bg-sage"></span>Aman (&lt;20%)</span>
                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full inline-block" style="background:#E8C870"></span>Perhatian</span>
                    <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full inline-block bg-blush"></span>Tinggi (&gt;35%)</span>
                </div>
            </div>
            <div class="grid grid-cols-12 gap-2">
                <?php foreach ($monthly as $m => $d):
                    $pct   = (float)$d['reward_pct'];
                    $color = $pct <= 20 ? '#A8C5A0' : ($pct <= 35 ? '#E8C870' : '#F4B8C8');
                    $bar_h = $pct > 0 ? max(8, min(80, $pct * 2)) : 4;
                ?>
                <div class="flex flex-col items-center gap-1.5">
                    <!-- Bar -->
                    <div class="w-full flex items-end justify-center" style="height:80px;">
                        <div style="width:100%;height:<?= $bar_h ?>px;background:<?= $color ?>;border-radius:4px 4px 2px 2px;transition:height .6s ease;position:relative;"
                             title="<?= namaBulan($m) ?>: <?= $pct ?>%">
                        </div>
                    </div>
                    <!-- % label -->
                    <span class="text-xs font-semibold" style="color:<?= $pct > 0 ? $color : 'var(--text-muted)' ?>">
                        <?= $pct > 0 ? $pct.'%' : '—' ?>
                    </span>
                    <!-- Bulan label -->
                    <span class="text-xs text-text-muted"><?= namaBulan($m) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── ROW 4: CATATAN RISET ────────────────────────── -->
        <div class="card p-6 fade-up d3" style="background:linear-gradient(135deg,rgba(253,232,240,.6),rgba(249,200,218,.3));border-color:rgba(244,184,200,.4);">
            <h3 class="font-serif text-xl font-semibold mb-4">📚 Catatan untuk Riset</h3>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-sm text-text-main">
                <div>
                    <p class="font-medium mb-2 text-blush-dark">Definisi Operasional</p>
                    <p class="text-sm text-text-muted leading-relaxed">
                        <strong>Self-Reward</strong> dalam tracker ini didefinisikan sebagai pengeluaran yang secara sadar dilakukan oleh pengguna sebagai bentuk apresiasi diri atas pencapaian atau sebagai penghiburan emosional.
                    </p>
                </div>
                <div>
                    <p class="font-medium mb-2 text-blush-dark">Variabel yang Terukur</p>
                    <ul class="text-sm text-text-muted space-y-1 leading-relaxed">
                        <li>• Frekuensi & nilai transaksi self-reward</li>
                        <li>• Proporsi dari total pengeluaran (%)</li>
                        <li>• Kategori & metode pembayaran yang digunakan</li>
                        <li>• Pola temporal (hari dalam seminggu, tren bulanan)</li>
                    </ul>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-blush/30">
                <p class="text-xs text-text-muted italic">
                    💡 Data ini dapat diekspor sebagai CSV dari halaman Transaksi untuk dianalisis lebih lanjut menggunakan SPSS, R, atau Python.
                </p>
            </div>
        </div>

    </main>
</div>

<!-- ── CHART.JS SCRIPTS ──────────────────────────────────────── -->
<script>
// Data dari PHP — sudah di-encode sebagai JSON
const lineLabels  = <?= json_encode(array_values($chart_monthly_labels)) ?>;
const lineExpense = <?= json_encode(array_values($chart_monthly_expense)) ?>;
const lineReward  = <?= json_encode(array_values($chart_monthly_reward)) ?>;

const catLabels   = <?= json_encode(array_values($chart_cat_labels)) ?>;
const catData     = <?= json_encode(array_values($chart_cat_data)) ?>;
const catColors   = <?= json_encode(array_values($chart_cat_colors)) ?>;

const dowLabels   = <?= json_encode($chart_dow_labels) ?>;
const dowData     = <?= json_encode(array_values($chart_dow_data)) ?>;

// ── Shared tooltip style ──────────────────────────────────────
const tooltipDefaults = {
    backgroundColor: 'rgba(255,255,255,0.97)',
    titleColor: '#4A4040', bodyColor: '#9B8E8E',
    borderColor: 'rgba(168,197,160,0.4)', borderWidth: 1,
    padding: 10, cornerRadius: 10,
};

// ── 1. LINE CHART ─────────────────────────────────────────────
new Chart(document.getElementById('lineChart'), {
    type: 'line',
    data: {
        labels: lineLabels,
        datasets: [
            {
                label: 'Total Pengeluaran',
                data: lineExpense,
                borderColor: '#A8C5A0', backgroundColor: 'rgba(168,197,160,0.08)',
                borderWidth: 2, pointRadius: 4, pointBackgroundColor: '#A8C5A0',
                tension: 0.4, fill: true,
            },
            {
                label: 'Self-Reward',
                data: lineReward,
                borderColor: '#F4B8C8', backgroundColor: 'rgba(244,184,200,0.12)',
                borderWidth: 2.5, pointRadius: 5, pointBackgroundColor: '#F4B8C8',
                tension: 0.4, fill: true,
            },
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: {
                ...tooltipDefaults,
                callbacks: {
                    label: ctx => ' ' + ctx.dataset.label + ': Rp ' + Math.round(ctx.parsed.y).toLocaleString('id-ID'),
                }
            }
        },
        scales: {
            y: {
                grid: { color: 'rgba(168,197,160,0.12)' },
                ticks: {
                    color: '#9B8E8E', font: { size: 11 },
                    callback: v => 'Rp ' + (v >= 1000000 ? (v/1000000).toFixed(1)+'jt' : (v/1000)+'rb'),
                }
            },
            x: { grid: { display: false }, ticks: { color: '#9B8E8E', font: { size: 11 } } }
        }
    }
});

// ── 2. PIE CHART: Kategori ────────────────────────────────────
if (catData.length > 0) {
    new Chart(document.getElementById('catPieChart'), {
        type: 'doughnut',
        data: {
            labels: catLabels,
            datasets: [{ data: catData, backgroundColor: catColors, borderWidth: 2, borderColor: '#FAF7F4', hoverOffset: 5 }]
        },
        options: {
            responsive: false, maintainAspectRatio: false, cutout: '60%',
            plugins: {
                legend: { display: false },
                tooltip: { ...tooltipDefaults, callbacks: { label: ctx => ' Rp ' + Math.round(ctx.parsed).toLocaleString('id-ID') } }
            }
        }
    });

    // Render legend
    const total = catData.reduce((a, b) => a + b, 0);
    document.getElementById('cat-legend').innerHTML = catLabels.map((l, i) =>
        `<div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;">
            <div style="display:flex;align-items:center;gap:6px;">
                <div style="width:8px;height:8px;border-radius:50%;background:${catColors[i]};flex-shrink:0;"></div>
                <span style="color:var(--text-muted)">${l}</span>
            </div>
            <span style="font-weight:500">${Math.round(catData[i]/total*100)}%</span>
        </div>`
    ).join('');
} else {
    document.getElementById('catPieChart').parentElement.innerHTML =
        '<div style="text-align:center;padding:2rem 0"><p style="font-size:2rem">🌸</p><p style="font-size:12px;color:var(--text-muted)">Belum ada data</p></div>';
}

// ── 3. BAR CHART: Hari dalam Seminggu ─────────────────────────
new Chart(document.getElementById('dowChart'), {
    type: 'bar',
    data: {
        labels: dowLabels,
        datasets: [{
            label: 'Jumlah Transaksi',
            data: dowData,
            backgroundColor: dowData.map(v => v === Math.max(...dowData) && v > 0 ? '#F4B8C8' : 'rgba(168,197,160,0.5)'),
            borderRadius: 8, borderSkipped: false,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { ...tooltipDefaults, callbacks: { label: ctx => ` ${ctx.parsed.y}x self-reward` } }
        },
        scales: {
            y: {
                grid: { color: 'rgba(168,197,160,0.12)' },
                ticks: { color: '#9B8E8E', font: { size: 11 }, stepSize: 1 },
                beginAtZero: true,
            },
            x: { grid: { display: false }, ticks: { color: '#9B8E8E', font: { size: 11 } } }
        }
    }
});
</script>
</body>
</html>
