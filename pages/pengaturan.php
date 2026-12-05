
<?php
$title = 'Pengaturan';
$active = 'settings';
$heading = 'Pengaturan';
$subtitle = 'Atur identitas perpustakaan, aturan layanan dan preferensi akun.';

require '../partials/header.php';

$defaults = [
    'nama_perpustakaan' => 'Perpustakaan Digital SI Perpus',
    'alamat' => 'Jl. Pendidikan No. 10, Bandung, Jawa Barat',
    'email' => 'layanan@si-perpus.id',
    'telepon' => '022-7854-3210',
    'hari_operasional' => 'Senin–Sabtu',
    'jam_operasional' => '08:00–16:00 WIB',
    'maks_buku' => 3,
    'durasi_pinjam' => 7,
    'denda' => 1000,
    'perpanjangan' => 1,
    'reminder' => 1,
    'denda_aktif' => 1,
    'notifikasi_kembali' => 1,
    'notifikasi_anggota' => 1,
    'notifikasi_transaksi' => 1,
    'notifikasi_laporan' => 0
];

/*
 * Pengaturan contoh disimpan pada sesi.
 * Ini tidak mengubah database dan tidak tersimpan permanen
 * setelah sesi berakhir.
 */
if (!isset($_SESSION['library_settings'])) {
    $_SESSION['library_settings'] = $defaults;
}

