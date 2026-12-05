<?php
$title = 'Dashboard';
$active = 'dashboard';
$heading = 'Beranda Utama';
$subtitle = 'Ringkasan aktivitas perpustakaan hari ini.';

require '../partials/header.php';

/* =========================================================
   DATA DASHBOARD
   ========================================================= */

$books = (int) $conn
    ->query('SELECT COUNT(*) c FROM buku')
    ->fetch_assoc()['c'];

$stock = (int) $conn
    ->query('SELECT COALESCE(SUM(stok),0) c FROM buku')
    ->fetch_assoc()['c'];

$members = (int) $conn
    ->query('SELECT COUNT(*) c FROM anggota')
    ->fetch_assoc()['c'];

$borrow = (int) $conn
    ->query("SELECT COUNT(*) c FROM peminjaman WHERE status='Dipinjam'")
    ->fetch_assoc()['c'];

$late = (int) $conn
    ->query("SELECT COUNT(*) c FROM peminjaman WHERE status='Terlambat'")
    ->fetch_assoc()['c'];

/* Buku terbaru */
$latest = $conn->query("
    SELECT *
    FROM buku
    ORDER BY id DESC
    LIMIT 4
");

/* Riwayat peminjaman */
$rows = $conn->query("
    SELECT 
        p.*,
        b.judul,
        a.nama
    FROM peminjaman p
    JOIN buku b ON b.id = p.buku_id
    JOIN anggota a ON a.id = p.anggota_id
    ORDER BY p.id DESC
    LIMIT 5
");

/* Data grafik */
$chart = $conn->query("
    SELECT 
        DATE_FORMAT(tgl_pinjam,'%Y-%m') bulan,
        COUNT(*) total
    FROM peminjaman
    GROUP BY bulan
    ORDER BY bulan DESC
    LIMIT 6
");

$labels = [];
$values = [];

while ($c = $chart->fetch_assoc()) {
    array_unshift($labels, $c['bulan']);
    array_unshift($values, (int) $c['total']);
}
?>

<!-- =========================================================
     STYLE KHUSUS DASHBOARD
     ========================================================= -->

<style>

/* =========================
   DASHBOARD
   ========================= */

.page-content {
    width: 100%;
    max-width: 100%;
}


/* =========================
   STATISTIK
   ========================= */

.stats-grid {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 16px !important;
    width: 100% !important;
}

.stat-card {
    min-width: 0 !important;
}


/* =========================
   DASHBOARD GRID
   ========================= */

.dashboard-grid {
    display: grid !important;
    grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr) !important;
    gap: 16px !important;
    width: 100% !important;
}


/* =========================
   BUKU TERBARU
   ========================= */

.book-grid {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 16px !important;
    width: 100% !important;
    align-items: start !important;
}


/* Kartu buku */

.book-card {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    box-sizing: border-box !important;

    padding: 10px !important;

    overflow: hidden !important;

    background: #181624 !important;
    border: 1px solid #2c2940 !important;
    border-radius: 14px !important;

    position: relative !important;
}


/* =========================
   COVER BUKU
   ========================= */

.book-card .book-cover {
    width: 100% !important;

    height: 280px !important;
    min-height: 280px !important;
    max-height: 280px !important;

    margin: 0 0 12px 0 !important;
    padding: 0 !important;

    box-sizing: border-box !important;

    overflow: hidden !important;

    background: #252238 !important;

    border-radius: 10px !important;

    display: flex !important;
    align-items: center !important;
    justify-content: center !important;

    position: relative !important;
}


/* Gambar cover */

.book-card .book-cover img {
    width: 100% !important;
    height: 100% !important;

    min-width: 0 !important;
    min-height: 0 !important;

    max-width: 100% !important;
    max-height: 100% !important;

    margin: 0 !important;
    padding: 0 !important;

    display: block !important;

    object-fit: contain !important;
    object-position: center !important;

    box-sizing: border-box !important;
}


/* =========================
   KATEGORI
   ========================= */

.book-card .tag {
    display: inline-block !important;

    max-width: 100% !important;

    padding: 4px 8px !important;
    margin: 0 0 6px 0 !important;

    border-radius: 6px !important;

    background: #242d58 !important;
    color: #6e9bff !important;

    font-size: 9px !important;
    line-height: 1.2 !important;

    box-sizing: border-box !important;
}


/* =========================
   JUDUL BUKU
   ========================= */

.book-card h3 {
    display: block !important;

    width: 100% !important;

    margin: 5px 0 4px 0 !important;

    font-size: 13px !important;
    line-height: 1.4 !important;

    color: #ffffff !important;

    overflow: hidden !important;

    display: -webkit-box !important;
    -webkit-box-orient: vertical !important;
    -webkit-line-clamp: 2 !important;
}


/* =========================
   PENULIS
   ========================= */

.book-card p {
    width: 100% !important;

    margin: 0 0 5px 0 !important;

    color: #9290a3 !important;

    font-size: 11px !important;
    line-height: 1.4 !important;

    overflow: hidden !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
}


/* =========================
   STOK
   ========================= */

.book-card small {
    display: block !important;

    margin: 0 !important;

    color: #9290a3 !important;

    font-size: 10px !important;
}


/* =========================
   SECTION BUKU
   ========================= */

.section-head {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;

    gap: 15px !important;

    margin-bottom: 14px !important;
}

.section-head h2 {
    margin: 0 !important;
}


/* =========================
   TABLE
   ========================= */

.table-panel {
    margin-top: 20px !important;
}


/* =========================
   RESPONSIVE TABLET
   ========================= */

@media (max-width: 1100px) {

    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }

    .dashboard-grid {
        grid-template-columns: 1fr !important;
    }

    .book-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }

    .book-card .book-cover {
        height: 300px !important;
        min-height: 300px !important;
        max-height: 300px !important;
    }
}


