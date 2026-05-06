<?php
// ============================================================
// views/dashboard.php
// Halaman Dashboard — data dinamis dari PHP + form terintegrasi
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Finance.php';
require_once __DIR__ . '/../app/helpers.php';

$finance = new Finance();

// ── Data Dashboard ───────────────────────────────────────────
$summary     = $finance->getMonthlySummary();
$self_reward = $finance->getSelfRewardSummary();
$chart_data  = $finance->getExpenseByCategory();
$recent_tx   = $finance->getTransactions(
    ['year' => date('Y'), 'month' => date('n')],
    limit: 8
);
$categories_expense = $finance->getCategories('expense');
$categories_income  = $finance->getCategories('income');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard 🌸 — Finance Tracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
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
        .form-input { width:100%; padding:.5rem .875rem; border:1.5px solid rgba(168,197,160,.4); border-radius:.75rem; background:rgba(255,255,255,.85); font-family:'DM Sans',sans-serif; font-size:.8125rem; color:var(--text-main); outline:none; transition:border-color .2s,box-shadow .2s; }
        .form-input:focus { border-color:var(--sage); box-shadow:0 0 0 3px rgba(168,197,160,.2); }
        .form-input.error { border-color:#F4B8C8; box-shadow:0 0 0 3px rgba(244,184,200,.2); }
        .error-msg { font-size:11px; color:#C82060; margin-top:3px; display:none; }
        .btn-primary { background:linear-gradient(135deg,var(--sage),#7EA876); color:#fff; border-radius:.875rem; box-shadow:0 4px 14px rgba(168,197,160,.4); transition:all .25s; border:none; cursor:pointer; font-family:'DM Sans',sans-serif; }
        .btn-primary:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(168,197,160,.5); }
        .btn-primary:disabled { opacity:.6; transform:none; cursor:not-allowed; }
        .modal-backdrop { position:fixed; inset:0; z-index:50; background:rgba(74,64,64,.35); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; opacity:0; pointer-events:none; transition:opacity .3s; }
        .modal-backdrop.open { opacity:1; pointer-events:all; }
        .modal-box { background:#FAF7F4; border-radius:2rem; box-shadow:0 24px 64px rgba(0,0,0,.12); width:90%; max-width:480px; transform:translateY(16px) scale(.97); transition:transform .3s; }
        .modal-backdrop.open .modal-box { transform:translateY(0) scale(1); }
        .badge-reward { background:#FDE8F0; color:#C82060; font-size:10px; padding:1px 7px; border-radius:99px; font-weight:500; }
        @keyframes fadeUp { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        .fade-up { animation:fadeUp .4s ease forwards; }
        .d1{animation-delay:.05s;opacity:0} .d2{animation-delay:.1s;opacity:0}
        .d3{animation-delay:.15s;opacity:0} .d4{animation-delay:.2s;opacity:0}
        ::-webkit-scrollbar{width:5px} ::-webkit-scrollbar-thumb{background:rgba(168,197,160,.4);border-radius:99px}
    </style>
</head>
<body class="min-h-screen relative overflow-x-hidden">

<!-- Flash message dari redirect handler -->
<?= flash_render() ?>

<div class="relative z-10 flex h-screen overflow-hidden">

    <!-- ── SIDEBAR ──────────────────────────────────────────── -->
    <aside class="w-60 flex-shrink-0 flex flex-col p-5 border-r border-sage/20 bg-cream/80 backdrop-blur-sm">
        <div class="mb-8">
            <h1 class="font-serif text-2xl font-semibold text-sage-dark leading-tight">
                Keuanganku<br>
                <span class="text-blush-dark text-lg font-normal italic">🌸 Finance Tracker</span>
            </h1>
            <p class="text-xs text-text-muted mt-1"><?= nama_bulan((int)date('n')) . ' ' . date('Y') ?></p>
        </div>
        <nav class="flex flex-col gap-1">
            <div class="nav-link active">          <span class="text-lg">🏠</span> Dashboard</div>
            <a href="transactions.php" class="nav-link"><span class="text-lg">📋</span> Transaksi</a>
            <a href="analytics.php"    class="nav-link"><span class="text-lg">📊</span> Analitik</a>
            <a href="self_reward.php"  class="nav-link"><span class="text-lg">🎀</span> Self-Reward</a>
        </nav>
        <div class="mt-auto">
            <div class="flex items-center gap-3 p-3 rounded-2xl bg-sage-faint">
                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-sage to-blush flex items-center justify-center text-white text-sm font-bold">A</div>
                <div>
                    <p class="text-xs font-medium">Finance Tracker</p>
                    <p class="text-xs text-text-muted">Dashboard Utama</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- ── MAIN ─────────────────────────────────────────────── -->
    <main class="flex-1 overflow-y-auto p-6 lg:p-8">

        <!-- Header -->
        <div class="flex items-center justify-between mb-8 fade-up">
            <div>
                <h2 class="font-serif text-3xl font-semibold">Selamat Datang 🌸</h2>
                <p class="text-sm text-text-muted mt-1">Pantau keuanganmu dengan penuh kasih sayang</p>
            </div>
            <button onclick="openModal()" class="btn-primary px-5 py-2.5 text-sm font-medium flex items-center gap-2">
                <span class="text-lg">+</span> Tambah Transaksi
            </button>
        </div>

        <!-- ── STAT CARDS ─────────────────────────────────────── -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">

            <div class="card p-5 fade-up d1" style="background:linear-gradient(135deg,#A8C5A0,#7EA876);border:none;">
                <p class="text-xs text-white/80 mb-1">Total Saldo</p>
                <p class="font-serif text-2xl font-semibold text-white">
                    <?= rupiah($summary['total_balance']) ?>
                </p>
                <p class="text-xs text-white/70 mt-2">Bulan ini</p>
            </div>

            <div class="card p-5 fade-up d2" style="background:linear-gradient(135deg,#C8E6C4,#A8D4A0);border:none;">
                <p class="text-xs mb-1" style="color:#3a5c38;opacity:.8">💚 Pemasukan</p>
                <p class="font-serif text-2xl font-semibold" style="color:#2e6b28;">
                    <?= rupiah($summary['total_income']) ?>
                </p>
                <p class="text-xs mt-2" style="color:#2e6b28;opacity:.7">Bulan ini</p>
            </div>

            <div class="card p-5 fade-up d3" style="background:linear-gradient(135deg,#FAD6E2,#F4B8C8);border:none;">
                <p class="text-xs mb-1" style="color:#7a2a40;opacity:.8">🌸 Pengeluaran</p>
                <p class="font-serif text-2xl font-semibold" style="color:#7a2a40;">
                    <?= rupiah($summary['total_expense']) ?>
                </p>
                <p class="text-xs mt-2" style="color:#7a2a40;opacity:.7">Bulan ini</p>
            </div>

            <div class="card p-5 fade-up d4" style="background:linear-gradient(135deg,#FDE8F0,#F9C8DA);border:none;">
                <p class="text-xs mb-1" style="color:#8a1a40;opacity:.8">🎀 Self-Reward</p>
                <p class="font-serif text-2xl font-semibold" style="color:#8a1a40;">
                    <?= rupiah($self_reward['self_reward_total']) ?>
                </p>
                <p class="text-xs mt-2" style="color:#8a1a40;opacity:.7">
                    <?= $self_reward['percentage_of_expense'] ?? 0 ?>% dari pengeluaran
                </p>
            </div>
        </div>

        <!-- ── CHART + RECENT TX ──────────────────────────────── -->
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

            <!-- PIE CHART -->
            <div class="lg:col-span-2 card p-6 fade-up d2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif text-lg font-semibold">Proporsi Pengeluaran</h3>
                    <span class="text-xs text-text-muted">Bulan ini</span>
                </div>
                <div class="relative h-48 flex items-center justify-center">
                    <canvas id="expenseChart"></canvas>
                    <?php if (empty($chart_data['data'])): ?>
                    <div class="absolute text-center">
                        <p class="text-4xl mb-2">🌸</p>
                        <p class="text-xs text-text-muted">Belum ada data</p>
                    </div>
                    <?php endif; ?>
                </div>
                <div id="chart-legend" class="mt-4 flex flex-col gap-1.5"></div>
            </div>

            <!-- RECENT TRANSACTIONS -->
            <div class="lg:col-span-3 card p-6 fade-up d3">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif text-lg font-semibold">Transaksi Terbaru</h3>
                    <a href="transactions.php" class="text-xs text-sage-dark font-medium hover:underline">Lihat semua →</a>
                </div>

                <div class="flex flex-col gap-1.5">
                    <?php if (empty($recent_tx)): ?>
                    <div class="text-center py-10">
                        <p class="text-3xl mb-2">🌸</p>
                        <p class="text-sm text-text-muted">Belum ada transaksi bulan ini.</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($recent_tx as $tx):
                        $is_income  = $tx['type'] === 'income';
                        $amount_str = ($is_income ? '+' : '−') . rupiah($tx['amount']);
                        $amt_color  = $is_income ? '#2e6b28' : '#C85080';
                        $bg_icon    = $is_income ? '#EEF5EC' : '#FEF0F4';
                        $date_fmt   = date('d M', strtotime($tx['transaction_date']));
                    ?>
                    <div class="flex items-center gap-3 p-3 rounded-xl hover:bg-sage-faint/50 transition-colors">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center text-lg flex-shrink-0"
                             style="background:<?= $bg_icon ?>">
                            <?= e($tx['category_icon']) ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate flex items-center gap-1.5">
                                <?= e($tx['note'] ?: $tx['category_name']) ?>
                                <?php if ($tx['is_self_reward']): ?>
                                <span class="badge-reward">Self-Reward 🎀</span>
                                <?php endif; ?>
                            </p>
                            <p class="text-xs text-text-muted">
                                <?= e($tx['category_name']) ?> · <?= strtoupper($tx['payment_method']) ?> · <?= $date_fmt ?>
                            </p>
                        </div>
                        <span class="text-sm font-semibold flex-shrink-0" style="color:<?= $amt_color ?>">
                            <?= $amount_str ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- ══════════════════════════════════════════════════════════ -->
<!--  MODAL: TAMBAH TRANSAKSI (terhubung ke handler PHP)       -->
<!-- ══════════════════════════════════════════════════════════ -->
<div id="modal" class="modal-backdrop" onclick="handleBackdropClick(event)">
    <div class="modal-box p-6">

        <div class="flex items-center justify-between mb-5">
            <h3 class="font-serif text-xl font-semibold">Tambah Transaksi</h3>
            <button onclick="closeModal()" class="w-8 h-8 rounded-full bg-sage-faint text-sage-dark flex items-center justify-center hover:bg-sage/20 transition-colors">✕</button>
        </div>

        <!--
            FORM: action ke handler/add_transaction.php
            Kita pakai fetch (AJAX) agar halaman tidak reload,
            tapi form juga bisa submit biasa jika JS dinonaktifkan.
        -->
        <form id="tx-form" method="POST" action="../handlers/add_transaction.php" novalidate>

            <!-- CSRF Token (dari helpers.php) -->
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="dashboard.php">

            <!-- Tipe Toggle -->
            <div class="mb-4">
                <label class="text-xs font-medium text-text-muted mb-2 block">Tipe</label>
                <div class="grid grid-cols-2 gap-2">
                    <label id="lbl-income" class="flex items-center justify-center gap-2 p-2.5 rounded-xl border-2 cursor-pointer transition-all"
                           style="border-color:var(--sage);background:rgba(168,197,160,.15)">
                        <input type="radio" name="type" value="income" class="hidden" checked>
                        <span>💚</span><span class="text-sm font-medium text-sage-dark">Pemasukan</span>
                    </label>
                    <label id="lbl-expense" class="flex items-center justify-center gap-2 p-2.5 rounded-xl border-2 cursor-pointer transition-all border-transparent bg-gray-50">
                        <input type="radio" name="type" value="expense" class="hidden">
                        <span>🌸</span><span class="text-sm font-medium text-text-muted">Pengeluaran</span>
                    </label>
                </div>
            </div>

            <!-- Tanggal + Jumlah -->
            <div class="grid grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="text-xs font-medium text-text-muted mb-1.5 block">Tanggal</label>
                    <input type="date" name="transaction_date" id="f-date" class="form-input" required>
                    <p class="error-msg" id="err-date"></p>
                </div>
                <div>
                    <label class="text-xs font-medium text-text-muted mb-1.5 block">Jumlah (Rp)</label>
                    <input type="number" name="amount" id="f-amount" placeholder="50000" class="form-input" min="1" required>
                    <p class="error-msg" id="err-amount"></p>
                </div>
            </div>

            <!-- Kategori + Metode -->
            <div class="grid grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="text-xs font-medium text-text-muted mb-1.5 block">Kategori</label>
                    <select name="category_id" id="f-category" class="form-input" required>
                        <option value="">Pilih kategori...</option>
                        <!-- Kategori Pemasukan (ditampilkan saat type = income) -->
                        <optgroup label="💚 Pemasukan" id="opt-income">
                            <?php foreach ($categories_income as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= e($cat['icon'].' '.$cat['name']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <!-- Kategori Pengeluaran (ditampilkan saat type = expense) -->
                        <optgroup label="🌸 Pengeluaran" id="opt-expense" style="display:none">
                            <?php foreach ($categories_expense as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= e($cat['icon'].' '.$cat['name']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                    <p class="error-msg" id="err-category"></p>
                </div>
                <div>
                    <label class="text-xs font-medium text-text-muted mb-1.5 block">Metode Bayar</label>
                    <select name="payment_method" class="form-input" required>
                        <option value="cash">💵 Cash</option>
                        <option value="qris">📱 QRIS</option>
                        <option value="bca">🏦 BCA</option>
                    </select>
                </div>
            </div>

            <!-- Catatan -->
            <div class="mb-3">
                <label class="text-xs font-medium text-text-muted mb-1.5 block">Catatan (opsional)</label>
                <input type="text" name="note" id="f-note" placeholder="Tulis catatan di sini..."
                       class="form-input" maxlength="500">
            </div>

            <!-- Self-Reward Toggle (hanya muncul untuk expense) -->
            <div id="reward-section" class="hidden mb-4">
                <div class="flex items-center gap-3 p-3.5 rounded-2xl"
                     style="background:linear-gradient(135deg,#FDE8F0,#FDF0F8)">
                    <label class="relative cursor-pointer flex-shrink-0">
                        <input type="checkbox" name="is_self_reward" id="f-reward" class="sr-only" onchange="updateRewardToggle()">
                        <div id="tog-track" class="w-11 h-6 rounded-full bg-gray-200 transition-all duration-300"></div>
                        <div id="tog-thumb" class="absolute top-1 left-1 w-4 h-4 rounded-full bg-white shadow-sm transition-all duration-300"></div>
                    </label>
                    <div>
                        <p class="text-sm font-medium text-blush-dark">Self-Reward 🎀</p>
                        <p class="text-xs text-text-muted">Tandai sebagai pengeluaran self-reward</p>
                    </div>
                </div>
            </div>

            <!-- Error umum dari server -->
            <div id="form-error" class="hidden mb-3 p-3 rounded-xl text-sm"
                 style="background:#FEF0F4;color:#C82060;border:1px solid rgba(244,184,200,.5)"></div>

            <!-- Buttons -->
            <div class="flex gap-3">
                <button type="button" onclick="closeModal()"
                        class="flex-1 py-2.5 rounded-xl border border-sage/40 text-sm font-medium text-text-muted hover:bg-sage-faint transition-colors">
                    Batal
                </button>
                <button type="submit" id="btn-submit" class="btn-primary flex-1 py-2.5 text-sm font-medium">
                    Simpan ✨
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── SCRIPTS ──────────────────────────────────────────────── -->
<script>
// ── Data Chart dari PHP ──────────────────────────────────────
const chartData = <?= json_encode($chart_data) ?>;

// ── Chart.js ─────────────────────────────────────────────────
(function initChart() {
    if (!chartData.data || chartData.data.length === 0) return;

    const canvas = document.getElementById('expenseChart');
    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels:   chartData.labels,
            datasets: [{
                data:            chartData.data,
                backgroundColor: chartData.colors,
                borderWidth: 2, borderColor: '#FAF7F4', hoverOffset: 6,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '65%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(255,255,255,.97)',
                    titleColor: '#4A4040', bodyColor: '#9B8E8E',
                    borderColor: 'rgba(168,197,160,.4)', borderWidth: 1,
                    padding: 10, cornerRadius: 12,
                    callbacks: {
                        label: ctx => {
                            const total = ctx.dataset.data.reduce((a,b) => a+b, 0);
                            const pct   = ((ctx.parsed / total) * 100).toFixed(1);
                            return ` Rp ${Math.round(ctx.parsed).toLocaleString('id-ID')} (${pct}%)`;
                        }
                    }
                }
            }
        }
    });

    const legend = document.getElementById('chart-legend');
    const total  = chartData.data.reduce((a,b) => a+b, 0);
    legend.innerHTML = chartData.labels.map((l, i) =>
        `<div style="display:flex;align-items:center;justify-content:space-between;font-size:12px;">
            <div style="display:flex;align-items:center;gap:6px;">
                <div style="width:8px;height:8px;border-radius:50%;background:${chartData.colors[i]}"></div>
                <span style="color:var(--text-muted)">${l}</span>
            </div>
            <span style="font-weight:500">${((chartData.data[i]/total)*100).toFixed(1)}%</span>
        </div>`
    ).join('');
})();

// ── Modal ─────────────────────────────────────────────────────
function openModal() {
    document.getElementById('modal').classList.add('open');
    document.getElementById('f-date').value = new Date().toISOString().split('T')[0];
}
function closeModal() {
    document.getElementById('modal').classList.remove('open');
    clearErrors();
}
function handleBackdropClick(e) {
    if (e.target === document.getElementById('modal')) closeModal();
}

// ── Tipe Toggle ───────────────────────────────────────────────
document.querySelectorAll('[name="type"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const isExpense = this.value === 'expense';
        const lblI = document.getElementById('lbl-income');
        const lblE = document.getElementById('lbl-expense');
        const rw   = document.getElementById('reward-section');

        if (isExpense) {
            lblE.style.cssText = 'border-color:#F4B8C8;background:rgba(244,184,200,.15);';
            lblE.querySelector('span:last-child').style.color = '#7a2a40';
            lblI.style.cssText = 'border-color:transparent;background:#f9fafb;';
            lblI.querySelector('span:last-child').style.color = 'var(--text-muted)';
            rw.classList.remove('hidden');
            document.getElementById('opt-income').style.display  = 'none';
            document.getElementById('opt-expense').style.display = '';
        } else {
            lblI.style.cssText = 'border-color:var(--sage);background:rgba(168,197,160,.15);';
            lblI.querySelector('span:last-child').style.color = '#3a5c38';
            lblE.style.cssText = 'border-color:transparent;background:#f9fafb;';
            lblE.querySelector('span:last-child').style.color = 'var(--text-muted)';
            rw.classList.add('hidden');
            document.getElementById('opt-income').style.display  = '';
            document.getElementById('opt-expense').style.display = 'none';
        }
        document.getElementById('f-category').value = '';
    });
});

// ── Self-Reward Toggle ────────────────────────────────────────
function updateRewardToggle() {
    const checked = document.getElementById('f-reward').checked;
    document.getElementById('tog-track').style.background = checked
        ? 'linear-gradient(135deg,#F4B8C8,#E8829E)' : '#e5e7eb';
    document.getElementById('tog-thumb').style.left = checked ? '1.375rem' : '0.25rem';
}

// ── Error helpers ─────────────────────────────────────────────
function showError(field, msg) {
    const input = document.getElementById('f-' + field);
    const err   = document.getElementById('err-' + field);
    if (input) input.classList.add('error');
    if (err)  { err.textContent = msg; err.style.display = 'block'; }
}
function clearErrors() {
    document.querySelectorAll('.form-input.error').forEach(el => el.classList.remove('error'));
    document.querySelectorAll('.error-msg').forEach(el => { el.textContent=''; el.style.display='none'; });
    const fe = document.getElementById('form-error');
    fe.textContent = ''; fe.classList.add('hidden');
}

// ── Form Submit via AJAX ──────────────────────────────────────
document.getElementById('tx-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    clearErrors();

    const btn = document.getElementById('btn-submit');
    btn.disabled    = true;
    btn.textContent = 'Menyimpan...';

    try {
        const res  = await fetch(this.action, {
            method: 'POST',
            body:   new FormData(this),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const json = await res.json();

        if (json.success) {
            closeModal();
            this.reset();
            // Tampilkan toast sukses lalu reload data
            showToast('✅ ' + json.message);
            setTimeout(() => location.reload(), 1200);
        } else {
            // Tampilkan error per field jika ada
            if (json.data?.errors) {
                Object.entries(json.data.errors).forEach(([field, msg]) => showError(field, msg));
            } else {
                const fe = document.getElementById('form-error');
                fe.textContent = json.message;
                fe.classList.remove('hidden');
            }
        }
    } catch (err) {
        const fe = document.getElementById('form-error');
        fe.textContent = 'Koneksi gagal. Periksa jaringan dan coba lagi.';
        fe.classList.remove('hidden');
    } finally {
        btn.disabled    = false;
        btn.textContent = 'Simpan ✨';
    }
});

// ── Toast notification ────────────────────────────────────────
function showToast(msg) {
    const t = document.createElement('div');
    t.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:999;background:#EEF5EC;color:#2e6b28;border:1px solid rgba(168,197,160,.5);padding:12px 18px;border-radius:12px;font-size:13px;font-weight:500;font-family:DM Sans,sans-serif;box-shadow:0 4px 16px rgba(0,0,0,.08);animation:fadeUp .3s ease';
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 3000);
}
</script>
</body>
</html>
