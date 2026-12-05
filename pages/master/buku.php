<?php
$title = 'Katalog Buku';
$active = 'books';
$heading = 'Katalog Buku';
$subtitle = 'Temukan dan kelola seluruh koleksi perpustakaan.';

require '../../partials/header.php';


$coverMap = [
    'Atomic Habits' => 'atomic habits.jpg',
    'Filosofi Teras' => 'filosofi teras.jpg',
    'Laut Bercerita' => 'laut bercerita.jpg',
    'Negeri 5 Menara' => 'negeri 5 menara.jpg',
    'Bumi' => 'bumi.jpg',
    'Laskar Pelangi' => 'laskar pelangi.jpg'
];


/* Proses hapus buku */
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    try {
        $stmt = $conn->prepare('DELETE FROM buku WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();

        flash('success', 'Buku berhasil dihapus.');
    } catch (Throwable $e) {
        flash('danger', 'Buku tidak dapat dihapus karena masih digunakan dalam transaksi.');
    }

    header('Location: buku.php');
    exit;
}

/* Proses tambah dan edit buku */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $stok = max(0, (int) ($_POST['stok'] ?? 0));
    $tahun = (int) ($_POST['tahun'] ?? date('Y'));

    if ($judul === '' || $penulis === '' || $kategori === '') {
        flash('danger', 'Semua data buku wajib diisi.');
    } elseif ($tahun < 1900 || $tahun > 2100) {
        flash('danger', 'Tahun terbit tidak valid.');
    } else {
        try {
            if ($id > 0) {
                $stmt = $conn->prepare(
                    'UPDATE buku
                     SET judul=?, penulis=?, kategori=?, stok=?, tahun=?
                     WHERE id=?'
                );
                $stmt->bind_param(
                    'sssiii',
                    $judul,
                    $penulis,
                    $kategori,
                    $stok,
                    $tahun,
                    $id
                );
                $stmt->execute();

                flash('success', 'Data buku berhasil diperbarui.');
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO buku (judul, penulis, kategori, stok, tahun)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'sssii',
                    $judul,
                    $penulis,
                    $kategori,
                    $stok,
                    $tahun
                );
                $stmt->execute();

                flash('success', 'Buku berhasil ditambahkan.');
            }
        } catch (Throwable $e) {
            flash('danger', 'Data buku gagal disimpan.');
        }
    }

    header('Location: buku.php');
    exit;
}

/* Data untuk form edit */
$edit = null;

if (isset($_GET['edit'])) {
    $idEdit = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM buku WHERE id=?');
    $stmt->bind_param('i', $idEdit);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

/* Filter katalog */
$q = trim($_GET['q'] ?? '');
$kategoriFilter = trim($_GET['kategori'] ?? '');
$sort = $_GET['sort'] ?? 'terbaru';

$where = [];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = '(judul LIKE ? OR penulis LIKE ? OR kategori LIKE ?)';
    $keyword = '%' . $q . '%';
    array_push($params, $keyword, $keyword, $keyword);
    $types .= 'sss';
}

if ($kategoriFilter !== '') {
    $where[] = 'kategori = ?';
    $params[] = $kategoriFilter;
    $types .= 's';
}

$sql = 'SELECT * FROM buku';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

switch ($sort) {
    case 'judul':
        $sql .= ' ORDER BY judul ASC';
        break;
    case 'tahun':
        $sql .= ' ORDER BY tahun DESC';
        break;
    case 'stok':
        $sql .= ' ORDER BY stok DESC';
        break;
    default:
        $sql .= ' ORDER BY id DESC';
}

$stmt = $conn->prepare($sql);

if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$data = $stmt->get_result();

$books = [];

while ($row = $data->fetch_assoc()) {
    $books[] = $row;
}

