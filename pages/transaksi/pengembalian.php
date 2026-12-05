
<?php
$title = 'Pengembalian';
$active = 'return';
$heading = 'Pengembalian Buku';
$subtitle = 'Proses pengembalian, pantau keterlambatan, dan kelola denda.';

require '../../partials/header.php';

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

// Proses pengembalian buku
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_kembali'])) {
    $id = (int)($_POST['peminjaman_id'] ?? 0);

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            "SELECT buku_id, status
             FROM peminjaman
             WHERE id = ?
             FOR UPDATE"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $pinjaman = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pinjaman) {
            throw new Exception('Transaksi peminjaman tidak ditemukan.');
        }

        if ($pinjaman['status'] === 'Kembali') {
            throw new Exception('Buku ini sudah dikembalikan.');
        }

        $stmt = $conn->prepare(
            "UPDATE peminjaman
             SET status = 'Kembali',
                 tanggal_dikembalikan = CURDATE()
             WHERE id = ?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();

        $bukuId = (int)$pinjaman['buku_id'];

        $stmt = $conn->prepare(
            'UPDATE buku SET stok = stok + 1 WHERE id = ?'
        );
        $stmt->bind_param('i', $bukuId);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        flash('success', 'Buku berhasil dikembalikan dan stok telah diperbarui.');
    } catch (Throwable $e) {
        $conn->rollback();
        flash('error', $e->getMessage());
    }

    header('Location: pengembalian.php');
    exit;
}

$selectedId = (int)($_GET['pilih'] ?? 0);
$search = trim($_GET['cari'] ?? '');
$filter = $_GET['filter'] ?? 'semua';

$today = date('Y-m-d');

// Statistik
$stats = $conn->query("
    SELECT
        SUM(CASE WHEN status = 'Kembali'
            AND tanggal_dikembalikan = CURDATE()
            THEN 1 ELSE 0 END) AS kembali_hari_ini,
        SUM(CASE WHEN status != 'Kembali'
            AND tgl_kembali >= CURDATE()
            THEN 1 ELSE 0 END) AS jatuh_tempo,
        SUM(CASE WHEN status != 'Kembali'
            AND tgl_kembali < CURDATE()
            THEN 1 ELSE 0 END) AS terlambat,
        SUM(CASE WHEN status != 'Kembali'
            AND tgl_kembali < CURDATE()
            THEN DATEDIFF(CURDATE(), tgl_kembali) * 1000
            ELSE 0 END) AS total_denda
    FROM peminjaman
")->fetch_assoc();

$stats = array_map(
    fn($v) => (int)($v ?? 0),
    $stats
);

// Daftar transaksi yang belum dikembalikan
$sql = "
    SELECT p.*, b.judul, a.nama,
           DATEDIFF(CURDATE(), p.tgl_kembali) AS hari_terlambat
    FROM peminjaman p
    JOIN buku b ON b.id = p.buku_id
    JOIN anggota a ON a.id = p.anggota_id
    WHERE p.status != 'Kembali'
";

if ($search !== '') {
    $sql .= " AND (b.judul LIKE ? OR a.nama LIKE ? OR CAST(p.id AS CHAR) LIKE ?)";
}

if ($filter === 'terlambat') {
    $sql .= " AND p.tgl_kembali < CURDATE()";
} elseif ($filter === 'jatuh_tempo') {
    $sql .= " AND p.tgl_kembali >= CURDATE()";
}

$sql .= " ORDER BY p.tgl_kembali ASC, p.id DESC";

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $keyword = '%' . $search . '%';
    $stmt->bind_param('sss', $keyword, $keyword, $keyword);
}

$stmt->execute();
$belumKembali = $stmt->get_result();

