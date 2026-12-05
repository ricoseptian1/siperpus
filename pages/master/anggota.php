
<?php
$title = 'Anggota';
$active = 'members';
$heading = 'Anggota';
$subtitle = 'Kelola keanggotaan dan pantau aktivitas peminjaman.';

require '../../partials/header.php';

$today = date('Y-m-d');

/* Hapus anggota */
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];

    try {
        $stmt = $conn->prepare('DELETE FROM anggota WHERE id=?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash('success', 'Data anggota berhasil dihapus.');
    } catch (Throwable $e) {
        flash('danger', 'Anggota tidak dapat dihapus karena masih digunakan dalam transaksi.');
    }

    header('Location: anggota.php');
    exit;
}

/* Tambah dan edit anggota */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $telp = trim($_POST['telp'] ?? '');

    if ($nama === '' || $kelas === '') {
        flash('danger', 'Nama dan kelas wajib diisi.');
    } else {
        try {
            if ($id > 0) {
                $stmt = $conn->prepare(
                    'UPDATE anggota SET nama=?, kelas=?, telp=? WHERE id=?'
                );
                $stmt->bind_param('sssi', $nama, $kelas, $telp, $id);
                $stmt->execute();
                flash('success', 'Data anggota berhasil diperbarui.');
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO anggota(nama,kelas,telp) VALUES(?,?,?)'
                );
                $stmt->bind_param('sss', $nama, $kelas, $telp);
                $stmt->execute();
                flash('success', 'Anggota berhasil ditambahkan.');
            }
        } catch (Throwable $e) {
            flash('danger', 'Data anggota gagal disimpan.');
        }
    }

    header('Location: anggota.php');
    exit;
}

/* Data edit */
$edit = null;

if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM anggota WHERE id=?');
    $stmt->bind_param('i', $idEdit);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

/* Pencarian dan filter */
$q = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? 'semua';

$where = [];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = '(a.nama LIKE ? OR a.kelas LIKE ? OR a.telp LIKE ?)';
    $keyword = '%' . $q . '%';
    array_push($params, $keyword, $keyword, $keyword);
    $types .= 'sss';
}

if ($filter === 'aktif') {
    $where[] = "EXISTS (
        SELECT 1 FROM peminjaman p
        WHERE p.anggota_id=a.id
          AND p.status IN ('Dipinjam','Terlambat')
    )";
} elseif ($filter === 'nonaktif') {
    $where[] = "NOT EXISTS (
        SELECT 1 FROM peminjaman p
        WHERE p.anggota_id=a.id
          AND p.status IN ('Dipinjam','Terlambat')
    )";
}

$sql = "
    SELECT a.*,
        (SELECT COUNT(*) FROM peminjaman p
         WHERE p.anggota_id=a.id) AS total_pinjam,
        (SELECT COUNT(*) FROM peminjaman p
         WHERE p.anggota_id=a.id
         AND p.status IN ('Dipinjam','Terlambat')) AS pinjaman_aktif
    FROM anggota a
";

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY a.id DESC';

$stmt = $conn->prepare($sql);

if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$members = [];
while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}

/* Statistik dari database */
$totalMembers = (int)$conn->query(
    'SELECT COUNT(*) AS total FROM anggota'
)->fetch_assoc()['total'];

$newToday = (int)$conn->query(
    'SELECT COUNT(*) AS total FROM anggota WHERE DATE(created_at)=CURDATE()'
)->fetch_assoc()['total'];

