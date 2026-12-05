
<?php
$title = 'Laporan';
$active = 'reports';
$heading = 'Laporan Perpustakaan';
$subtitle = 'Pantau aktivitas layanan dan distribusi koleksi dalam satu tempat.';

require '../../partials/header.php';

$today = date('Y-m-d');
$defaultStart = date('Y-m-01');
$defaultEnd = $today;

$start = $_GET['mulai'] ?? $defaultStart;
$end = $_GET['sampai'] ?? $defaultEnd;

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
    $start = $defaultStart;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
    $end = $defaultEnd;
}
if ($start > $end) {
    [$start, $end] = [$end, $start];
}

$startEsc = $conn->real_escape_string($start);
$endEsc = $conn->real_escape_string($end);

/* Ringkasan berdasarkan periode */
$loans = (int)$conn->query("
    SELECT COUNT(*) AS total
    FROM peminjaman
    WHERE tgl_pinjam BETWEEN '$startEsc' AND '$endEsc'
")->fetch_assoc()['total'];

$returns = (int)$conn->query("
    SELECT COUNT(*) AS total
    FROM peminjaman
    WHERE status = 'Kembali'
      AND tanggal_dikembalikan BETWEEN '$startEsc' AND '$endEsc'
")->fetch_assoc()['total'];

$newMembers = (int)$conn->query("
    SELECT COUNT(*) AS total
    FROM anggota
    WHERE DATE(created_at) BETWEEN '$startEsc' AND '$endEsc'
")->fetch_assoc()['total'];

$activeLoans = (int)$conn->query("
    SELECT COUNT(*) AS total
    FROM peminjaman
    WHERE status IN ('Dipinjam','Terlambat')
")->fetch_assoc()['total'];

/* Rekap mingguan dalam rentang tanggal */
$periodRows = $conn->query("
    SELECT
        DATE_SUB(tgl_pinjam, INTERVAL WEEKDAY(tgl_pinjam) DAY) AS periode,
        COUNT(*) AS pinjam,
        SUM(CASE WHEN status='Kembali'
            AND tanggal_dikembalikan BETWEEN '$startEsc' AND '$endEsc'
            THEN 1 ELSE 0 END) AS kembali,
        COUNT(DISTINCT anggota_id) AS anggota
    FROM peminjaman
    WHERE tgl_pinjam BETWEEN '$startEsc' AND '$endEsc'
    GROUP BY periode
    ORDER BY periode ASC
");

$periods = [];
while ($r = $periodRows->fetch_assoc()) {
    $periods[] = $r;
}

/* Data grafik */
$chartLabels = [];
$chartLoans = [];
$chartReturns = [];

foreach ($periods as $r) {
    $chartLabels[] = date('d M', strtotime($r['periode']));
    $chartLoans[] = (int)$r['pinjam'];
    $chartReturns[] = (int)$r['kembali'];
}

/* Kategori populer berdasarkan buku yang dipinjam */
$categories = $conn->query("
    SELECT b.kategori, COUNT(p.id) AS total
    FROM buku b
    LEFT JOIN peminjaman p
        ON p.buku_id=b.id
        AND p.tgl_pinjam BETWEEN '$startEsc' AND '$endEsc'
    GROUP BY b.kategori
    ORDER BY total DESC, b.kategori ASC
    LIMIT 5
");

$popularCategories = [];
$maxCategory = 1;

while ($c = $categories->fetch_assoc()) {
    $popularCategories[] = $c;
    $maxCategory = max($maxCategory, (int)$c['total']);
}

/* Sorotan koleksi */
$highlights = $conn->query("
    SELECT b.judul, b.penulis, b.kategori, b.stok,
           COUNT(p.id) AS total_pinjam
    FROM buku b
    LEFT JOIN peminjaman p
        ON p.buku_id=b.id
        AND p.tgl_pinjam BETWEEN '$startEsc' AND '$endEsc'
    GROUP BY b.id, b.judul, b.penulis, b.kategori, b.stok
    ORDER BY total_pinjam DESC, b.judul ASC
    LIMIT 4
");

/* Detail transaksi */
$detailStmt = $conn->prepare("
    SELECT p.id, p.tgl_pinjam, p.tgl_kembali,
           p.tanggal_dikembalikan, p.status,
           b.judul, a.nama
    FROM peminjaman p
    JOIN buku b ON b.id=p.buku_id
    JOIN anggota a ON a.id=p.anggota_id
    WHERE p.tgl_pinjam BETWEEN ? AND ?
    ORDER BY p.tgl_pinjam DESC, p.id DESC
");
$detailStmt->bind_param('ss', $start, $end);
$detailStmt->execute();
$transactions = $detailStmt->get_result();

/* Ekspor data CSV yang bisa dibuka dengan Excel */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportStmt = $conn->prepare("
        SELECT p.id, b.judul, a.nama, p.tgl_pinjam,
               p.tgl_kembali, p.tanggal_dikembalikan, p.status
        FROM peminjaman p
        JOIN buku b ON b.id=p.buku_id
        JOIN anggota a ON a.id=p.anggota_id
        WHERE p.tgl_pinjam BETWEEN ? AND ?
        ORDER BY p.tgl_pinjam DESC, p.id DESC
    ");
    $exportStmt->bind_param('ss', $start, $end);
    $exportStmt->execute();
    $exportRows = $exportStmt->get_result();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan-perpustakaan.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [
        'ID Transaksi', 'Judul Buku', 'Anggota',
        'Tanggal Pinjam', 'Jatuh Tempo',
        'Tanggal Dikembalikan', 'Status'
    ], ';');

    while ($r = $exportRows->fetch_assoc()) {
        fputcsv($out, [
            $r['id'],
            $r['judul'],
            $r['nama'],
            $r['tgl_pinjam'],
            $r['tgl_kembali'],
            $r['tanggal_dikembalikan'] ?? '',
            $r['status']
        ], ';');
    }

    fclose($out);
    exit;
}

$totalPeriods = count($periods);
?>

<style>
.report-page {
    color: #f3f1ff;
    padding-bottom: 25px;
}
.report-page * { box-sizing: border-box; }

.report-page .report-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 15px;
}
.report-page .report-tabs {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}
.report-page .report-tabs a {
    padding: 8px 11px;
    border-radius: 7px;
    border: 1px solid transparent;
    color: #aaa8c5;
    text-decoration: none;
    font-size: 11px;
}
.report-page .report-tabs a.active {
    color: #43caff;
    border-color: #235775;
    background: #17364b;
}
.report-page .report-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}
.report-page input {
    padding: 9px 10px;
    border: 1px solid #443d5d;
    border-radius: 8px;
    background: #211e35;
    color: #f3f1ff;
    font-size: 11px;
    min-width: 0;
}
.report-page .report-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 6px;
    padding: 9px 11px;
    border: 1px solid #49415f;
    border-radius: 8px;
    background: #2b2744;
    color: #f5f3ff;
    text-decoration: none;
    font-size: 11px;
    cursor: pointer;
    white-space: nowrap;
}
.report-page .report-btn.primary {
    background: #08a9e8;
    border-color: #08a9e8;
    color: white;
}
.report-page .report-stats {
    display: grid;
    grid-template-columns: repeat(4,minmax(0,1fr));
    gap: 11px;
    margin-bottom: 15px;
}
.report-page .report-stat {
    min-width: 0;
    padding: 14px;
    border: 1px solid #3b3555;
    border-radius: 12px;
    background: linear-gradient(135deg,#211e33,#302b58);
}
.report-page .stat-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    color: #aaa8c5;
    font-size: 10px;
    margin-bottom: 13px;
}
.report-page .stat-icon {
    display: grid;
    place-items: center;
    width: 26px;
    height: 26px;
    border-radius: 7px;
    background: #252b4c;
    color: #20c9fa;
}
.report-page .stat-number {
    font-size: 23px;
    font-weight: 750;
    margin-bottom: 7px;
    overflow-wrap: anywhere;
}
.report-page .stat-note {
    color: #9997b5;
    font-size: 10px;
}
.report-page .report-layout {
    display: grid;
    grid-template-columns: minmax(0,1.55fr) minmax(245px,.8fr);
    gap: 13px;
    align-items: start;
}
.report-page .report-panel {
    min-width: 0;
    padding: 14px;
    margin-bottom: 13px;
    border: 1px solid #3b3553;
    border-radius: 12px;
    background: linear-gradient(135deg,#211e33,#282345);
}
.report-page .panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
}
.report-page .panel-heading h2 {
    font-size: 14px;
    margin: 0 0 5px;
}
.report-page .panel-heading p {
    font-size: 10px;
    color: #aaa8c5;
    margin: 0;
}
.report-page .chart-box {
    position: relative;
    height: 225px;
    width: 100%;
}
.report-page .category-item {
    margin-bottom: 15px;
}
.report-page .category-line {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    font-size: 10px;
    margin-bottom: 7px;
}
.report-page .category-line span:last-child {
    color: #aaa8c5;
    white-space: nowrap;
}
.report-page .progress-track {
    height: 5px;
    overflow: hidden;
    border-radius: 10px;
    background: #38334d;
}
.report-page .progress-fill {
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg,#11b8ec,#6864ff);
}
.report-page .category-total {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    padding-top: 12px;
    margin-top: 12px;
    border-top: 1px solid #3b3553;
    font-size: 10px;
}
.report-page .category-total span { color: #aaa8c5; }
.report-page .category-total strong { color: #32cbff; }
.report-page .report-table-wrap { overflow-x: auto; }
.report-page .report-table {
    width: 100%;
    min-width: 470px;
    border-collapse: collapse;
    font-size: 10px;
}
.report-page .report-table th {
    padding: 10px 8px;
    text-align: left;
    color: #aaa8c5;
    font-weight: 500;
    background: #29253e;
}
.report-page .report-table td {
    padding: 11px 8px;
    border-bottom: 1px solid #39344c;
    color: #e6e3f6;
}
.report-page .report-table tfoot td {
    font-weight: 700;
    border-top: 1px solid #51486a;
}
.report-page .status-pill {
    display: inline-block;
    padding: 5px 7px;
    border-radius: 5px;
    background: #463823;
    color: #ffcb68;
    font-size: 9px;
    white-space: nowrap;
}
.report-page .status-pill.returned {
    background: #173d38;
    color: #2bd6a3;
}
.report-page .status-pill.late {
    background: #48263a;
    color: #ff8298;
}
.report-page .highlight-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 9px;
    padding: 10px 0;
    border-bottom: 1px solid #39344c;
}
.report-page .highlight-item:last-child { border-bottom: 0; }
.report-page .highlight-info { min-width: 0; }
.report-page .highlight-info strong {
    display: block;
    font-size: 11px;
    margin-bottom: 5px;
    overflow-wrap: anywhere;
}
.report-page .highlight-info span {
    color: #aaa8c5;
    font-size: 10px;
}
.report-page .highlight-count {
    flex-shrink: 0;
    padding: 5px 7px;
    border-radius: 5px;
    background: #18384f;
    color: #43caff;
    font-size: 9px;
}
.report-page .report-note {
    margin-top: 12px;
    padding: 12px;
    border: 1px solid #244b6a;
    border-radius: 9px;
    background: #142a42;
    color: #b9cce0;
    font-size: 10px;
    line-height: 1.6;
}
.report-page .report-note strong {
    display: block;
    color: #43caff;
    margin-bottom: 5px;
}
.report-page .empty-report {
    color: #aaa8c5;
    padding: 20px;
    text-align: center;
    font-size: 11px;
}
@media (max-width: 950px) {
    .report-page .report-layout {
        grid-template-columns: minmax(0,1fr);
    }
}
@media (max-width: 700px) {
    .report-page .report-stats {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }
    .report-page .report-toolbar {
        align-items: flex-start;
    }
    .report-page .report-filters {
        width: 100%;
    }
    .report-page .report-filters input {
        flex: 1;
        width: 120px;
    }
    .report-page .chart-box { height: 200px; }
}
@media print {
    body { background: white !important; color: black !important; }
    .sidebar, .topbar, .report-toolbar, .report-tabs,
    .report-filters, .report-btn { display: none !important; }
    .main-content { margin: 0 !important; padding: 0 !important; }
    .report-page, .report-page .report-panel,
    .report-page .report-stat {
        color: #111 !important;
        background: white !important;
        border: 1px solid #ddd !important;
        break-inside: avoid;
    }
    .report-page .stat-number,
    .report-page .report-table td,
    .report-page .panel-heading h2 { color: #111 !important; }
    .report-page .report-layout { grid-template-columns: 1fr 1fr; }
}
</style>

<div class="page-content report-page">

    <div class="report-toolbar">
        <nav class="report-tabs">
            <a class="active" href="#ringkasan">Ringkasan</a>
            <a href="#aktivitas">Aktivitas</a>
            <a href="#rekap">Rekap</a>
            <a href="#koleksi">Koleksi</a>
        </nav>

        <form method="get" class="report-filters">
            <input type="date" name="mulai" value="<?= e($start) ?>" aria-label="Tanggal mulai">
            <input type="date" name="sampai" value="<?= e($end) ?>" aria-label="Tanggal akhir">
            <button class="report-btn" type="submit">Terapkan</button>
            <a class="report-btn" href="?<?= e(http_build_query([
                'mulai' => $start,
                'sampai' => $end,
                'export' => 'csv'
            ])) ?>">⇩ Ekspor Excel</a>
            <button class="report-btn primary" type="button" onclick="window.print()">⇩ Unduh PDF</button>
        </form>
    </div>

    <section class="report-stats" id="ringkasan">
        <div class="report-stat">
            <div class="stat-heading">
                <span>Total Peminjaman</span><span class="stat-icon">▤</span>
            </div>
            <div class="stat-number"><?= number_format($loans) ?></div>
            <div class="stat-note">Pada periode terpilih</div>
        </div>

        <div class="report-stat">
            <div class="stat-heading">
                <span>Total Pengembalian</span><span class="stat-icon">↩</span>
            </div>
            <div class="stat-number"><?= number_format($returns) ?></div>
            <div class="stat-note">Pengembalian tercatat</div>
        </div>

        <div class="report-stat">
            <div class="stat-heading">
                <span>Anggota Baru</span><span class="stat-icon">♧</span>
            </div>
            <div class="stat-number"><?= number_format($newMembers) ?></div>
            <div class="stat-note">Anggota terdaftar pada periode ini</div>
        </div>

        <div class="report-stat">
            <div class="stat-heading">
                <span>Pinjaman Aktif</span><span class="stat-icon">▣</span>
            </div>
            <div class="stat-number"><?= number_format($activeLoans) ?></div>
            <div class="stat-note">Belum dikembalikan</div>
        </div>
    </section>

    <div class="report-layout">
        <div>
            <section class="report-panel" id="aktivitas">
                <div class="panel-heading">
                    <div>
                        <h2>Aktivitas Peminjaman & Pengembalian</h2>
                        <p>Rekap mingguan dalam periode yang dipilih.</p>
                    </div>
                    <span class="highlight-count"><?= $totalPeriods ?> periode</span>
                </div>

                <?php if ($totalPeriods > 0): ?>
                    <div class="chart-box">
                        <canvas id="activityChart"></canvas>
                    </div>
                <?php else: ?>
                    <div class="empty-report">Belum ada aktivitas peminjaman pada periode ini.</div>
                <?php endif; ?>
            </section>

            <section class="report-panel" id="rekap">
                <div class="panel-heading">
                    <div>
                        <h2>Rincian Aktivitas per Periode</h2>
                        <p>Transaksi peminjaman dan status pengembalian.</p>
                    </div>
                </div>

                <div class="report-table-wrap">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Periode Mulai</th>
                                <th>Pinjam</th>
                                <th>Kembali</th>
                                <th>Anggota</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $sumLoans = 0;
                        $sumReturns = 0;
                        $sumMembers = 0;

                        foreach ($periods as $p):
                            $sumLoans += (int)$p['pinjam'];
                            $sumReturns += (int)$p['kembali'];
                            $sumMembers += (int)$p['anggota'];
                        ?>
                            <tr>
                                <td><?= e(date('d-m-Y', strtotime($p['periode']))) ?></td>
                                <td><?= number_format((int)$p['pinjam']) ?></td>
                                <td><?= number_format((int)$p['kembali']) ?></td>
                                <td><?= number_format((int)$p['anggota']) ?></td>
                                <td>
                                    <span class="status-pill">
                                        <?= (int)$p['pinjam'] ?> transaksi
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$periods): ?>
                            <tr>
                                <td colspan="5" class="empty-report">Belum ada data untuk periode ini.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                        <?php if ($periods): ?>
                            <tfoot>
                                <tr>
                                    <td>Total</td>
                                    <td><?= number_format($sumLoans) ?></td>
                                    <td><?= number_format($sumReturns) ?></td>
                                    <td><?= number_format($sumMembers) ?></td>
                                    <td>—</td>
                                </tr>
                            </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </section>
        </div>

        <div>
            <section class="report-panel">
                <div class="panel-heading">
                    <div>
                        <h2>Kategori Terpopuler</h2>
                        <p>Berdasarkan jumlah transaksi peminjaman.</p>
                    </div>
                </div>

                <?php if ($popularCategories): ?>
                    <?php foreach ($popularCategories as $c):
                        $count = (int)$c['total'];
                        $width = min(100, ($count / $maxCategory) * 100);
                    ?>
                        <div class="category-item">
                            <div class="category-line">
                                <span><?= e($c['kategori']) ?></span>
                                <span><?= number_format($count) ?> pinjaman</span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill" style="width:<?= $width ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-report">Belum ada kategori.</div>
                <?php endif; ?>

                <div class="category-total">
                    <span>Total judul buku</span>
                    <strong>
                        <?= (int)$conn->query('SELECT COUNT(*) AS total FROM buku')->fetch_assoc()['total'] ?>
                    </strong>
                </div>
            </section>

            <section class="report-panel" id="koleksi">
                <div class="panel-heading">
                    <div>
                        <h2>Sorotan Koleksi</h2>
                        <p>Buku dengan jumlah peminjaman terbanyak.</p>
                    </div>
                </div>

                <?php
                $hasHighlights = false;
                while ($h = $highlights->fetch_assoc()):
                    $hasHighlights = true;
                ?>
                    <div class="highlight-item">
                        <div class="highlight-info">
                            <strong><?= e($h['judul']) ?></strong>
                            <span><?= e($h['penulis']) ?></span>
                        </div>
                        <span class="highlight-count">
                            <?= (int)$h['total_pinjam'] ?> kali
                        </span>
                    </div>
                <?php endwhile; ?>

                <?php if (!$hasHighlights): ?>
                    <div class="empty-report">Belum ada data koleksi.</div>
                <?php endif; ?>

                <div class="report-note">
                    <strong>Informasi Laporan</strong>
                    Statistik mengikuti tanggal yang dipilih dan data transaksi dalam database. Nilai denda belum ditampilkan karena database saat ini belum memiliki kolom pencatatan denda.
                </div>
            </section>
        </div>
    </div>

    <section class="report-panel">
        <div class="panel-heading">
            <div>
                <h2>Detail Transaksi</h2>
                <p>Daftar transaksi berdasarkan tanggal peminjaman.</p>
            </div>
            <span class="highlight-count"><?= $transactions->num_rows ?> transaksi</span>
        </div>

        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Buku</th>
                        <th>Anggota</th>
                        <th>Tanggal Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Dikembalikan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($r = $transactions->fetch_assoc()):
                    $statusClass = $r['status'] === 'Kembali'
                        ? 'returned'
                        : ($r['status'] === 'Terlambat' ? 'late' : '');
                ?>
                    <tr>
                        <td>PJM-<?= str_pad((string)$r['id'], 4, '0', STR_PAD_LEFT) ?></td>
                        <td><?= e($r['judul']) ?></td>
                        <td><?= e($r['nama']) ?></td>
                        <td><?= e($r['tgl_pinjam']) ?></td>
                        <td><?= e($r['tgl_kembali']) ?></td>
                        <td><?= e($r['tanggal_dikembalikan'] ?? '—') ?></td>
                        <td>
                            <span class="status-pill <?= $statusClass ?>">
                                <?= e($r['status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>

                <?php if ($transactions->num_rows === 0): ?>
                    <tr>
                        <td colspan="7" class="empty-report">Tidak ada transaksi dalam periode ini.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php if ($totalPeriods > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('activityChart');

    if (!canvas || typeof Chart === 'undefined') return;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                {
                    label: 'Peminjaman',
                    data: <?= json_encode($chartLoans) ?>,
                    backgroundColor: '#10b5ec',
                    borderRadius: 4,
                    maxBarThickness: 22
                },
                {
                    label: 'Pengembalian',
                    data: <?= json_encode($chartReturns) ?>,
                    backgroundColor: '#7770ff',
                    borderRadius: 4,
                    maxBarThickness: 22
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index'
            },
            plugins: {
                legend: {
                    labels: {
                        color: '#aaa8c5',
                        boxWidth: 10,
                        font: { size: 10 }
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: '#aaa8c5', font: { size: 9 } },
                    grid: { display: false }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: '#aaa8c5',
                        precision: 0,
                        font: { size: 9 }
                    },
                    grid: { color: 'rgba(170,168,197,.12)' }
                }
            }
        }
    });
});
</script>
<?php endif; ?>

<?php require '../../partials/footer.php'; ?>