$settings = array_merge(
    $defaults,
    $_SESSION['library_settings']
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'settings';

    if ($action === 'password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $conn->prepare('SELECT password FROM admin WHERE id=?');
        $stmt->bind_param('i', $_SESSION['admin_id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        $passwordValid = false;

        if ($row) {
            $stored = $row['password'];

            if (password_verify($old, $stored)) {
                $passwordValid = true;
            } elseif (
                !str_starts_with($stored, '$2y$') &&
                !str_starts_with($stored, '$argon2') &&
                hash_equals($stored, $old)
            ) {
                // Mendukung password lama yang masih berupa teks biasa.
                $passwordValid = true;
            }
        }

        if (!$passwordValid) {
            flash('danger', 'Password lama salah.');
        } elseif (strlen($new) < 6) {
            flash('danger', 'Password baru minimal 6 karakter.');
        } elseif ($new !== $confirm) {
            flash('danger', 'Konfirmasi password tidak sama.');
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE admin SET password=? WHERE id=?');
            $stmt->bind_param('si', $hash, $_SESSION['admin_id']);
            $stmt->execute();

            flash('success', 'Password berhasil diperbarui.');
        }

        header('Location: pengaturan.php');
        exit;
    }

    if ($action === 'settings') {
        $settings['nama_perpustakaan'] = trim($_POST['nama_perpustakaan'] ?? $defaults['nama_perpustakaan']);
        $settings['alamat'] = trim($_POST['alamat'] ?? '');
        $settings['email'] = trim($_POST['email'] ?? '');
        $settings['telepon'] = trim($_POST['telepon'] ?? '');
        $settings['hari_operasional'] = trim($_POST['hari_operasional'] ?? '');
        $settings['jam_operasional'] = trim($_POST['jam_operasional'] ?? '');

        $settings['maks_buku'] = max(1, min(20, (int)($_POST['maks_buku'] ?? 3)));
        $settings['durasi_pinjam'] = max(1, min(90, (int)($_POST['durasi_pinjam'] ?? 7)));
        $settings['denda'] = max(0, (int)($_POST['denda'] ?? 1000));
        $settings['perpanjangan'] = isset($_POST['perpanjangan']) ? 1 : 0;
        $settings['reminder'] = isset($_POST['reminder']) ? 1 : 0;
        $settings['denda_aktif'] = isset($_POST['denda_aktif']) ? 1 : 0;
        $settings['notifikasi_kembali'] = isset($_POST['notifikasi_kembali']) ? 1 : 0;
        $settings['notifikasi_anggota'] = isset($_POST['notifikasi_anggota']) ? 1 : 0;
        $settings['notifikasi_transaksi'] = isset($_POST['notifikasi_transaksi']) ? 1 : 0;
        $settings['notifikasi_laporan'] = isset($_POST['notifikasi_laporan']) ? 1 : 0;

        $_SESSION['library_settings'] = $settings;

        flash('success', 'Pengaturan berhasil disimpan untuk sesi ini.');
        header('Location: pengaturan.php');
        exit;
    }
}

$settings = array_merge($defaults, $_SESSION['library_settings']);

$adminName = $_SESSION['admin_nama'] ?? 'Administrator';
$adminId = (int)($_SESSION['admin_id'] ?? 0);

$adminEmail = '';
$adminStmt = $conn->prepare('SELECT username FROM admin WHERE id=?');
$adminStmt->bind_param('i', $adminId);
$adminStmt->execute();
$adminRow = $adminStmt->get_result()->fetch_assoc();

if ($adminRow) {
    $adminEmail = $adminRow['username'];
}

$updatedText = date('d M Y, H:i') . ' WIB';
?>

<style>
.settings-page {
    color: #f3f1ff;
    padding-bottom: 20px;
}
.settings-page * { box-sizing: border-box; }

.settings-page .settings-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
}
.settings-page .save-state {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    color: #aaa8c5;
    font-size: 11px;
}
.settings-page .save-state strong {
    color: #2bd6a3;
    font-weight: 600;
}
.settings-page .toolbar-actions {
    display: flex;
    gap: 8px;
}
.settings-page .settings-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border: 1px solid #49415f;
    border-radius: 8px;
    padding: 9px 13px;
    color: #f5f3ff;
    background: #2b2744;
    text-decoration: none;
    cursor: pointer;
    font-size: 11px;
}
.settings-page .settings-btn.primary {
    background: #08a9e8;
    border-color: #08a9e8;
    color: #fff;
}
.settings-page .settings-grid {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 13px;
    align-items: stretch;
}
.settings-page .settings-card {
    min-width: 0;
    padding: 15px;
    border: 1px solid #3b3553;
    border-radius: 12px;
    background: linear-gradient(135deg,#211e33,#30284d);
}
.settings-page .settings-card h2 {
    margin: 0 0 5px;
    font-size: 14px;
}
.settings-page .settings-card > p {
    color: #aaa8c5;
    font-size: 10px;
    margin: 0 0 14px;
    line-height: 1.5;
}
.settings-page .settings-field {
    margin-bottom: 12px;
    min-width: 0;
}
.settings-page .settings-field label {
    display: block;
    color: #aaa8c5;
    font-size: 10px;
    margin-bottom: 6px;
}
.settings-page .settings-field input,
.settings-page .settings-field select {
    display: block;
    width: 100%;
    min-width: 0;
    padding: 10px;
    border: 1px solid #49415f;
    border-radius: 7px;
    background: #302b43;
    color: #f5f3ff;
    font: inherit;
    font-size: 11px;
}
.settings-page .settings-field input:focus,
.settings-page .settings-field select:focus {
    outline: 1px solid #08a9e8;
    border-color: #08a9e8;
}
.settings-page .settings-two {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 10px;
}
.settings-page .settings-switch-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 11px 0;
    border-bottom: 1px solid #3c354e;
}
.settings-page .settings-switch-row:last-child {
    border-bottom: 0;
}
.settings-page .settings-switch-copy {
    min-width: 0;
}
.settings-page .settings-switch-copy strong {
    display: block;
    font-size: 11px;
    font-weight: 600;
    margin-bottom: 4px;
}
.settings-page .settings-switch-copy span {
    display: block;
    color: #aaa8c5;
    font-size: 10px;
    line-height: 1.5;
}
.settings-page .switch {
    position: relative;
    display: inline-flex;
    flex-shrink: 0;
    width: 34px;
    height: 19px;
}
.settings-page .switch input {
    width: 0;
    height: 0;
    opacity: 0;
}
.settings-page .switch-track {
    position: absolute;
    inset: 0;
    border-radius: 20px;
    background: #514b64;
    cursor: pointer;
    transition: .2s;
}
.settings-page .switch-track:before {
    content: "";
    position: absolute;
    width: 13px;
    height: 13px;
    left: 3px;
    top: 3px;
    border-radius: 50%;
    background: #fff;
    transition: .2s;
}
.settings-page .switch input:checked + .switch-track {
    background: #08b8e9;
}
.settings-page .switch input:checked + .switch-track:before {
    transform: translateX(15px);
}
.settings-page .account-head {
    display: flex;
    align-items: center;
    gap: 11px;
    margin-bottom: 14px;
}
.settings-page .account-avatar {
    display: grid;
    place-items: center;
    width: 43px;
    height: 43px;
    border: 1px solid #3d7197;
    border-radius: 50%;
    background: #263b60;
    color: #58d2ff;
    font-weight: 700;
}
.settings-page .account-info strong {
    display: block;
    font-size: 12px;
    margin-bottom: 4px;
}
.settings-page .account-info span {
    color: #aaa8c5;
    font-size: 10px;
}
.settings-page .account-tag {
    display: inline-block;
    margin-top: 5px;
    border-radius: 5px;
    padding: 4px 6px;
    background: #183d3c;
    color: #31d9a6;
    font-size: 9px;
}
.settings-page .security-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 12px;
}
.settings-page .settings-notice {
    margin-top: 13px;
    padding: 12px;
    display: flex;
    gap: 10px;
    align-items: flex-start;
    border: 1px solid #244b6a;
    border-radius: 9px;
    background: #142a42;
    color: #b9cce0;
    font-size: 10px;
    line-height: 1.6;
}
.settings-page .settings-notice strong {
    display: block;
    color: #43caff;
    margin-bottom: 3px;
}
.settings-page .settings-footer {
    margin-top: 12px;
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    color: #85829e;
    font-size: 10px;
}
.settings-page .password-form {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #3c354e;
}
.settings-page .password-form[hidden] { display: none; }