/* Statistik katalog */
$stat = $conn->query("
    SELECT
        COUNT(*) AS total_buku,
        COALESCE(SUM(stok), 0) AS stok_total,
        COUNT(DISTINCT kategori) AS total_kategori
    FROM buku
")->fetch_assoc();

$dipinjam = (int) $conn->query("
    SELECT COUNT(*) AS total
    FROM peminjaman
    WHERE status IN ('Dipinjam', 'Terlambat')
")->fetch_assoc()['total'];

$kategoriList = $conn->query(
    'SELECT DISTINCT kategori FROM buku ORDER BY kategori'
);

$kategoriOptions = [];

while ($k = $kategoriList->fetch_assoc()) {
    $kategoriOptions[] = $k['kategori'];
}

$totalBuku = (int) $stat['total_buku'];
$totalStok = (int) $stat['stok_total'];
$totalKategori = (int) $stat['total_kategori'];
?>

<style>
    .catalog-page {
        color: #f3f1ff;
        padding-bottom: 24px;
    }

    .catalog-page * {
        box-sizing: border-box;
    }

    .catalog-page .catalog-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }

    .catalog-page .catalog-stat {
        min-width: 0;
        padding: 15px;
        min-height: 105px;
        border: 1px solid #38334f;
        border-radius: 12px;
        background: linear-gradient(135deg, #211e32, #29264c);
    }

    .catalog-page .stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        color: #aaa8c5;
        font-size: 11px;
        margin-bottom: 12px;
    }

    .catalog-page .stat-icon {
        display: grid;
        place-items: center;
        width: 27px;
        height: 27px;
        border-radius: 7px;
        background: #292b50;
        color: #20c9fa;
        font-size: 14px;
    }

    .catalog-page .stat-number {
        font-size: 24px;
        font-weight: 750;
        margin-bottom: 6px;
    }

    .catalog-page .stat-foot {
        font-size: 10px;
        color: #9997b5;
    }

    .catalog-page .catalog-panel {
        padding: 15px;
        margin-bottom: 15px;
        border: 1px solid #39344f;
        border-radius: 13px;
        background: linear-gradient(135deg, #1e1b30, #25213e);
    }

    .catalog-page .catalog-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }

    .catalog-page .catalog-toolbar h2 {
        margin: 0 0 5px;
        font-size: 17px;
    }

    .catalog-page .catalog-toolbar p {
        margin: 0;
        font-size: 11px;
        color: #a4a1bd;
    }

    .catalog-page .catalog-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .catalog-page .catalog-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 12px;
        border-radius: 7px;
        border: 1px solid #48415f;
        background: #2a2641;
        color: #f5f3ff;
        font-size: 11px;
        text-decoration: none;
        cursor: pointer;
    }

    .catalog-page .catalog-btn.primary {
        border-color: #515fff;
        background: #545bff;
    }

    .catalog-page .catalog-btn.danger {
        color: #ff8298;
        border-color: #633b51;
    }

    .catalog-page .catalog-search {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 160px 135px auto;
        gap: 9px;
        margin-bottom: 13px;
    }

    .catalog-page input,
    .catalog-page select {
        width: 100%;
        min-width: 0;
        padding: 10px 11px;
        border: 1px solid #443d5d;
        border-radius: 8px;
        background: #211e35;
        color: #f3f1ff;
        font-size: 11px;
    }

    .catalog-page input::placeholder {
        color: #8986a5;
    }

    .catalog-page .catalog-tabs {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: wrap;
        margin-bottom: 15px;
    }

    .catalog-page .catalog-tabs a {
        text-decoration: none;
        color: #aaa8c5;
        font-size: 10px;
        padding: 8px 10px;
        border-radius: 7px;
        border: 1px solid transparent;
    }

    .catalog-page .catalog-tabs a.active {
        background: #183b52;
        border-color: #17688c;
        color: #42caff;
    }

    .catalog-page .catalog-tabs .right {
        margin-left: auto;
    }

    .catalog-page .book-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .catalog-page .book-card {
        min-width: 0;
        overflow: hidden;
        border: 1px solid #403950;
        border-radius: 12px;
        background: linear-gradient(180deg, #272339, #211e32);
    }

    .catalog-page .book-cover {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 185px;
        margin: 8px 8px 0;
        border-radius: 8px;
        overflow: hidden;
        background: #343149;
    }

    .catalog-page .book-cover img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: #272339;
    }

    .catalog-page .cover-placeholder {
        color: #aaa8c5;
        font-size: 12px;
        text-align: center;
    }

    .catalog-page .book-info {
        padding: 10px;
    }

    .catalog-page .book-category {
        display: inline-block;
        padding: 4px 6px;
        margin-bottom: 7px;
        border-radius: 5px;
        color: #55d8ff;
        background: #15394c;
        font-size: 9px;
    }

    .catalog-page .book-info h3 {
        font-size: 12px;
        margin: 0 0 5px;
        line-height: 1.4;
    }

    .catalog-page .book-author {
        font-size: 10px;
        color: #aaa8c5;
        margin-bottom: 8px;
    }

    .catalog-page .book-meta {
        display: flex;
        justify-content: space-between;
        gap: 5px;
        padding-top: 7px;
        border-top: 1px solid #39344c;
        color: #8886a4;
        font-size: 9px;
    }

    .catalog-page .book-meta .available {
        color: #22d6a0;
    }

    .catalog-page .book-meta .empty {
        color: #ff758e;
    }

    .catalog-page .book-links {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        margin-top: 10px;
    }

    .catalog-page .book-links a {
        color: #39caff;
        text-decoration: none;
        font-size: 10px;
    }

    .catalog-page .collection-title {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }

    .catalog-page .collection-title h2 {
        font-size: 15px;
        margin: 0 0 5px;
    }

    .catalog-page .collection-title p {
        margin: 0;
        font-size: 11px;
        color: #aaa8c5;
    }

    .catalog-page .collection-scroll {
        overflow-x: auto;
    }

    .catalog-page .collection-table {
        width: 100%;
        min-width: 650px;
        border-collapse: collapse;
        font-size: 10px;
    }

    .catalog-page .collection-table th {
        text-align: left;
        color: #aaa8c5;
        font-weight: 500;
        background: #29253e;
        padding: 11px 9px;
    }

    .catalog-page .collection-table td {
        padding: 11px 9px;
        border-bottom: 1px solid #37324a;
        color: #e5e2f6;
    }

    .catalog-page .collection-table .muted {
        display: block;
        color: #8986a5;
        font-size: 9px;
        margin-top: 4px;
    }

    .catalog-page .stock-badge {
        display: inline-block;
        padding: 5px 7px;
        border-radius: 5px;
        color: #22d6a0;
        background: #173b39;
        font-size: 9px;
    }

    .catalog-page .stock-badge.low {
        color: #ffc65b;
        background: #493923;
    }

    .catalog-page .stock-badge.none {
        color: #ff8298;
        background: #492638;
    }

    .catalog-page .empty-state {
        padding: 25px;
        text-align: center;
        color: #aaa8c5;
        font-size: 12px;
    }

    .catalog-page .form-panel {
        margin-bottom: 15px;
    }

    .catalog-page .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 13px;
    }

    .catalog-page .form-field label {
        display: block;
        color: #aaa8c5;
        font-size: 11px;
        margin-bottom: 7px;
    }

    .catalog-page .form-submit {
        display: flex;
        align-items: end;
        gap: 8px;
    }

    @media (max-width: 1050px) {
        .catalog-page .book-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .catalog-page .catalog-search {
            grid-template-columns: minmax(0, 1fr) 140px;
        }
    }

    @media (max-width: 700px) {
        .catalog-page .catalog-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .catalog-page .book-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .catalog-page .book-cover {
            height: 180px;
        }

        .catalog-page .catalog-search {
            grid-template-columns: 1fr;
        }

        .catalog-page .form-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 390px) {
        .catalog-page .book-grid {
            grid-template-columns: 1fr;
        }

        .catalog-page .book-cover {
            height: 240px;
        }
    }