/* =========================
   RESPONSIVE HP
   ========================= */

@media (max-width: 600px) {

    .stats-grid {
        grid-template-columns: 1fr !important;
    }

    .book-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 10px !important;
    }

    .book-card {
        padding: 8px !important;
    }

    .book-card .book-cover {
        height: 220px !important;
        min-height: 220px !important;
        max-height: 220px !important;
    }

    .book-card h3 {
        font-size: 11px !important;
    }

    .book-card p {
        font-size: 10px !important;
    }

    .section-head {
        align-items: flex-start !important;
    }
}


/* =========================
   HP KECIL
   ========================= */

@media (max-width: 400px) {

    .book-grid {
        grid-template-columns: 1fr !important;
    }

    .book-card .book-cover {
        height: 300px !important;
        min-height: 300px !important;
        max-height: 300px !important;
    }
}

</style>


<!-- =========================================================
     ISI DASHBOARD
     ========================================================= -->

<div class="page-content">


    <!-- =========================
         STATISTIK
         ========================= -->

    <div class="stats-grid">

        <div class="stat-card">

            <div class="stat-icon blue">▤</div>

            <span>Total Buku</span>

            <strong>
                <?= number_format($books) ?>
            </strong>

            <small>
                <?= number_format($stock) ?> eksemplar tersedia
            </small>

        </div>


        <div class="stat-card">

            <div class="stat-icon violet">⇄</div>

            <span>Buku Dipinjam</span>

            <strong>
                <?= number_format($borrow) ?>
            </strong>

            <small>
                Transaksi aktif
            </small>

        </div>


        <div class="stat-card">

            <div class="stat-icon cyan">♧</div>

            <span>Anggota Aktif</span>

            <strong>
                <?= number_format($members) ?>
            </strong>

            <small>
                Terdaftar di sistem
            </small>

        </div>


        <div class="stat-card">

            <div class="stat-icon red">!</div>

            <span>Buku Terlambat</span>

            <strong>
                <?= number_format($late) ?>
            </strong>

            <small>
                Perlu ditindaklanjuti
            </small>

        </div>

    </div>


    <!-- =========================
         GRAFIK + AKSES CEPAT
         ========================= -->

    <div class="dashboard-grid">


        <!-- Grafik -->

        <section class="panel chart-panel">

            <div class="panel-head">

                <div>

                    <h2>
                        Aktivitas Peminjaman
                    </h2>

                    <p>
                        Jumlah transaksi berdasarkan bulan
                    </p>

                </div>

            </div>

            <canvas
                id="borrowChart"
                height="115">
            </canvas>

        </section>


        <!-- Akses cepat -->

        <section class="panel quick-panel">

            <div class="panel-head">

                <div>

                    <h2>
                        Akses Cepat
                    </h2>

                    <p>
                        Kelola data utama
                    </p>

                </div>

            </div>


            <div class="quick-grid">

                <a
                    href="master/buku.php"
                    class="quick-item">

                    ▤

                    <span>
                        Data Buku
                    </span>

                </a>


                <a
                    href="master/anggota.php"
                    class="quick-item">

                    ♧

                    <span>
                        Data Anggota
                    </span>

                </a>


                <a
                    href="transaksi/peminjaman.php"
                    class="quick-item">

                    ⇄

                    <span>
                        Peminjaman
                    </span>

                </a>


                <a
                    href="laporan/laporan.php"
                    class="quick-item">

                    ▥

                    <span>
                        Laporan
                    </span>

                </a>

            </div>

        </section>

    </div>


    <!-- =========================
         BUKU TERBARU
         ========================= -->

    <section>

        <div class="section-head">

            <h2>
                Buku Terbaru
            </h2>

            <a
                href="master/buku.php"
                class="text-link">

                Lihat Semua →

            </a>

        </div>


        <div class="book-grid">


            <?php if ($latest && $latest->num_rows > 0): ?>


                <?php while ($b = $latest->fetch_assoc()): ?>

                    <?php

                    /*
                     * Default cover
                     */
                    $gambar = 'default.jpg';


                    /*
                     * Menentukan gambar berdasarkan judul buku
                     */

                    if (
                        stripos($b['judul'], 'Atomic Habits') !== false
                    ) {

                        $gambar = 'atomic habits.jpg';

                    } elseif (
                        stripos($b['judul'], 'Negeri 5 Menara') !== false
                    ) {

                        $gambar = 'negeri 5 menara.jpg';

                    } elseif (
                        stripos($b['judul'], 'Laut Bercerita') !== false
                    ) {

                        $gambar = 'laut bercerita.jpg';

                    } elseif (
                        stripos($b['judul'], 'Filosofi Teras') !== false
                    ) {

                        $gambar = 'filosofi teras.jpg';

                    }

                    ?>


                    <!-- CARD BUKU -->

                    <article class="book-card">


                        <!-- COVER -->

                        <div class="book-cover">

                            <img
                                src="<?= $prefix ?>assets/img/<?= rawurlencode($gambar) ?>"
                                alt="<?= e($b['judul']) ?>"
                                loading="lazy"
                            >

                        </div>


                        <!-- KATEGORI -->

                        <div class="tag">

                            <?= e($b['kategori']) ?>

                        </div>


                        <!-- JUDUL -->

                        <h3>

                            <?= e($b['judul']) ?>

                        </h3>


                        <!-- PENULIS -->

                        <p>

                            <?= e($b['penulis']) ?>

                        </p>


                        <!-- STOK -->

                        <small>

                            Stok <?= e($b['stok']) ?>

                        </small>


                    </article>


                <?php endwhile; ?>


            <?php else: ?>


                <div class="panel empty">

                    Belum ada data buku.

                </div>


            <?php endif; ?>


        </div>

    </section>


    <!-- =========================
         RIWAYAT PEMINJAMAN
         ========================= -->

    <section class="panel table-panel">


        <div class="panel-head">

            <div>

                <h2>
                    Riwayat Peminjaman Terkini
                </h2>

                <p>
                    5 transaksi terakhir
                </p>

            </div>


            <a
                class="btn outline"
                href="transaksi/peminjaman.php">

                Kelola

            </a>

        </div>


        <div class="table-wrap">


            <table class="data-table">


                <thead>

                    <tr>

                        <th>
                            No
                        </th>

                        <th>
                            Judul Buku
                        </th>

                        <th>
                            Peminjam
                        </th>

                        <th>
                            Tgl Pinjam
                        </th>

                        <th>
                            Tgl Kembali
                        </th>

                        <th>
                            Status
                        </th>

                    </tr>

                </thead>


                <tbody>


                    <?php

                    $n = 1;

                    if ($rows && $rows->num_rows > 0):

                    ?>


                        <?php while ($r = $rows->fetch_assoc()): ?>


                            <tr>


                                <td>
                                    <?= $n++ ?>
                                </td>


                                <td>

                                    <strong>
                                        <?= e($r['judul']) ?>
                                    </strong>

                                </td>


                                <td>
                                    <?= e($r['nama']) ?>
                                </td>


                                <td>
                                    <?= e($r['tgl_pinjam']) ?>
                                </td>


                                <td>
                                    <?= e($r['tgl_kembali']) ?>
                                </td>


                                <td>

                                    <span
                                        class="badge <?= strtolower($r['status']) ?>">

                                        <?= e($r['status']) ?>

                                    </span>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                    <?php else: ?>


                        <tr>

                            <td
                                colspan="6"
                                class="empty-cell">

                                Belum ada transaksi.

                            </td>

                        </tr>


                    <?php endif; ?>


                </tbody>


            </table>


        </div>


    </section>


</div>


<!-- =========================================================
     DATA UNTUK CHART.JS
     ========================================================= -->

<script>

window.borrowChartData = {

    labels: <?= json_encode($labels) ?>,

    values: <?= json_encode($values) ?>

};

</script>


<?php require '../partials/footer.php'; ?>