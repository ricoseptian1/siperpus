<?php
$title = 'Kategori';
$active = 'categories';
$heading = 'Kategori Buku';
$subtitle = 'Kelola kategori untuk mengelompokkan koleksi.';
require '../../partials/header.php';
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $conn->query("DELETE FROM kategori WHERE id=$id");
    flash('success', 'Kategori dihapus.');
    header('Location: kategori.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    if ($nama !== '') {
        $stmt = $conn->prepare('INSERT INTO kategori(nama) VALUES(?)');
        $stmt->bind_param('s', $nama);
        $stmt->execute();
        flash('success', 'Kategori ditambahkan.');
    } else
        flash('danger', 'Nama kategori wajib diisi.');
    header('Location: kategori.php');
    exit;
}
$data = $conn->query('SELECT k.*,COUNT(b.id) jumlah FROM kategori k LEFT JOIN buku b ON b.kategori=k.nama GROUP BY k.id ORDER BY k.nama');
?>
<div class="page-content">
    <div class="page-actions">
        <div>
            <h2>Data Kategori</h2>
            <p class="muted">Master kategori buku.</p>
        </div>
    </div>
    <section class="panel form-panel">
        <div class="panel-head">
            <div>
                <h2>Tambah Kategori</h2>
            </div>
        </div>
        <form method="post" class="inline-form"><input name="nama" placeholder="Contoh: Fiksi" required><button
                class="btn primary">Tambah</button></form>
    </section>
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Daftar Kategori</h2>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Kategori</th>
                        <th>Jumlah Buku</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody><?php $n = 1;
                while ($k = $data->fetch_assoc()): ?>
                        <tr>
                            <td><?= $n++ ?></td>
                            <td><strong><?= e($k['nama']) ?></strong></td>
                            <td><?= e($k['jumlah']) ?></td>
                            <td><a class="btn small danger" data-confirm="Hapus kategori ini?"
                                    href="?hapus=<?= $k['id'] ?>">Hapus</a></td>
                        </tr><?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require '../../partials/footer.php'; ?>