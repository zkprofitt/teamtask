
<?php
session_start();

require_once __DIR__ . '/../konfigurasi/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$pesan = '';

if (isset($_GET['daftar']) && $_GET['daftar'] === 'berhasil') {
    $pesan = 'Registrasi berhasil! Silakan masuk menggunakan akunmu.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $pesan = 'Email dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
    } else {
        $stmt = $koneksi->prepare(
            'SELECT id, nama_lengkap, email, password
             FROM users
             WHERE email = ?
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['email'] = $user['email'];

            header('Location: dashboard.php');
            exit;
        }

        $pesan = 'Email atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | TEAMTASK</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        /* Input password dengan tombol hide/show */
        .password-wrapper {
            position: relative;
            width: 100%;
        }

        .password-wrapper input {
            width: 100%;
            padding-right: 48px !important;
            box-sizing: border-box;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            border: none;
            background: transparent;
            color: #94a3b8;
            cursor: pointer;
            z-index: 2;
        }

        .toggle-password:hover {
            color: #60a5fa;
        }

        .toggle-password svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* Popup loading */
        .login-loading-overlay {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: flex;
            justify-content: center;
            align-items: center;
            background: rgba(15, 23, 42, 0.35);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.25s ease, visibility 0.25s ease;
        }

        .login-loading-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .login-loading-popup {
            width: 90%;
            max-width: 320px;
            padding: 32px 25px;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            text-align: center;
            transform: scale(0.85) translateY(15px);
            opacity: 0;
            transition: transform 0.3s ease, opacity 0.3s ease;
        }

        .login-loading-overlay.active .login-loading-popup {
            transform: scale(1) translateY(0);
            opacity: 1;
        }

        .login-loading-spinner {
            width: 48px;
            height: 48px;
            margin: 0 auto 20px;
            border: 4px solid #e5e7eb;
            border-top: 4px solid #4f46e5;
            border-right: 4px solid #4f46e5;
            border-radius: 50%;
            animation: loginPopupSpin 0.8s linear infinite;
        }

        .login-loading-title {
            margin: 0 0 8px;
            color: #1e293b;
            font-size: 17px;
            font-weight: 700;
        }

        .login-loading-description {
            margin: 0;
            color: #64748b;
            font-size: 13px;
        }

        @keyframes loginPopupSpin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .login-loading-spinner {
                animation-duration: 1.8s;
            }
        }
    </style>
</head>

<body>

    <main class="auth-wrapper">
        <section class="auth-card">
            <div class="auth-logo">TEAM<span>TASK</span></div>

            <h1>Selamat Datang</h1>
            <p class="auth-description">
                Masuk untuk melanjutkan pengelolaan tugas kelompokmu.
            </p>

            <?php if ($pesan !== ''): ?>
                <div class="form-message <?= isset($_GET['daftar']) ? 'success' : 'error' ?>">
                    <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="formLogin">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        autocomplete="email"
                        placeholder="nama@email.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan password">

                        <button
                            type="button"
                            class="toggle-password"
                            id="togglePassword"
                            aria-label="Tampilkan password"
                            aria-pressed="false"
                            title="Tampilkan password">

                            <!-- Ikon mata tertutup -->
                            <svg id="iconEye" viewBox="0 0 24 24">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" id="btnLogin">
                    Masuk ke TEAMTASK
                </button>
            </form>

            <p class="auth-footer">
                Belum punya akun?
                <a href="registrasi.php">Daftar sekarang</a>
            </p>
        </section>
    </main>

    <!-- Popup Loading -->
    <div class="login-loading-overlay" id="loginLoading">
        <div class="login-loading-popup">
            <div class="login-loading-spinner"></div>
            <h3 class="login-loading-title">Memverifikasi akun...</h3>
            <p class="login-loading-description">
                Mohon tunggu sebentar, kami sedang memproses login kamu.
            </p>
        </div>
    </div>

    <script>
        // Hide dan Show Password
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');

        togglePassword.addEventListener('click', function () {
            const sedangTersembunyi = passwordInput.type === 'password';

            passwordInput.type = sedangTersembunyi ? 'text' : 'password';

            this.setAttribute('aria-pressed', String(sedangTersembunyi));
            this.setAttribute(
                'aria-label',
                sedangTersembunyi ? 'Sembunyikan password' : 'Tampilkan password'
            );
            this.title = sedangTersembunyi
                ? 'Sembunyikan password'
                : 'Tampilkan password';

            // Ganti ikon mata
            this.innerHTML = sedangTersembunyi
                ? `
                    <svg viewBox="0 0 24 24">
                        <path d="M3 3L21 21"/>
                        <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                        <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-3.1 3.9"/>
                        <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.3 0 2.5-.3 3.6-.8"/>
                    </svg>
                `
                : `
                    <svg viewBox="0 0 24 24">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                `;
        });

        // Popup Loading Login
        const formLogin = document.getElementById('formLogin');
        const btnLogin = document.getElementById('btnLogin');
        const loginLoading = document.getElementById('loginLoading');

        formLogin.addEventListener('submit', function(event) {
            if (btnLogin.disabled) {
                event.preventDefault();
                return;
            }

            btnLogin.disabled = true;

            loginLoading.classList.add('active');
            document.body.style.overflow = 'hidden';

            event.preventDefault();

            setTimeout(function() {
                formLogin.submit();
            }, 1200);
        });
    </script>

</body>
</html>
