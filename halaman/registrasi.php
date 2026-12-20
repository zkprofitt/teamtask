
<?php
session_start();
require_once __DIR__ . '/../konfigurasi/koneksi.php';

$pesan = '';
$jenis_pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($nama === '' || $email === '' || $password === '') {
        $pesan = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $pesan = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $pesan = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $cek = $koneksi->prepare(
                'SELECT id FROM users WHERE email = ? OR (nim = ? AND ? <> "")'
            );
            $cek->execute([$email, $nim, $nim]);

            if ($cek->fetch()) {
                $pesan = 'Email atau NIM sudah terdaftar.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $sql = 'INSERT INTO users
                    (nama_lengkap, email, password, nim)
                    VALUES (?, ?, ?, ?)';

                $stmt = $koneksi->prepare($sql);
                $stmt->execute([
                    $nama,
                    $email,
                    $hash,
                    $nim !== '' ? $nim : null
                ]);

                header('Location: login.php?daftar=berhasil');
                exit;
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $pesan = 'Registrasi gagal. Silakan coba kembali.';
        }
    }

    $jenis_pesan = 'error';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi | TEAMTASK</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #081e49;
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 24px;
        }

        .kartu {
            width: 100%;
            max-width: 440px;
            background: white;
            padding: 32px;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(15, 23, 42, .08);
        }

        h1 {
            margin: 0 0 8px;
            font-size: 28px;
        }

        .deskripsi {
            color: #64748b;
            margin-bottom: 24px;
        }

        label {
            display: block;
            margin: 16px 0 7px;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 15px;
        }

        input:focus {
            outline: 2px solid #93c5fd;
            border-color: #2563eb;
        }

        button {
            width: 100%;
            margin-top: 24px;
            padding: 13px;
            border: 0;
            border-radius: 8px;
            background: #2563eb;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .pesan {
            padding: 12px;
            border-radius: 8px;
            background: #fee2e2;
            color: #991b1b;
            font-size: 14px;
        }

        .tautan {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }

        /* Wrapper input password */
        .password-wrapper {
            position: relative;
            width: 100%;
        }

        .password-wrapper input {
            width: 100%;
            padding-right: 48px !important;
        }

        /* Tombol hide/show password */
        .toggle-password {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            width: 28px;
            height: 28px;
            margin: 0 !important;
            padding: 0 !important;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 5px;
            background: transparent !important;
            color: #94a3b8;
            cursor: pointer;
            z-index: 2;
        }

        .toggle-password:hover {
            background: transparent !important;
            color: #2563eb;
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

        .toggle-password:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }
    </style>
</head>

<body>
    <main class="auth-wrapper">
        <section class="auth-card">
            <div class="auth-logo">TEAM<span>TASK</span></div>

            <h1>Buat Akun</h1>
            <p class="auth-description">
                Ayo Kelola tugas kelompok kuliah dengan lebih teratur,
                mudah, dan transparan.
            </p>

            <?php if ($pesan !== ''): ?>
                <div class="form-message error">
                    <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="nama_lengkap">Nama lengkap</label>
                    <input
                        id="nama_lengkap"
                        name="nama_lengkap"
                        maxlength="100"
                        required
                        autocomplete="name"
                        placeholder="Masukkan nama lengkap"
                        value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="nim">NIM (opsional)</label>
                    <input
                        id="nim"
                        name="nim"
                        maxlength="30"
                        autocomplete="off"
                        placeholder="Masukkan NIM"
                        value="<?= htmlspecialchars($_POST['nim'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        maxlength="150"
                        required
                        autocomplete="email"
                        placeholder="nama@email.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <div class="password-wrapper">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            minlength="8"
                            required
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter">

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="password"
                            aria-label="Tampilkan password"
                            aria-pressed="false"
                            title="Tampilkan password">

                            <svg viewBox="0 0 24 24">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="konfirmasi_password">Konfirmasi password</label>

                    <div class="password-wrapper">
                        <input
                            id="konfirmasi_password"
                            type="password"
                            name="konfirmasi_password"
                            minlength="8"
                            required
                            autocomplete="new-password"
                            placeholder="Ulangi password">

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="konfirmasi_password"
                            aria-label="Tampilkan konfirmasi password"
                            aria-pressed="false"
                            title="Tampilkan password">

                            <svg viewBox="0 0 24 24">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    Daftar Sekarang
                </button>
            </form>

            <p class="auth-footer">
                Sudah punya akun?
                <a href="login.php">Masuk di sini</a>
            </p>
        </section>
    </main>

    <script>
        // Fitur Hide dan Show Password
        document.querySelectorAll('.toggle-password').forEach(function(tombol) {
            tombol.addEventListener('click', function() {
                const targetId = this.dataset.target;
                const input = document.getElementById(targetId);

                const sedangTersembunyi = input.type === 'password';

                input.type = sedangTersembunyi ? 'text' : 'password';

                this.setAttribute('aria-pressed', String(sedangTersembunyi));

                this.setAttribute(
                    'aria-label',
                    sedangTersembunyi
                        ? 'Sembunyikan password'
                        : 'Tampilkan password'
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
        });
    </script>
</body>

</html>
