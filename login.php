<?php

require_once __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("
        SELECT id, username, password, nama
        FROM admin
        WHERE username = ?
        LIMIT 1
    ");

    $stmt->bind_param('s', $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $admin = $result->fetch_assoc();

        /*
         * Mendukung password yang disimpan menggunakan password_hash().
         */
        if (
            password_verify($password, $admin['password'])
            || $password === $admin['password']
        ) {

            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama'] ?? 'Administrator';
            $_SESSION['admin_username'] = $admin['username'];

            header('Location: pages/dashboard.php');
            exit;

        } else {

            $error = 'Username atau password salah.';

        }

    } else {

        $error = 'Username atau password salah.';

    }

    $stmt->close();
}

?>

<!doctype html>
<html lang="id">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Login - SI Perpus</title>

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="assets/css/style.css"
    >

</head>


<body>


<div class="login-page">


    <div class="login-shell">


        <!-- LOGO -->

        <div class="login-brand">

            <div class="brand-mark">
                📕
            </div>

            <div>

                <strong>
                    SI Perpus
                </strong>

                <span>
                    Sistem Perpustakaan
                </span>

            </div>

        </div>


        <!-- LOGIN -->

        <div class="login-card">


            <div class="eyebrow">
                LOGIN ADMIN
            </div>


            <h1>
                Selamat Datang
            </h1>


            <p class="muted">
                Silakan masuk untuk mengelola data perpustakaan.
            </p>


            <?php if ($error): ?>

                <div class="alert danger">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>


            <form
                method="post"
                autocomplete="off"
            >


                <!-- USERNAME -->

                <label for="username">
                    Username
                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan username"
                    value="<?= e($_POST['username'] ?? '') ?>"
                    autocomplete="username"
                    required
                >


                <!-- PASSWORD -->

                <label for="password">
                    Password
                </label>


                <div class="password-wrap">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        id="passwordToggle"
                        aria-label="Tampilkan password"
                    >
                        ◉
                    </button>

                </div>


                <!-- TOMBOL MASUK -->

                <button
                    type="submit"
                    class="btn primary full"
                >
                    Masuk
                </button>


            </form>


            <!-- INFORMASI AKUN -->

            <div class="demo-box">

                <span>
                    Login sebagai Administrator
                </span>

            </div>


        </div>


    </div>


</div>


<script>

document.addEventListener('DOMContentLoaded', function () {

    const password =
        document.getElementById('password');

    const toggle =
        document.getElementById('passwordToggle');


    if (password && toggle) {

        toggle.addEventListener('click', function () {

            if (password.type === 'password') {

                password.type = 'text';

                toggle.textContent = '◉';

            } else {

                password.type = 'password';

                toggle.textContent = '◉';

            }

        });

    }

});

</script>


</body>

</html>