</style>

<div class="page-content catalog-page">

    <section class="catalog-stats">
        <div class="catalog-stat">
            <div class="stat-top">
                <span>Total Buku</span>
                <span class="stat-icon">▤</span>
            </div>
            <div class="stat-number"><?= number_format($totalBuku) ?></div>
            <div class="stat-foot">Jumlah judul koleksi</div>
        </div>

        <div class="catalog-stat">
            <div class="stat-top">
                <span>Buku Tersedia</span>
                <span class="stat-icon">▣</span>
            </div>
            <div class="stat-number"><?= number_format($totalStok) ?></div>
            <div class="stat-foot">Total stok siap dipinjam</div>
        </div>

        <div class="catalog-stat">
            <div class="stat-top">
                <span>Buku Dipinjam</span>
                <span class="stat-icon">♧</span>
            </div>
            <div class="stat-number"><?= number_format($dipinjam) ?></div>
            <div class="stat-foot">Transaksi belum kembali</div>
        </div>

        <div class="catalog-stat">
            <div class="stat-top">
                <span>Kategori Koleksi</span>
                <span class="stat-icon">◈</span>
            </div>
            <div class="stat-number"><?= number_format($totalKategori) ?></div>
            <div class="stat-foot">Kategori buku tersedia</div>
        </div>
    </section>

    <?php if (isset($_GET['form']) || $edit): ?>
        <section class="catalog-panel form-panel">
            <div class="catalog-toolbar">
                <div>
                    <h2><?= $edit ? 'Edit Buku' : 'Tambah Buku Baru' ?></h2>
                    <p>Lengkapi informasi buku di bawah ini.</p>
                </div>
                <a class="catalog-btn" href="buku.php">Batal</a>
            </div>

            <form method="post" class="form-grid">
                <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

                <div class="form-field">
                    <label>Judul Buku</label>
                    <input name="judul" required value="<?= e($edit['judul'] ?? '') ?>" placeholder="Masukkan judul buku">
                </div>

                <div class="form-field">
                    <label>Penulis</label>
                    <input name="penulis" required value="<?= e($edit['penulis'] ?? '') ?>" placeholder="Nama penulis">
                </div>

                <div class="form-field">
                    <label>Kategori</label>
                    <select name="kategori" required>
                        <option value="">Pilih kategori</option>
                        <?php
                        $formCategories = array_unique(array_merge(
                            $kategoriOptions,
                            ['Fiksi', 'Fantasi', 'Pengembangan Diri', 'Novel Sejarah', 'Pendidikan']
                        ));
                        foreach ($formCategories as $cat):
                            ?>
                            <option value="<?= e($cat) ?>" <?= ($edit['kategori'] ?? '') === $cat ? 'selected' : '' ?>>
                                <?= e($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-field">
                    <label>Stok</label>
                    <input type="number" name="stok" min="0" required value="<?= e($edit['stok'] ?? 1) ?>">
                </div>

                <div class="form-field">
                    <label>Tahun Terbit</label>
                    <input type="number" name="tahun" min="1900" max="2100" required
                        value="<?= e($edit['tahun'] ?? date('Y')) ?>">
                </div>

                <div class="form-field form-submit">
                    <button class="catalog-btn primary" type="submit">Simpan Buku</button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="catalog-panel">
        <div class="catalog-toolbar">
            <div>
                <h2>Koleksi Buku</h2>
                <p>Temukan buku berdasarkan judul, penulis, atau kategori.</p>
            </div>
            <div class="catalog-actions">
                <a class="catalog-btn" href="#koleksi">Lihat Koleksi</a>
                <a class="catalog-btn primary" href="?form=1">＋ Tambah Buku</a>
            </div>
        </div>

        <form method="get" class="catalog-search">
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, ISBN atau kode buku...">

            <select name="kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($kategoriOptions as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $kategoriFilter === $cat ? 'selected' : '' ?>>
                        <?= e($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="sort">
                <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                <option value="judul" <?= $sort === 'judul' ? 'selected' : '' ?>>Judul A–Z</option>
                <option value="tahun" <?= $sort === 'tahun' ? 'selected' : '' ?>>Tahun terbaru</option>
                <option value="stok" <?= $sort === 'stok' ? 'selected' : '' ?>>Stok terbanyak</option>
            </select>

            <button class="catalog-btn primary" type="submit">Cari</button>
        </form>

        <nav class="catalog-tabs">
            <a class="<?= $kategoriFilter === '' ? 'active' : '' ?>" href="buku.php">Semua Buku</a>

            <a href="?kategori=Pengembangan%20Diri">Pengembangan Diri</a>
            <a href="?kategori=Fiksi">Fiksi</a>

            <a class="right" href="#koleksi">▦ Koleksi Lainnya</a>
        </nav>

        <div class="book-grid">
            <?php if (count($books) > 0): ?>
                <?php foreach ($books as $b):
                    $cover = $coverMap[$b['judul']] ?? '';
                    $coverPath = '../../assets/img/' . rawurlencode($cover);
                    ?>
                    <article class="book-card">
                        <div class="book-cover">
                            <?php if ($cover !== ''): ?>
                                <img src="<?= e($coverPath) ?>" alt="Sampul <?= e($b['judul']) ?>" loading="lazy"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                <div class="cover-placeholder" style="display:none;">
                                    Sampul tidak tersedia
                                </div>
                            <?php else: ?>
                                <div class="cover-placeholder">
                                    Sampul belum tersedia
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="book-info">
                            <span class="book-category"><?= e($b['kategori']) ?></span>

                            <h3><?= e($b['judul']) ?></h3>

                            <div class="book-author"><?= e($b['penulis']) ?></div>

                            <div class="book-meta">
                                <span><?= e($b['tahun']) ?></span>
                                <span class="<?= (int) $b['stok'] > 0 ? 'available' : 'empty' ?>">
                                    <?= (int) $b['stok'] ?> stok
                                </span>
                            </div>

                            <div class="book-links">
                                <a href="?edit=<?= (int) $b['id'] ?>">Detail / Edit</a>
                                <a href="?hapus=<?= (int) $b['id'] ?>" data-confirm="Yakin ingin menghapus buku ini?">Hapus</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    Tidak ada buku yang sesuai dengan pencarian.
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="catalog-panel" id="koleksi">
        <div class="collection-title">
            <div>
                <h2>Koleksi Lainnya</h2>
                <p>Daftar buku dan ketersediaan stok perpustakaan.</p>
            </div>
            <a class="catalog-btn" href="?form=1">＋ Kelola Koleksi</a>
        </div>

        <div class="collection-scroll">
            <table class="collection-table">
                <thead>
                    <tr>
                        <th>Judul Buku</th>
                        <th>Kategori</th>
                        <th>Lokasi / ID</th>
                        <th>Stok</th>
                        <th>Ketersediaan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($books) > 0): ?>
                        <?php foreach ($books as $b): ?>
                            <tr>
                                <td>
                                    <strong><?= e($b['judul']) ?></strong>
                                    <span class="muted"><?= e($b['penulis']) ?> · <?= e($b['tahun']) ?></span>
                                </td>
                                <td><?= e($b['kategori']) ?></td>
                                <td>BK-<?= str_pad((string) $b['id'], 4, '0', STR_PAD_LEFT) ?></td>
                                <td><?= (int) $b['stok'] ?></td>
                                <td>
                                    <?php if ((int) $b['stok'] > 0): ?>
                                        <span class="stock-badge">Tersedia</span>
                                    <?php else: ?>
                                        <span class="stock-badge none">Habis</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a class="catalog-btn" href="?edit=<?= (int) $b['id'] ?>">Detail →</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-state">Belum ada data buku.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require '../../partials/footer.php'; ?>