// Riwayat pengembalian terbaru
$riwayat = $conn->query("
    SELECT p.*, b.judul, a.nama
    FROM peminjaman p
    JOIN buku b ON b.id = p.buku_id
    JOIN anggota a ON a.id = p.anggota_id
    WHERE p.status = 'Kembali'
    ORDER BY p.tanggal_dikembalikan DESC, p.id DESC
    LIMIT 6
");

// Transaksi yang dipilih
$selected = null;

if ($selectedId > 0) {
    $stmtSelected = $conn->prepare("
        SELECT p.*, b.judul, a.nama,
               DATEDIFF(CURDATE(), p.tgl_kembali) AS hari_terlambat
        FROM peminjaman p
        JOIN buku b ON b.id = p.buku_id
        JOIN anggota a ON a.id = p.anggota_id
        WHERE p.id = ? AND p.status != 'Kembali'
    ");
    $stmtSelected->bind_param('i', $selectedId);
    $stmtSelected->execute();
    $selected = $stmtSelected->get_result()->fetch_assoc();
}

if (!$selected) {
    $stmtSelected = $conn->prepare("
        SELECT p.*, b.judul, a.nama,
               DATEDIFF(CURDATE(), p.tgl_kembali) AS hari_terlambat
        FROM peminjaman p
        JOIN buku b ON b.id = p.buku_id
        JOIN anggota a ON a.id = p.anggota_id
        WHERE p.status != 'Kembali'
        ORDER BY p.tgl_kembali ASC, p.id DESC
        LIMIT 1
    ");
    $stmtSelected->execute();
    $selected = $stmtSelected->get_result()->fetch_assoc();
}

$hariTerlambat = max(0, (int)($selected['hari_terlambat'] ?? 0));
$denda = $hariTerlambat * 1000;
?>

<style>
.return-page {
    color: #f2f1ff;
    padding: 4px 0 28px;
}
.return-page * { box-sizing: border-box; }
.return-page .return-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}
.return-page .return-card,
.return-page .return-panel {
    background: linear-gradient(135deg, #211e35, #29254b);
    border: 1px solid #3b3655;
    border-radius: 13px;
    padding: 17px;
    min-width: 0;
}
.return-page .return-card {
    min-height: 108px;
}
.return-page .stat-label {
    color: #aaa9c5;
    font-size: 12px;
    margin-bottom: 13px;
}
.return-page .stat-number {
    font-size: 25px;
    font-weight: 750;
    margin-bottom: 7px;
}
.return-page .stat-note {
    color: #9d9bb8;
    font-size: 11px;
}
.return-page .green { color: #21d6a0; }
.return-page .cyan { color: #21c7f3; }
.return-page .red { color: #ff6487; }
.return-page .yellow { color: #ffc857; }

.return-page .return-workspace {
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(285px, .9fr);
    gap: 16px;
    align-items: start;
}
.return-page .return-panel { margin-bottom: 16px; }
.return-page .return-panel h2 {
    font-size: 17px;
    margin: 0 0 7px;
    color: #f6f4ff;
}
.return-page .return-description {
    color: #aaa9c5;
    font-size: 12px;
    margin: 0 0 17px;
}
.return-page .return-search {
    display: flex;
    gap: 8px;
    margin-bottom: 12px;
}
.return-page .return-search input,
.return-page .return-search select,
.return-page .return-form input,
.return-page .return-form select,
.return-page .return-form textarea {
    width: 100%;
    min-width: 0;
    color: #f6f4ff;
    background: #211e35;
    border: 1px solid #49415f;
    border-radius: 8px;
    padding: 10px 11px;
    font: inherit;
    font-size: 12px;
}
.return-page .return-search select { max-width: 145px; }
.return-page input::placeholder,
.return-page textarea::placeholder { color: #8987a5; }

.return-page .return-tabs {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
    margin-bottom: 12px;
}
.return-page .return-tabs a {
    text-decoration: none;
    color: #aaa9c5;
    border: 1px solid transparent;
    padding: 7px 10px;
    border-radius: 7px;
    font-size: 11px;
}
.return-page .return-tabs a.active {
    color: #45caff;
    border-color: #235c81;
    background: #18354a;
}
.return-page .return-table-wrap { overflow-x: auto; }
.return-page .return-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 11px;
    min-width: 510px;
}
.return-page .return-table th {
    text-align: left;
    color: #a8a6c0;
    font-weight: 500;
    background: #28253d;
    padding: 11px 9px;
}
.return-page .return-table td {
    padding: 12px 9px;
    border-bottom: 1px solid #39354c;
    color: #e5e3f7;
}
.return-page .return-table tr.selected-row td {
    background: rgba(23, 169, 222, .12);
}
.return-page .book-title { font-weight: 650; }
.return-page .small-muted {
    display: block;
    font-size: 10px;
    color: #9997b5;
    margin-top: 4px;
}
.return-page .status-pill {
    display: inline-block;
    border-radius: 6px;
    padding: 5px 7px;
    font-size: 10px;
    white-space: nowrap;
    background: #40364b;
    color: #ffc857;
}
.return-page .status-pill.late {
    background: #48253c;
    color: #ff6d91;
}
.return-page .status-pill.done {
    background: #12483f;
    color: #26e1ae;
}
.return-page .return-action {
    display: inline-block;
    text-decoration: none;
    border-radius: 6px;
    padding: 7px 9px;
    font-size: 10px;
    font-weight: 600;
    color: #52d6ff;
    background: #17364c;
    border: 1px solid #285775;
    white-space: nowrap;
}
.return-page .return-action.primary {
    background: #565cff;
    color: white;
    border-color: #666cff;
}
.return-page .return-action:hover { filter: brightness(1.15); }
.return-page .panel-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-top: 13px;
    color: #9997b5;
    font-size: 11px;
}
.return-page .return-form label {
    display: block;
    font-size: 11px;
    color: #aaa8c4;
    margin: 13px 0 7px;
}
.return-page .selected-book {
    border: 1px solid #423b5a;
    background: #25213b;
    border-radius: 10px;
    padding: 14px;
    margin-bottom: 15px;
}
.return-page .selected-book h3 {
    margin: 0 0 7px;
    font-size: 16px;
}
.return-page .selected-book p {
    margin: 0;
    color: #aaa8c4;
    font-size: 11px;
    line-height: 1.7;
}
.return-page .detail-line {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 0;
    font-size: 11px;
    border-bottom: 1px solid #3b354e;
}
.return-page .detail-line span:first-child { color: #aaa8c4; }
.return-page .detail-line strong { text-align: right; }
.return-page .fine-box {
    background: linear-gradient(135deg, #4b294e, #372746);
    border: 1px solid #71405f;
    border-radius: 10px;
    padding: 14px;
    margin-top: 15px;
}
.return-page .fine-box h3 {
    font-size: 13px;
    margin: 0 0 7px;
}
.return-page .fine-total {
    display: flex;
    justify-content: space-between;
    border-top: 1px solid #80516d;
    margin-top: 9px;
    padding-top: 12px;
    font-weight: 700;
}
.return-page .fine-total strong {
    color: #ff789b;
    font-size: 18px;
}
.return-page .confirm-return {
    width: 100%;
    margin-top: 15px;
    padding: 12px;
    border: 0;
    border-radius: 8px;
    color: white;
    background: linear-gradient(90deg, #0c9de1, #13b5e8);
    font-weight: 700;
    cursor: pointer;
}
.return-page .confirm-return:disabled {
    opacity: .5;
    cursor: not-allowed;
}
.return-page .return-note {
    color: #9391af;
    font-size: 10px;
    line-height: 1.6;
    margin-top: 10px;
}
.return-page .empty-return {
    padding: 22px 10px !important;
    text-align: center;
    color: #aaa8c4 !important;
}
@media (max-width: 1050px) {
    .return-page .return-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .return-page .return-workspace { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 560px) {
    .return-page .return-stats { gap: 8px; }
    .return-page .return-card { padding: 12px; }
    .return-page .stat-number { font-size: 21px; }
    .return-page .return-search { flex-direction: column; }
    .return-page .return-search select { max-width: none; }
}
</style>

<div class="page-content return-page">

    <section class="return-stats">
        <div class="return-card">
            <div class="stat-label">Kembali Hari Ini</div>
            <div class="stat-number"><?= number_format($stats['kembali_hari_ini']) ?></div>
            <div class="stat-note green">Transaksi selesai hari ini</div>
        </div>
        <div class="return-card">
            <div class="stat-label">Belum Jatuh Tempo</div>
            <div class="stat-number"><?= number_format($stats['jatuh_tempo']) ?></div>
            <div class="stat-note cyan">Menunggu pengembalian</div>
        </div>
        <div class="return-card">
            <div class="stat-label">Buku Terlambat</div>
            <div class="stat-number"><?= number_format($stats['terlambat']) ?></div>
            <div class="stat-note red">Perlu segera diproses</div>
        </div>
        <div class="return-card">
            <div class="stat-label">Estimasi Denda</div>
            <div class="stat-number" style="font-size:21px">
                <?= rupiah($stats['total_denda']) ?>
            </div>
            <div class="stat-note">Rp1.000 per hari keterlambatan</div>
        </div>
    </section>

    <div class="return-workspace">

        <div>
            <section class="return-panel">
                <h2>Buku Belum Kembali</h2>
                <p class="return-description">
                    Pilih transaksi untuk memproses pengembalian buku.
                </p>

                <form method="get" class="return-search">
                    <input type="text" name="cari"
                           placeholder="Cari judul buku, nama anggota, atau ID transaksi..."
                           value="<?= e($search) ?>">
                    <select name="filter">
                        <option value="semua" <?= $filter === 'semua' ? 'selected' : '' ?>>Semua</option>
                        <option value="jatuh_tempo" <?= $filter === 'jatuh_tempo' ? 'selected' : '' ?>>Belum Terlambat</option>
                        <option value="terlambat" <?= $filter === 'terlambat' ? 'selected' : '' ?>>Terlambat</option>
                    </select>
                    <button class="return-action primary" type="submit">Cari</button>
                </form>

                <div class="return-tabs">
                    <a class="<?= $filter === 'semua' ? 'active' : '' ?>"
                       href="?filter=semua">Semua</a>
                    <a class="<?= $filter === 'jatuh_tempo' ? 'active' : '' ?>"
                       href="?filter=jatuh_tempo">Belum Terlambat</a>
                    <a class="<?= $filter === 'terlambat' ? 'active' : '' ?>"
                       href="?filter=terlambat">Terlambat (<?= number_format($stats['terlambat']) ?>)</a>
                </div>

                <div class="return-table-wrap">
                    <table class="return-table">
                        <thead>
                            <tr>
                                <th>Buku / Peminjam</th>
                                <th>Jatuh Tempo</th>
                                <th>Terlambat</th>
                                <th>Estimasi Denda</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $jumlah = 0;
                        while ($r = $belumKembali->fetch_assoc()):
                            $jumlah++;
                            $hari = max(0, (int)$r['hari_terlambat']);
                            $terlambat = $hari > 0;
                        ?>
                            <tr class="<?= $selected && (int)$selected['id'] === (int)$r['id'] ? 'selected-row' : '' ?>">
                                <td>
                                    <span class="book-title"><?= e($r['judul']) ?></span>
                                    <span class="small-muted">
                                        <?= e($r['nama']) ?> · ID <?= (int)$r['id'] ?>
                                    </span>
                                </td>
                                <td><?= e($r['tgl_kembali']) ?></td>
                                <td>
                                    <span class="status-pill <?= $terlambat ? 'late' : '' ?>">
                                        <?= $terlambat ? $hari . ' hari' : '0 hari' ?>
                                    </span>
                                </td>
                                <td><?= rupiah($hari * 1000) ?></td>
                                <td>
                                    <a class="return-action <?= $terlambat ? 'primary' : '' ?>"
                                       href="?pilih=<?= (int)$r['id'] ?>&cari=<?= urlencode($search) ?>&filter=<?= urlencode($filter) ?>">
                                        Pilih
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if ($jumlah === 0): ?>
                            <tr>
                                <td colspan="5" class="empty-return">
                                    Tidak ada transaksi yang cocok.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="panel-foot">
                    <span>Menampilkan <?= $jumlah ?> transaksi</span>
                </div>
            </section>

            <section class="return-panel">
                <h2>Pengembalian Terkini</h2>
                <p class="return-description">
                    Riwayat buku yang sudah dikembalikan.
                </p>

                <div class="return-table-wrap">
                    <table class="return-table">
                        <thead>
                            <tr>
                                <th>Buku / Anggota</th>
                                <th>Waktu</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $riwayatCount = 0; ?>
                        <?php while ($r = $riwayat->fetch_assoc()): $riwayatCount++; ?>
                            <tr>
                                <td>
                                    <span class="book-title"><?= e($r['judul']) ?></span>
                                    <span class="small-muted"><?= e($r['nama']) ?></span>
                                </td>
                                <td><?= e($r['tanggal_dikembalikan'] ?? '-') ?></td>
                                <td><?= e($r['tgl_kembali']) ?></td>
                                <td><span class="status-pill done">Kembali</span></td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if ($riwayatCount === 0): ?>
                            <tr>
                                <td colspan="4" class="empty-return">Belum ada riwayat pengembalian.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <aside class="return-panel">
            <h2>Proses Pengembalian</h2>
            <p class="return-description">Periksa transaksi sebelum mengonfirmasi.</p>

            <?php if ($selected): ?>
                <div class="selected-book">
                    <h3><?= e($selected['judul']) ?></h3>
                    <p>
                        <?= e($selected['nama']) ?><br>
                        ID Transaksi: #<?= (int)$selected['id'] ?>
                    </p>
                </div>

                <div class="detail-line">
                    <span>Tanggal pinjam</span>
                    <strong><?= e($selected['tgl_pinjam']) ?></strong>
                </div>
                <div class="detail-line">
                    <span>Jatuh tempo</span>
                    <strong><?= e($selected['tgl_kembali']) ?></strong>
                </div>
                <div class="detail-line">
                    <span>Hari keterlambatan</span>
                    <strong class="<?= $hariTerlambat > 0 ? 'red' : 'green' ?>">
                        <?= $hariTerlambat ?> hari
                    </strong>
                </div>

                <div class="fine-box">
                    <h3>Rincian Denda</h3>
                    <div class="detail-line">
                        <span>Tarif per hari</span>
                        <strong>Rp1.000</strong>
                    </div>
                    <div class="detail-line">
                        <span>Denda keterlambatan</span>
                        <strong><?= rupiah($denda) ?></strong>
                    </div>
                    <div class="fine-total">
                        <span>Total estimasi</span>
                        <strong><?= rupiah($denda) ?></strong>
                    </div>
                </div>

                <form method="post" class="return-form"
                      onsubmit="return confirm('Konfirmasi buku sudah dikembalikan? Stok buku akan bertambah satu.')">
                    <input type="hidden" name="peminjaman_id"
                           value="<?= (int)$selected['id'] ?>">

                    <label for="tanggal_kembali_display">Tanggal pengembalian</label>
                    <input id="tanggal_kembali_display" type="date"
                           value="<?= e($today) ?>" readonly>

                    <label for="kondisi">Kondisi buku</label>
                    <select id="kondisi">
                        <option>Baik — tidak ada kerusakan</option>
                        <option>Rusak ringan</option>
                        <option>Rusak berat</option>
                    </select>

                    <label for="pembayaran">Pembayaran denda</label>
                    <select id="pembayaran">
                        <option>Tidak ada denda</option>
                        <option>Belum dibayar</option>
                        <option>Dibayar lunas</option>
                    </select>

                    <label for="catatan">Catatan petugas</label>
                    <textarea id="catatan" rows="2"
                              placeholder="Catatan kondisi buku (opsional)"></textarea>

                    <button class="confirm-return" type="submit" name="proses_kembali">
                        ✓ Konfirmasi Pengembalian
                    </button>
                </form>

                <p class="return-note">
                    Konfirmasi akan mengubah status transaksi menjadi Kembali
                    dan menambahkan satu stok buku. Rincian denda, kondisi,
                    dan pembayaran pada formulir ini belum disimpan ke database.
                </p>
            <?php else: ?>
                <div class="empty-return">
                    Tidak ada buku yang menunggu pengembalian.
                </div>
            <?php endif; ?>
        </aside>

    </div>
</div>

<?php require '../../partials/footer.php'; ?>