@media (max-width: 800px) {
    .settings-page .settings-grid {
        grid-template-columns: minmax(0,1fr);
    }
}
@media (max-width: 520px) {
    .settings-page .settings-two {
        grid-template-columns: minmax(0,1fr);
        gap: 0;
    }
    .settings-page .toolbar-actions {
        width: 100%;
    }
    .settings-page .toolbar-actions button,
    .settings-page .toolbar-actions a {
        flex: 1;
    }
}
</style>

<div class="page-content settings-page">

    <form method="post" id="settingsForm">
        <input type="hidden" name="action" value="settings">

        <div class="settings-toolbar">
            <div class="save-state">
                <strong>● Pengaturan siap digunakan</strong>
                <span>Terakhir dibuka <?= e($updatedText) ?></span>
            </div>
            <div class="toolbar-actions">
                <a class="settings-btn" href="pengaturan.php">Batalkan</a>
                <button type="submit" class="settings-btn primary">▣ Simpan Perubahan</button>
            </div>
        </div>

        <div class="settings-grid">

            <section class="settings-card">
                <h2>Informasi Perpustakaan</h2>
                <p>Identitas yang tampil pada kartu buku dan bukti transaksi.</p>

                <div class="settings-field">
                    <label>Nama perpustakaan</label>
                    <input name="nama_perpustakaan"
                        value="<?= e($settings['nama_perpustakaan']) ?>" required>
                </div>

                <div class="settings-field">
                    <label>Alamat</label>
                    <input name="alamat" value="<?= e($settings['alamat']) ?>" required>
                </div>

                <div class="settings-two">
                    <div class="settings-field">
                        <label>Email</label>
                        <input type="email" name="email"
                            value="<?= e($settings['email']) ?>">
                    </div>
                    <div class="settings-field">
                        <label>Nomor telepon</label>
                        <input name="telepon" value="<?= e($settings['telepon']) ?>">
                    </div>
                </div>

                <div class="settings-two">
                    <div class="settings-field">
                        <label>Hari operasional</label>
                        <select name="hari_operasional">
                            <?php foreach (['Senin–Jumat','Senin–Sabtu','Setiap hari'] as $day): ?>
                                <option value="<?= e($day) ?>"
                                    <?= $settings['hari_operasional'] === $day ? 'selected' : '' ?>>
                                    <?= e($day) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="settings-field">
                        <label>Jam operasional</label>
                        <select name="jam_operasional">
                            <?php foreach (['07:00–15:00 WIB','08:00–16:00 WIB','08:00–17:00 WIB','09:00–17:00 WIB'] as $hours): ?>
                                <option value="<?= e($hours) ?>"
                                    <?= $settings['jam_operasional'] === $hours ? 'selected' : '' ?>>
                                    <?= e($hours) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="settings-field">
                    <label>Zona waktu</label>
                    <input value="Waktu Indonesia Barat (WIB)" readonly>
                </div>
            </section>

            <section class="settings-card">
                <h2>Aturan Peminjaman</h2>
                <p>Berikan aturan layanan untuk peminjaman buku.</p>

                <div class="settings-two">
                    <div class="settings-field">
                        <label>Maksimal buku per anggota</label>
                        <select name="maks_buku">
                            <?php foreach ([1,2,3,4,5,10] as $num): ?>
                                <option value="<?= $num ?>"
                                    <?= (int)$settings['maks_buku'] === $num ? 'selected' : '' ?>>
                                    <?= $num ?> buku
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="settings-field">
                        <label>Durasi peminjaman</label>
                        <select name="durasi_pinjam">
                            <?php foreach ([3,7,10,14,21,30] as $days): ?>
                                <option value="<?= $days ?>"
                                    <?= (int)$settings['durasi_pinjam'] === $days ? 'selected' : '' ?>>
                                    <?= $days ?> hari
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="settings-two">
                    <div class="settings-field">
                        <label>Denda per hari (Rp)</label>
                        <input type="number" name="denda" min="0"
                            value="<?= (int)$settings['denda'] ?>">
                    </div>
                    <div class="settings-field">
                        <label>Batas perpanjangan</label>
                        <select name="perpanjangan">
                            <option value="1" <?= $settings['perpanjangan'] ? 'selected' : '' ?>>1 kali - 7 hari</option>
                            <option value="0" <?= !$settings['perpanjangan'] ? 'selected' : '' ?>>Tidak diizinkan</option>
                        </select>
                    </div>
                </div>

                <div class="settings-switch-row">
                    <div class="settings-switch-copy">
                        <strong>Izinkan perpanjangan otomatis</strong>
                        <span>Anggota dapat memperpanjang masa pinjam sesuai aturan.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="perpanjangan"
                            <?= $settings['perpanjangan'] ? 'checked' : '' ?>>
                        <span class="switch-track"></span>
                    </label>
                </div>

                <div class="settings-switch-row">
                    <div class="settings-switch-copy">
                        <strong>Aktifkan perhitungan denda</strong>
                        <span>Aturan denda disimpan sebagai preferensi layanan.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="denda_aktif"
                            <?= $settings['denda_aktif'] ? 'checked' : '' ?>>
                        <span class="switch-track"></span>
                    </label>
                </div>

                <div class="settings-switch-row">
                    <div class="settings-switch-copy">
                        <strong>Pengingat jatuh tempo</strong>
                        <span>Preferensi pengingat pengembalian buku.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="reminder"
                            <?= $settings['reminder'] ? 'checked' : '' ?>>
                        <span class="switch-track"></span>
                    </label>
                </div>
            </section>

            <section class="settings-card">
                <h2>Akun &amp; Keamanan</h2>
                <p>Kelola profil dan akses administrator.</p>

                <div class="account-head">
                    <div class="account-avatar">
                        <?= e(strtoupper(substr($adminName, 0, 1))) ?>
                    </div>
                    <div class="account-info">
                        <strong><?= e($adminName) ?></strong>
                        <span>Administrator · Akses penuh</span><br>
                        <span class="account-tag">Akun aktif</span>
                    </div>
                </div>

                <div class="settings-two">
                    <div class="settings-field">
                        <label>Nama pengguna</label>
                        <input value="<?= e($adminName) ?>" readonly>
                    </div>
                    <div class="settings-field">
                        <label>Username / email login</label>
                        <input value="<?= e($adminEmail) ?>" readonly>
                    </div>
                </div>

                <div class="settings-field">
                    <label>Kata sandi</label>
                    <input value="••••••••••••" readonly>
                </div>

                <div class="security-actions">
                    <button type="button" class="settings-btn"
                        onclick="togglePasswordForm()">♧ Ubah Kata Sandi</button>
                    <a href="../logout.php" class="settings-btn">Keluar Akun</a>
                </div>

                <div class="password-form" id="passwordForm" hidden>
                    <h2>Ubah Kata Sandi</h2>
                    <p>Gunakan kata sandi baru minimal 6 karakter.</p>
                    <form method="post">
                        <input type="hidden" name="action" value="password">

                        <div class="settings-field">
                            <label>Password lama</label>
                            <input type="password" name="old_password" required>
                        </div>
                        <div class="settings-field">
                            <label>Password baru</label>
                            <input type="password" name="new_password" minlength="6" required>
                        </div>
                        <div class="settings-field">
                            <label>Konfirmasi password baru</label>
                            <input type="password" name="confirm_password" minlength="6" required>
                        </div>
                        <button class="settings-btn primary" type="submit">Simpan Password</button>
                    </form>
                </div>

                <div class="settings-switch-row">
                    <div class="settings-switch-copy">
                        <strong>Verifikasi dua langkah</strong>
                        <span>Fitur ini belum terhubung dengan sistem autentikasi.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" disabled>
                        <span class="switch-track"></span>
                    </label>
                </div>
            </section>

            <section class="settings-card">
                <h2>Notifikasi</h2>
                <p>Tentukan preferensi pengingat layanan.</p>

                <div class="settings-switch-row">
                    <div class="settings-switch-copy">
                        <strong>Pemberitahuan jatuh tempo</strong>
                        <span>Preferensi pengingat pengembalian buku.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="notifikasi_kembali"
                            <?= $settings['notifikasi_kembali'] ? 'checked' : '' ?>>
                        <span class="switch-track"></span>
                    </label>
                </div>

                <div class="settings-switch-row">
                    <div class="settings-switch-copy">
                        <strong>Pemberitahuan keterlambatan</strong>
                        <span>Preferensi informasi buku yang terlambat.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="notifikasi_anggota"
                            <?= $settings['notifikasi_anggota'] ? 'checked' : '' ?>>
                        <span class="switch-track"></span>
                    </label>
                </div>

                <div class="settings-switch-row">
                    <div class="settings-switch-copy">
                        <strong>Notifikasi transaksi</strong>
                        <span>Preferensi informasi transaksi peminjaman.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="notifikasi_transaksi"
                            <?= $settings['notifikasi_transaksi'] ? 'checked' : '' ?>>
                        <span class="switch-track"></span>
                    </label>
                </div>

                <div class="settings-switch-row">
                    <div class="settings-switch-copy">
                        <strong>Ringkasan laporan mingguan</strong>
                        <span>Preferensi ringkasan aktivitas perpustakaan.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="notifikasi_laporan"
                            <?= $settings['notifikasi_laporan'] ? 'checked' : '' ?>>
                        <span class="switch-track"></span>
                    </label>
                </div>
            </section>

        </div>

        <div class="settings-notice">
            <span>ⓘ</span>
            <div>
                <strong>Pengaturan berlaku pada sesi saat ini</strong>
                Preferensi layanan pada halaman ini belum disimpan ke tabel database permanen dan belum mengubah perilaku transaksi otomatis. Pengaturan akun dan kata sandi diproses terpisah.
            </div>
        </div>

        <div class="settings-footer">
            <span>SI Perpus · Sistem Informasi Perpustakaan Digital</span>
            <span>Terakhir dibuka: <?= e($updatedText) ?></span>
        </div>
    </form>
</div>

<script>
function togglePasswordForm() {
    const form = document.getElementById('passwordForm');
    form.hidden = !form.hidden;

    if (!form.hidden) {
        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}
</script>

<?php require '../partials/footer.php'; ?>
