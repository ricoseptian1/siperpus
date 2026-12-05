
<?php
$title = 'Peminjaman';
$active = 'borrow';
$heading = 'Peminjaman';
$subtitle = 'Kelola transaksi dan catat peminjaman buku baru.';

require '../../partials/header.php';

$today = date('Y-m-d');

/* Nama file disesuaikan dengan folder assets/img */
$coverMap = [
    'Atomic Habits' => 'atomic habits.jpg',
    'Filosofi Teras' => 'filosofi teras.jpg',
    'Laut Bercerita' => 'laut bercerita.jpg',
    'Negeri 5 Menara' => 'negeri 5 menara.jpg'
];

/* Proses penyimpanan peminjaman */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_peminjaman'])) {
    $bukuId = (int)($_POST['buku_id'] ?? 0);
    $anggotaId = (int)($_POST['anggota_id'] ?? 0);
    $tglPinjam = $_POST['tgl_pinjam'] ?? '';
    $tglKembali = $_POST['tgl_kembali'] ?? '';

    if (!$bukuId || !$anggotaId || !$tglPinjam || !$tglKembali) {
        flash('danger', 'Lengkapi semua data peminjaman.');
    } elseif ($tglKembali < $tglPinjam) {
        flash('danger', 'Tanggal jatuh tempo tidak boleh sebelum tanggal pinjam.');
    } else {
        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                'SELECT stok FROM buku WHERE id = ? FOR UPDATE'
            );
            $stmt->bind_param('i', $bukuId);
            $stmt->execute();
            $buku = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $stmt = $conn->prepare(
                'SELECT id FROM anggota WHERE id = ?'
            );
            $stmt->bind_param('i', $anggotaId);
            $stmt->execute();
            $anggota = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$buku || (int)$buku['stok'] < 1) {
                throw new Exception('Stok buku tidak tersedia.');
            }

            if (!$anggota) {
                throw new Exception('Anggota tidak ditemukan.');
            }

            $stmt = $conn->prepare(
                "INSERT INTO peminjaman
                (buku_id, anggota_id, tgl_pinjam, tgl_kembali, status)
                VALUES (?, ?, ?, ?, 'Dipinjam')"
            );
            $stmt->bind_param(
                'iiss',
                $bukuId,
                $anggotaId,
                $tglPinjam,
                $tglKembali
            );
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare(
                'UPDATE buku SET stok = stok - 1 WHERE id = ?'
            );
            $stmt->bind_param('i', $bukuId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            flash('success', 'Peminjaman berhasil disimpan dan stok diperbarui.');
        } catch (Throwable $e) {
            $conn->rollback();
            flash('danger', 'Peminjaman gagal: ' . $e->getMessage());
        }
    }

    header('Location: peminjaman.php');
    exit;
}

/* Statistik */
$stats = $conn->query("
    SELECT
        SUM(CASE WHEN status IN ('Dipinjam','Terlambat')
            THEN 1 ELSE 0 END) AS aktif,
        SUM(CASE WHEN tgl_pinjam = CURDATE()
            THEN 1 ELSE 0 END) AS hari_ini,
        SUM(CASE WHEN status != 'Kembali'
            AND tgl_kembali = CURDATE()
            THEN 1 ELSE 0 END) AS jatuh_tempo,
        SUM(CASE WHEN status != 'Kembali'
            AND tgl_kembali < CURDATE()
            THEN 1 ELSE 0 END) AS terlambat
    FROM peminjaman
")->fetch_assoc();

$activeCount = (int)($stats['aktif'] ?? 0);
$todayCount = (int)($stats['hari_ini'] ?? 0);
$dueCount = (int)($stats['jatuh_tempo'] ?? 0);
$lateCount = (int)($stats['terlambat'] ?? 0);

$books = $conn->query(
    'SELECT id, judul, stok FROM buku WHERE stok > 0 ORDER BY judul'
);

$members = $conn->query(
    'SELECT id, nama, kelas FROM anggota ORDER BY nama'
);

/* Pencarian dan filter */
$search = trim($_GET['cari'] ?? '');
$filter = $_GET['filter'] ?? 'semua';

$sql = "
    SELECT p.*, b.judul, a.nama
    FROM peminjaman p
    JOIN buku b ON b.id = p.buku_id
    JOIN anggota a ON a.id = p.anggota_id
    WHERE p.status != 'Kembali'
";

if ($search !== '') {
    $sql .= " AND (
        b.judul LIKE ?
        OR a.nama LIKE ?
        OR CAST(p.id AS CHAR) LIKE ?
    )";
}