$borrowingMembers = (int)$conn->query("
    SELECT COUNT(DISTINCT anggota_id) AS total
    FROM peminjaman
    WHERE status IN ('Dipinjam','Terlambat')
")->fetch_assoc()['total'];

$withoutBorrowing = max(0, $totalMembers - $borrowingMembers);

/* Anggota yang ditampilkan di panel detail */
$selectedId = (int)($_GET['detail'] ?? 0);
$selected = null;

if ($selectedId > 0) {
    $stmt = $conn->prepare("
        SELECT a.*,
            (SELECT COUNT(*) FROM peminjaman p
             WHERE p.anggota_id=a.id) AS total_pinjam,
            (SELECT COUNT(*) FROM peminjaman p
             WHERE p.anggota_id=a.id
             AND p.status IN ('Dipinjam','Terlambat')) AS pinjaman_aktif
        FROM anggota a
        WHERE a.id=?
    ");
    $stmt->bind_param('i', $selectedId);
    $stmt->execute();
    $selected = $stmt->get_result()->fetch_assoc();
}

if (!$selected && count($members) > 0) {
    $selected = $members[0];
    $selectedId = (int)$selected['id'];
}

/* Riwayat anggota terbaru */
$recentMembers = $conn->query(
    'SELECT id,nama,kelas,created_at FROM anggota ORDER BY id DESC LIMIT 2'
);
?>

<style>
.member-page {
    color: #f3f1ff;
    padding-bottom: 25px;
}
.member-page * { box-sizing: border-box; }

.member-page .member-stats {
    display: grid;
    grid-template-columns: repeat(4,minmax(0,1fr));
    gap: 11px;
    margin-bottom: 15px;
}
.member-page .stat-card {
    min-width: 0;
    padding: 14px;
    min-height: 98px;
    border: 1px solid #3c3658;
    border-radius: 12px;
    background: linear-gradient(135deg,#211e33,#302b58);
}
.member-page .stat-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 7px;
    color: #aaa8c5;
    font-size: 11px;
    margin-bottom: 12px;
}
.member-page .stat-icon {
    display: grid;
    place-items: center;
    width: 27px;
    height: 27px;
    border-radius: 7px;
    background: #252a4c;
    color: #25cafa;
}
.member-page .stat-number {
    font-size: 23px;
    font-weight: 750;
    margin-bottom: 6px;
}
.member-page .stat-note {
    color: #9997b5;
    font-size: 10px;
}
.member-page .stat-note.red { color: #ff718e; }

.member-page .member-toolbar {
    display: flex;
    gap: 9px;
    margin-bottom: 15px;
}
.member-page .member-toolbar form {
    display: flex;
    flex: 1;
    min-width: 0;
    gap: 8px;
}
.member-page input,
.member-page select,
.member-page textarea {
    width: 100%;
    min-width: 0;
    padding: 10px 11px;
    border: 1px solid #48415f;
    border-radius: 8px;
    background: #211e35;
    color: #f3f1ff;
    font: inherit;
    font-size: 11px;
}
.member-page input::placeholder,
.member-page textarea::placeholder { color: #8986a5; }

.member-page .member-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 12px;
    border: 1px solid #49415f;
    border-radius: 8px;
    background: #2b2743;
    color: #f5f3ff;
    text-decoration: none;
    font-size: 11px;
    white-space: nowrap;
    cursor: pointer;
}
.member-page .member-btn.primary {
    border-color: #0ba9e8;
    background: #08a9e8;
    color: white;
}
.member-page .member-btn.outline { background: transparent; }
.member-page .member-btn.danger {
    color: #ff8099;
    border-color: #663c50;
}

.member-page .member-layout {
    display: grid;
    grid-template-columns: minmax(0,1.8fr) minmax(265px,.92fr);
    gap: 15px;
    align-items: start;
}
.member-page .member-panel {
    min-width: 0;
    padding: 15px;
    border: 1px solid #3b3553;
    border-radius: 13px;
    background: linear-gradient(135deg,#211e33,#282345);
    margin-bottom: 15px;
}
.member-page .panel-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 13px;
}
.member-page .panel-head h2 {
    margin: 0 0 5px;
    font-size: 15px;
}
.member-page .panel-head p {
    margin: 0;
    color: #a4a1bd;
    font-size: 11px;
}
.member-page .member-filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
    margin-bottom: 13px;
}
.member-page .member-filters a {
    padding: 7px 10px;
    color: #aaa8c5;
    font-size: 10px;
    text-decoration: none;
    border: 1px solid transparent;
    border-radius: 7px;
}
.member-page .member-filters a.active {
    color: #4acbff;
    background: #17374d;
    border-color: #235574;
}
.member-page .member-filters select {
    width: auto;
    max-width: 150px;
    margin-left: auto;
}

.member-page .table-scroll { overflow-x: auto; }
.member-page .member-table {
    width: 100%;
    min-width: 500px;
    border-collapse: collapse;
    font-size: 10px;
}
.member-page .member-table th {
    padding: 10px 9px;
    text-align: left;
    color: #aaa8c5;
    font-weight: 500;
    background: #29253e;
}
.member-page .member-table td {
    padding: 11px 9px;
    border-bottom: 1px solid #39344c;
    color: #e8e5f7;
}
.member-page .member-table tr.selected-row td {
    background: rgba(18,164,222,.13);
}
.member-page .member-table .muted {
    display: block;
    margin-top: 4px;
    color: #8986a5;
    font-size: 9px;
}
.member-page .member-table a {
    color: #3bcaff;
    text-decoration: none;
    white-space: nowrap;
}
.member-page .member-status {
    display: inline-block;
    padding: 5px 7px;
    border-radius: 5px;
    color: #27d6a0;
    background: #163e3b;
    font-size: 9px;
    white-space: nowrap;
}
.member-page .member-status.inactive {
    color: #ff829a;
    background: #49263a;
}
.member-page .member-status.borrowing {
    color: #ffcc6b;
    background: #463823;
}
.member-page .table-footer {
    margin-top: 13px;
    color: #9997b5;
    font-size: 10px;
}
.member-page .empty-state {
    padding: 25px !important;
    text-align: center;
    color: #aaa8c5 !important;
}

.member-page .detail-panel { padding: 15px; }
.member-page .detail-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
}
.member-page .detail-top h2 {
    margin: 0;
    font-size: 15px;
}
.member-page .profile {
    text-align: center;
    padding: 5px 0 16px;
}
.member-page .avatar-large {
    display: grid;
    place-items: center;
    width: 52px;
    height: 52px;
    margin: 0 auto 10px;
    border: 1px solid #315e94;
    border-radius: 50%;
    background: #243858;
    color: #39caff;
    font-size: 16px;
    font-weight: 700;
}
.member-page .profile h3 {
    margin: 0 0 6px;
    font-size: 14px;
}
.member-page .profile p {
    margin: 0 0 9px;
    color: #aaa8c5;
    font-size: 10px;
}
.member-page .detail-field { margin-bottom: 13px; }
.member-page .detail-label {
    display: block;
    margin-bottom: 6px;
    color: #aaa8c5;
    font-size: 10px;
}
.member-page .detail-value {
    overflow-wrap: anywhere;
    padding: 10px;
    border: 1px solid #49415f;
    border-radius: 7px;
    background: rgba(255,255,255,.035);
    font-size: 11px;
}
.member-page .detail-line {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 7px 0;
    font-size: 10px;
}
.member-page .detail-line span { color: #aaa8c5; }
.member-page .detail-line strong {
    text-align: right;
    overflow-wrap: anywhere;
}
.member-page .detail-summary {
    padding: 11px;
    margin: 13px 0;
    border-radius: 10px;
    background: rgba(255,255,255,.045);
}
.member-page .detail-actions {
    display: grid;
    gap: 8px;
    margin-top: 12px;
}
.member-page .recent-list {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 10px;
}
.member-page .recent-item {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 10px;
    border-radius: 9px;
    background: rgba(255,255,255,.035);
    min-width: 0;
}
.member-page .avatar-small {
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #30375c;
    color: #79b9ff;
    font-size: 10px;
    font-weight: 700;
}
.member-page .recent-name {
    font-size: 11px;
    font-weight: 600;
    overflow-wrap: anywhere;
}
.member-page .recent-meta {
    margin-top: 4px;
    color: #9997b5;
    font-size: 9px;
}

.member-page .member-form-grid {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 12px;
}
.member-page .member-form-grid label {
    display: block;
    color: #aaa8c5;
    font-size: 11px;
    margin-bottom: 7px;
}
.member-page .member-form-actions {
    display: flex;
    align-items: end;
    gap: 8px;
}

@media (max-width: 1000px) {
    .member-page .member-layout {
        grid-template-columns: minmax(0,1fr);
    }
}
@media (max-width: 650px) {
    .member-page .member-stats {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }
    .member-page .member-toolbar {
        flex-direction: column;
    }
    .member-page .member-toolbar form {
        width: 100%;
    }
    .member-page .recent-list {
        grid-template-columns: 1fr;
    }
    .member-page .member-form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="page-content member-page">

    <section class="member-stats">
        <div class="stat-card">
            <div class="stat-head">
                <span>Total Anggota</span><span class="stat-icon">♧</span>
            </div>
            <div class="stat-number"><?= number_format($totalMembers) ?></div>
            <div class="stat-note">Seluruh anggota terdaftar</div>
        </div>

        <div class="stat-card">
            <div class="stat-head">
                <span>Anggota Baru Hari Ini</span><span class="stat-icon">＋</span>
            </div>
            <div class="stat-number"><?= number_format($newToday) ?></div>
            <div class="stat-note">Pendaftaran hari ini</div>
        </div>

        <div class="stat-card">
            <div class="stat-head">
                <span>Sedang Meminjam</span><span class="stat-icon">▣</span>
            </div>
            <div class="stat-number"><?= number_format($borrowingMembers) ?></div>
            <div class="stat-note">Anggota dengan pinjaman aktif</div>
        </div>

        <div class="stat-card">
            <div class="stat-head">
                <span>Belum Meminjam</span><span class="stat-icon">♙</span>
            </div>
            <div class="stat-number"><?= number_format($withoutBorrowing) ?></div>
            <div class="stat-note">Belum memiliki pinjaman aktif</div>
        </div>
    </section>

    <div class="member-toolbar">
        <form method="get">
            <input type="text" name="q" value="<?= e($q) ?>"
                   placeholder="Cari nama, kelas, nomor anggota atau telepon...">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <button class="member-btn outline" type="submit">⌕ Cari</button>
        </form>

        <a class="member-btn primary" href="?form=1">＋ Tambah Anggota</a>
    </div>

    <?php if (isset($_GET['form']) || $edit): ?>
        <section class="member-panel">
            <div class="panel-head">
                <div>
                    <h2><?= $edit ? 'Edit Anggota' : 'Pendaftaran Anggota Baru' ?></h2>
                    <p>Isi informasi anggota perpustakaan.</p>
                </div>
                <a class="member-btn outline" href="anggota.php">Batal</a>
            </div>

            <form method="post" class="member-form-grid">
                <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">

                <div>
                    <label>Nama Lengkap</label>
                    <input name="nama" required value="<?= e($edit['nama'] ?? '') ?>"
                           placeholder="Masukkan nama lengkap">
                </div>

                <div>
                    <label>Kelas / Jenis Anggota</label>
                    <input name="kelas" required value="<?= e($edit['kelas'] ?? '') ?>"
                           placeholder="Contoh: VI A atau Umum">
                </div>

                <div>
                    <label>Nomor Telepon</label>
                    <input name="telp" value="<?= e($edit['telp'] ?? '') ?>"
                           placeholder="Nomor telepon anggota">
                </div>

                <div class="member-form-actions">
                    <button type="submit" class="member-btn primary">Simpan Anggota</button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <div class="member-layout">
        <div>
            <section class="member-panel">
                <div class="panel-head">
                    <div>
                        <h2>Daftar Anggota</h2>
                        <p><?= count($members) ?> anggota ditemukan</p>
                    </div>
                </div>

                <nav class="member-filters">
                    <a class="<?= $filter === 'semua' ? 'active' : '' ?>"
                       href="?filter=semua">Semua</a>
                    <a class="<?= $filter === 'aktif' ? 'active' : '' ?>"
                       href="?filter=aktif">Sedang Meminjam</a>
                    <a class="<?= $filter === 'nonaktif' ? 'active' : '' ?>"
                       href="?filter=nonaktif">Tidak Meminjam</a>
                </nav>

                <div class="table-scroll">
                    <table class="member-table">
                        <thead>
                            <tr>
                                <th>Nama / Nomor Anggota</th>
                                <th>Kelas</th>
                                <th>Pinjaman</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($members): ?>
                            <?php foreach ($members as $a):
                                $hasLoan = (int)$a['pinjaman_aktif'] > 0;
                                $isSelected = $selected && (int)$selected['id'] === (int)$a['id'];
                            ?>
                                <tr class="<?= $isSelected ? 'selected-row' : '' ?>">
                                    <td>
                                        <strong><?= e($a['nama']) ?></strong>
                                        <span class="muted">
                                            AGT-<?= str_pad((string)$a['id'], 4, '0', STR_PAD_LEFT) ?>
                                            · <?= e($a['telp'] ?: 'Telepon belum diisi') ?>
                                        </span>
                                    </td>
                                    <td><?= e($a['kelas']) ?></td>
                                    <td><?= (int)$a['pinjaman_aktif'] ?> buku</td>
                                    <td>
                                        <span class="member-status <?= $hasLoan ? 'borrowing' : '' ?>">
                                            <?= $hasLoan ? 'Meminjam' : 'Terdaftar' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?<?= http_build_query([
                                            'q' => $q,
                                            'filter' => $filter,
                                            'detail' => $a['id']
                                        ]) ?>">Detail →</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-state">Data anggota belum tersedia.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    Menampilkan <?= count($members) ?> anggota dari <?= $totalMembers ?> anggota terdaftar.
                </div>
            </section>

            <section class="member-panel">
                <div class="panel-head">
                    <div>
                        <h2>Pendaftaran Terbaru</h2>
                        <p>Anggota yang terakhir ditambahkan.</p>
                    </div>
                </div>

                <div class="recent-list">
                    <?php
                    $hasRecent = false;
                    while ($recent = $recentMembers->fetch_assoc()):
                        $hasRecent = true;
                        $initials = strtoupper(substr($recent['nama'], 0, 1));
                    ?>
                        <div class="recent-item">
                            <div class="avatar-small"><?= e($initials) ?></div>
                            <div>
                                <div class="recent-name"><?= e($recent['nama']) ?></div>
                                <div class="recent-meta">
                                    AGT-<?= str_pad((string)$recent['id'], 4, '0', STR_PAD_LEFT) ?>
                                    · <?= e($recent['kelas']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>

                    <?php if (!$hasRecent): ?>
                        <div class="empty-state">Belum ada anggota.</div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <aside class="member-panel detail-panel">
            <div class="detail-top">
                <h2>Detail Anggota</h2>
                <?php if ($selected): ?>
                    <a class="member-btn outline"
                       href="?edit=<?= (int)$selected['id'] ?>">✎ Edit</a>
                <?php endif; ?>
            </div>

            <?php if ($selected): ?>
                <div class="profile">
                    <div class="avatar-large">
                        <?= e(strtoupper(substr($selected['nama'], 0, 2))) ?>
                    </div>
                    <h3><?= e($selected['nama']) ?></h3>
                    <p>
                        AGT-<?= str_pad((string)$selected['id'], 4, '0', STR_PAD_LEFT) ?>
                        · <?= e($selected['kelas']) ?>
                    </p>
                    <span class="member-status">Anggota terdaftar</span>
                </div>

                <div class="detail-field">
                    <span class="detail-label">Nama lengkap</span>
                    <div class="detail-value"><?= e($selected['nama']) ?></div>
                </div>

                <div class="detail-field">
                    <span class="detail-label">Kelas / Jenis anggota</span>
                    <div class="detail-value"><?= e($selected['kelas']) ?></div>
                </div>

                <div class="detail-field">
                    <span class="detail-label">Nomor telepon</span>
                    <div class="detail-value">
                        <?= e($selected['telp'] ?: 'Belum diisi') ?>
                    </div>
                </div>

                <div class="detail-line">
                    <span>Tanggal terdaftar</span>
                    <strong>
                        <?= !empty($selected['created_at'])
                            ? date('d M Y', strtotime($selected['created_at']))
                            : '-' ?>
                    </strong>
                </div>

                <div class="detail-summary">
                    <div class="detail-line">
                        <span>Total transaksi pinjaman</span>
                        <strong><?= (int)$selected['total_pinjam'] ?> kali</strong>
                    </div>
                    <div class="detail-line">
                        <span>Pinjaman aktif</span>
                        <strong><?= (int)$selected['pinjaman_aktif'] ?> transaksi</strong>
                    </div>
                </div>

                <div class="detail-actions">
                    <a class="member-btn primary"
                       href="../transaksi/peminjaman.php">＋ Buat Peminjaman</a>

                    <a class="member-btn outline"
                       href="?hapus=<?= (int)$selected['id'] ?>"
                       data-confirm="Yakin ingin menghapus anggota ini?">Hapus Anggota</a>
                </div>

                <p class="stat-note" style="margin-top:12px;line-height:1.6;">
                    Data anggota dapat diperbarui melalui tombol Edit.
                    Anggota yang masih memiliki transaksi tidak dapat dihapus.
                </p>
            <?php else: ?>
                <div class="empty-state">Pilih anggota dari daftar untuk melihat detailnya.</div>
            <?php endif; ?>
        </aside>
    </div>
</div>

<?php require '../../partials/footer.php'; ?>