if ($filter === 'terlambat') {
    $sql .= " AND p.tgl_kembali < CURDATE()";
} elseif ($filter === 'aktif') {
    $sql .= " AND p.tgl_kembali >= CURDATE()";
}

$sql .= ' ORDER BY p.id DESC';

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $keyword = '%' . $search . '%';
    $stmt->bind_param('sss', $keyword, $keyword, $keyword);
}

$stmt->execute();
$data = $stmt->get_result();
$rowCount = $data->num_rows;

$dueToday = (int)$conn->query("
    SELECT COUNT(*) AS total
    FROM peminjaman
    WHERE status != 'Kembali'
      AND tgl_kembali <= CURDATE()
")->fetch_assoc()['total'];
?>

<style>
.borrow-page {
    color: #f2f1ff;
    padding-bottom: 28px;
}
.borrow-page * { box-sizing: border-box; }

.borrow-page .borrow-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}
.borrow-page .borrow-card,
.borrow-page .borrow-panel {
    min-width: 0;
    background: linear-gradient(135deg, #211e35, #29254b);
    border: 1px solid #3b3655;
    border-radius: 13px;
    padding: 16px;
}
.borrow-page .borrow-card { min-height: 105px; }
.borrow-page .stat-label {
    color: #aaa9c5;
    font-size: 12px;
    margin-bottom: 12px;
}
.borrow-page .stat-value {
    font-size: 25px;
    font-weight: 750;
    margin-bottom: 7px;
}
.borrow-page .stat-note {
    color: #9997b5;
    font-size: 11px;
}
.borrow-page .green { color: #21d6a0; }
.borrow-page .cyan { color: #22c8f4; }
.borrow-page .red { color: #ff6487; }

.borrow-page .borrow-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(285px, .9fr);
    gap: 15px;
    align-items: start;
}
.borrow-page .borrow-panel { margin-bottom: 15px; }
.borrow-page .borrow-panel h2 {
    margin: 0 0 6px;
    font-size: 17px;
}
.borrow-page .panel-description {
    margin: 0 0 15px;
    color: #aaa8c4;
    font-size: 12px;
}
.borrow-page input,
.borrow-page select,
.borrow-page textarea {
    width: 100%;
    min-width: 0;
    padding: 10px 11px;
    border: 1px solid #49415f;
    border-radius: 8px;
    background: #211e35;
    color: #f2f1ff;
    font: inherit;
    font-size: 12px;
}
.borrow-page input::placeholder,
.borrow-page textarea::placeholder { color: #8987a5; }

.borrow-page .borrow-search {
    display: flex;
    gap: 8px;
    margin-bottom: 12px;
}
.borrow-page .borrow-search input { flex: 1; }
.borrow-page .borrow-search button {
    padding: 9px 12px;
    border: 1px solid #4f5fff;
    border-radius: 8px;
    background: #565cff;
    color: white;
    cursor: pointer;
}
.borrow-page .borrow-filters {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
    margin-bottom: 12px;
}
.borrow-page .borrow-filters a {
    padding: 7px 10px;
    color: #aaa8c4;
    font-size: 11px;
    text-decoration: none;
    border-radius: 7px;
}
.borrow-page .borrow-filters a.active {
    color: #45caff;
    border: 1px solid #235c81;
    background: #18354a;
}
.borrow-page .table-scroll { overflow-x: auto; }
.borrow-page .borrow-table {
    width: 100%;
    min-width: 500px;
    border-collapse: collapse;
    font-size: 11px;
}
.borrow-page .borrow-table th {
    text-align: left;
    color: #aaa8c4;
    font-weight: 500;
    background: #28253d;
    padding: 11px 9px;
}
.borrow-page .borrow-table td {
    padding: 12px 9px;
    border-bottom: 1px solid #39354c;
    color: #e5e3f7;
}
.borrow-page .book-name { font-weight: 650; }
.borrow-page .small-text {
    display: block;
    color: #9997b5;
    font-size: 10px;
    margin-top: 4px;
}
.borrow-page .status {
    display: inline-block;
    border-radius: 6px;
    padding: 5px 7px;
    white-space: nowrap;
    font-size: 10px;
    background: #493b25;
    color: #ffc857;
}
.borrow-page .status.late {
    background: #48253c;
    color: #ff6d91;
}
.borrow-page .table-footer {
    margin-top: 12px;
    color: #9997b5;
    font-size: 11px;
}
.borrow-page .form-field { margin-bottom: 13px; }
.borrow-page .form-field label {
    display: block;
    margin-bottom: 7px;
    color: #aaa8c4;
    font-size: 11px;
}
.borrow-page .member-hint {
    color: #9997b5;
    font-size: 10px;
    line-height: 1.6;
    margin-top: 7px;
}
.borrow-page .member-status {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin: 12px 0 20px;
    font-size: 11px;
    color: #aaa8c4;
}
.borrow-page .member-status span:first-child {
    color: #21d6a0;
    background: #173d42;
    padding: 7px 10px;
    border-radius: 7px;
}

/* Sampul buku */
.borrow-page .selected-book-card {
    display: flex;
    align-items: center;
    gap: 14px;
    margin: 12px 0 20px;
    padding: 12px;
    border: 1px solid #514563;
    border-radius: 12px;
    background: linear-gradient(110deg, #29243e, #42304c);
}
.borrow-page .selected-book-card img {
    width: 58px;
    height: 78px;
    object-fit: cover;
    border-radius: 6px;
    background: #373449;
    flex-shrink: 0;
}
.borrow-page .selected-book-info {
    flex: 1;
    min-width: 0;
}
.borrow-page .selected-book-info strong {
    display: block;
    font-size: 13px;
    margin-bottom: 7px;
}
.borrow-page .selected-book-info small {
    display: block;
    color: #aaa8c4;
    font-size: 11px;
    margin-bottom: 6px;
}
.borrow-page .selected-book-info span {
    color: #21d6a0;
    font-size: 11px;
}

.borrow-page .date-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}
.borrow-page .date-fields .form-field { min-width: 0; }
.borrow-page .borrow-note { margin-top: 17px; }
.borrow-page .borrow-summary {
    padding: 15px 18px;
    background: rgba(255,255,255,.045);
    border: 0;
    border-radius: 12px;
    margin: 14px 0;
}
.borrow-page .summary-line {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 7px 0;
    font-size: 11px;
}
.borrow-page .summary-line span { color: #aaa8c4; }
.borrow-page .summary-line strong {
    text-align: right;
    overflow-wrap: anywhere;
}
.borrow-page .borrow-submit {
    width: 100%;
    padding: 12px;
    border: 0;
    border-radius: 8px;
    color: white;
    background: linear-gradient(90deg, #0c9de1, #13b5e8);
    font-weight: 700;
    cursor: pointer;
}
.borrow-page .reset-link {
    display: block;
    margin-top: 9px;
    padding: 10px;
    border: 1px solid #49415f;
    border-radius: 8px;
    text-align: center;
    color: #c4c1d9;
    text-decoration: none;
    font-size: 11px;
}
.borrow-page .due-notice {
    border: 1px solid #244a6a;
    border-radius: 10px;
    padding: 13px 14px;
    background: linear-gradient(110deg, #102f49, #171e38);
    margin-top: 15px;
}
.borrow-page .due-notice strong {
    display: block;
    color: #e7f6ff;
    font-size: 12px;
    margin-bottom: 5px;
}
.borrow-page .due-notice p {
    color: #a5bdd0;
    font-size: 11px;
    line-height: 1.6;
    margin: 0;
}
.borrow-page .empty-row {
    text-align: center;
    color: #aaa8c4 !important;
    padding: 22px !important;
}
@media (max-width: 1050px) {
    .borrow-page .borrow-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .borrow-page .borrow-layout {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (max-width: 560px) {
    .borrow-page .borrow-stats { gap: 8px; }
    .borrow-page .borrow-card { padding: 12px; }
    .borrow-page .stat-value { font-size: 21px; }
    .borrow-page .borrow-search { flex-direction: column; }
}
@media (max-width: 480px) {
    .borrow-page .date-fields {
        grid-template-columns: 1fr;
        gap: 0;
    }
}
</style>

<div class="page-content borrow-page">

    <section class="borrow-stats">
        <div class="borrow-card">
            <div class="stat-label">Peminjaman Aktif</div>
            <div class="stat-value"><?= number_format($activeCount) ?></div>
            <div class="stat-note">Buku belum dikembalikan</div>
        </div>
        <div class="borrow-card">
            <div class="stat-label">Peminjaman Hari Ini</div>
            <div class="stat-value"><?= number_format($todayCount) ?></div>
            <div class="stat-note green">Transaksi hari ini</div>
        </div>
        <div class="borrow-card">
            <div class="stat-label">Jatuh Tempo Hari Ini</div>
            <div class="stat-value"><?= number_format($dueCount) ?></div>
            <div class="stat-note cyan">Perlu dipantau</div>
        </div>
        <div class="borrow-card">
            <div class="stat-label">Buku Terlambat</div>
            <div class="stat-value"><?= number_format($lateCount) ?></div>
            <div class="stat-note red">Perlu tindak lanjut</div>
        </div>
    </section>

    <div class="borrow-layout">
        <div>
            <section class="borrow-panel">
                <h2>Daftar Peminjaman</h2>
                <p class="panel-description">
                    Cari transaksi dan pantau status peminjaman buku.
                </p>

                <form method="get" class="borrow-search">
                    <input type="text" name="cari"
                           placeholder="Cari ID transaksi, anggota atau judul buku..."
                           value="<?= e($search) ?>">
                    <button type="submit">Cari</button>
                </form>

                <nav class="borrow-filters">
                    <a class="<?= $filter === 'semua' ? 'active' : '' ?>"
                       href="?filter=semua">Semua</a>
                    <a class="<?= $filter === 'aktif' ? 'active' : '' ?>"
                       href="?filter=aktif">Aktif</a>
                    <a class="<?= $filter === 'terlambat' ? 'active' : '' ?>"
                       href="?filter=terlambat">Terlambat</a>
                </nav>

                <div class="table-scroll">
                    <table class="borrow-table">
                        <thead>
                            <tr>
                                <th>Buku / Transaksi</th>
                                <th>Peminjam</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($r = $data->fetch_assoc()):
                            $isLate = $r['tgl_kembali'] < $today;
                            $statusLabel = $isLate ? 'Terlambat' : 'Dipinjam';
                        ?>
                            <tr>
                                <td>
                                    <span class="book-name"><?= e($r['judul']) ?></span>
                                    <span class="small-text">
                                        PJM-<?= str_pad((string)$r['id'], 5, '0', STR_PAD_LEFT) ?>
                                    </span>
                                </td>
                                <td><?= e($r['nama']) ?></td>
                                <td><?= e($r['tgl_kembali']) ?></td>
                                <td>
                                    <span class="status <?= $isLate ? 'late' : '' ?>">
                                        <?= e($statusLabel) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if ($rowCount === 0): ?>
                            <tr>
                                <td colspan="4" class="empty-row">
                                    Tidak ada peminjaman yang cocok.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    Menampilkan <?= $rowCount ?> transaksi belum dikembalikan.
                </div>
            </section>

            <div class="due-notice">
                <strong>ⓘ <?= number_format($dueToday) ?> transaksi jatuh tempo hari ini atau sebelumnya</strong>
                <p>
                    Periksa transaksi yang melewati tanggal jatuh tempo dan hubungi
                    anggota agar buku dikembalikan tepat waktu.
                </p>
            </div>
        </div>

        <aside class="borrow-panel">
            <h2>Peminjaman Baru</h2>
            <p class="panel-description">
                Pilih anggota dan buku yang akan dipinjam.
            </p>

            <form method="post" id="borrowForm">
                <div class="form-field">
                    <label for="anggota_id">Anggota peminjam</label>
                    <select name="anggota_id" id="anggota_id" required>
                        <option value="">Pilih anggota</option>
                        <?php while ($a = $members->fetch_assoc()): ?>
                            <option value="<?= (int)$a['id'] ?>">
                                <?= e($a['nama']) ?> · AGT-<?= str_pad((string)$a['id'], 4, '0', STR_PAD_LEFT) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <div class="member-status">
                        <span>Anggota aktif</span>
                        <span>1 buku dipilih</span>
                    </div>
                </div>

                <div class="form-field">
                    <label for="buku_id">Tambah buku</label>
                    <select name="buku_id" id="buku_id" required>
                        <option value="">Pilih atau cari buku...</option>
                        <?php while ($b = $books->fetch_assoc()):
                            $cover = $coverMap[$b['judul']] ?? '';
                        ?>
                            <option
                                value="<?= (int)$b['id'] ?>"
                                data-stok="<?= (int)$b['stok'] ?>"
                                data-cover="<?= e($cover) ?>"
                                data-title="<?= e($b['judul']) ?>"
                            >
                                <?= e($b['judul']) ?> — stok <?= (int)$b['stok'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <div id="selectedBookCard" class="selected-book-card" style="display:none;">
                        <img id="selectedBookCover" src="" alt="Sampul buku">
                        <div class="selected-book-info">
                            <strong id="selectedBookTitle"></strong>
                            <small id="selectedBookCode"></small>
                            <span id="selectedBookStock"></span>
                        </div>
                    </div>
                </div>

                <div class="date-fields">
                    <div class="form-field">
                        <label for="tgl_pinjam">Tanggal pinjam</label>
                        <input type="date" name="tgl_pinjam" id="tgl_pinjam"
                               value="<?= e($today) ?>" required>
                    </div>
                    <div class="form-field">
                        <label for="tgl_kembali">Jatuh tempo</label>
                        <input type="date" name="tgl_kembali" id="tgl_kembali"
                               value="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>" required>
                    </div>
                </div>

                <div class="form-field borrow-note">
                    <label for="catatan_peminjaman">Catatan (opsional)</label>
                    <textarea id="catatan_peminjaman" rows="2"
                              placeholder="Kondisi buku baik, lengkap."></textarea>
                </div>

                <div class="borrow-summary">
                    <div class="summary-line">
                        <span>Jumlah buku</span>
                        <strong>1 buku</strong>
                    </div>
                    <div class="summary-line">
                        <span>Lama peminjaman</span>
                        <strong id="summaryDays">7 hari</strong>
                    </div>
                    <div class="summary-line">
                        <span>Batas peminjaman</span>
                        <strong>3 buku / anggota</strong>
                    </div>
                </div>

                <p class="member-hint">
                    Denda keterlambatan mengikuti aturan perpustakaan.
                    Pastikan tanggal jatuh tempo sudah benar.
                </p>

                <button class="borrow-submit" type="submit" name="simpan_peminjaman">
                    ✓ Simpan Peminjaman
                </button>
                <a class="reset-link" href="peminjaman.php">Kosongkan Formulir</a>
            </form>
        </aside>
    </div>
</div>

<script>
(function () {
    const bookSelect = document.getElementById('buku_id');
    const coverCard = document.getElementById('selectedBookCard');
    const coverImage = document.getElementById('selectedBookCover');
    const coverTitle = document.getElementById('selectedBookTitle');
    const coverCode = document.getElementById('selectedBookCode');
    const coverStock = document.getElementById('selectedBookStock');

    const startDate = document.getElementById('tgl_pinjam');
    const endDate = document.getElementById('tgl_kembali');
    const summaryDays = document.getElementById('summaryDays');

    function updateBook() {
        const option = bookSelect.options[bookSelect.selectedIndex];

        if (!option || !option.value) {
            coverCard.style.display = 'none';
            return;
        }

        const filename = option.dataset.cover || '';
        coverTitle.textContent = option.dataset.title || option.text;
        coverCode.textContent = 'Kode buku: BK-' +
            String(option.value).padStart(4, '0');
        coverStock.textContent = 'Tersedia · Stok ' +
            (option.dataset.stok || '0');

        if (!filename) {
            coverCard.style.display = 'none';
            return;
        }

        coverImage.onerror = function () {
            coverCard.style.display = 'none';
        };
        coverImage.onload = function () {
            coverCard.style.display = 'flex';
        };

        coverImage.src = '/si-perpus/assets/img/' +
            filename.split('/').map(encodeURIComponent).join('/');
    }

    function updateDuration() {
        if (!startDate.value || !endDate.value) return;

        const start = new Date(startDate.value + 'T00:00:00');
        const end = new Date(endDate.value + 'T00:00:00');
        const days = Math.round((end - start) / 86400000);

        summaryDays.textContent =
            days >= 0 ? days + ' hari' : 'Tanggal tidak valid';
    }

    bookSelect.addEventListener('change', updateBook);
    startDate.addEventListener('change', updateDuration);
    endDate.addEventListener('change', updateDuration);

    document.getElementById('borrowForm').addEventListener('submit', function (event) {
        if (endDate.value < startDate.value) {
            event.preventDefault();
            alert('Tanggal jatuh tempo tidak boleh sebelum tanggal pinjam.');
        }
    });

    updateBook();
    updateDuration();
})();
</script>

<?php require '../../partials/footer.php'; ?>
