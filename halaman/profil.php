
<?php
session_start();
require_once __DIR__ . '/../konfigurasi/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$pesan = '';
$jenis_pesan = 'error';

function h($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

function kolomAda(PDO $koneksi, string $tabel, string $kolom): bool
{
    $stmt = $koneksi->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([$tabel, $kolom]);
    return (int) $stmt->fetchColumn() > 0;
}

// Kolom foto dibuat otomatis jika belum tersedia.
if (!kolomAda($koneksi, 'users', 'foto_profil')) {
    try {
        $koneksi->exec('ALTER TABLE users ADD COLUMN foto_profil VARCHAR(255) NULL');
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

if (isset($_SESSION['flash_profil'])) {
    $pesan = $_SESSION['flash_profil']['pesan'];
    $jenis_pesan = $_SESSION['flash_profil']['jenis'];
    unset($_SESSION['flash_profil']);
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'ubah_informasi') {
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if ($nama_lengkap === '' || mb_strlen($nama_lengkap) > 100) {
                throw new RuntimeException('Nama lengkap wajib diisi dan maksimal 100 karakter.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                throw new RuntimeException('Masukkan alamat email yang valid (maksimal 150 karakter).');
            }

            $stmt = $koneksi->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $stmt->execute([$email, $user_id]);

            if ($stmt->fetch()) {
                throw new RuntimeException('Email tersebut sudah digunakan akun lain.');
            }

            $stmt = $koneksi->prepare('UPDATE users SET nama_lengkap = ?, email = ? WHERE id = ?');
            $stmt->execute([$nama_lengkap, $email, $user_id]);

            $_SESSION['nama_lengkap'] = $nama_lengkap;
            $_SESSION['flash_profil'] = [
                'jenis' => 'success',
                'pesan' => 'Informasi akun berhasil diperbarui.'
            ];

            header('Location: profil.php');
            exit;
        }

        if ($aksi === 'ubah_kata_sandi') {
            $lama = $_POST['kata_sandi_lama'] ?? '';
            $baru = $_POST['kata_sandi_baru'] ?? '';
            $konfirmasi = $_POST['konfirmasi_kata_sandi'] ?? '';

            if ($lama === '' || $baru === '' || $konfirmasi === '') {
                throw new RuntimeException('Semua kolom kata sandi wajib diisi.');
            }

            if (strlen($baru) < 8) {
                throw new RuntimeException('Kata sandi baru minimal 8 karakter.');
            }

            if ($baru !== $konfirmasi) {
                throw new RuntimeException('Konfirmasi kata sandi baru tidak cocok.');
            }

            if (!kolomAda($koneksi, 'users', 'password')) {
                throw new RuntimeException('Kolom password tidak ditemukan pada tabel users. Sesuaikan nama kolom dengan sistem login yang digunakan.');
            }

            $stmt = $koneksi->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$user_id]);
            $hashLama = $stmt->fetchColumn();

            if (!$hashLama || !password_verify($lama, $hashLama)) {
                throw new RuntimeException('Kata sandi lama tidak sesuai.');
            }

            $hashBaru = password_hash($baru, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hashBaru, $user_id]);

            $_SESSION['flash_profil'] = [
                'jenis' => 'success',
                'pesan' => 'Kata sandi berhasil diubah.'
            ];

            header('Location: profil.php');
            exit;
        }

        if ($aksi === 'unggah_foto') {
            if (!isset($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Pilih foto yang ingin diunggah.');
            }

            $file = $_FILES['foto_profil'];

            if ($file['size'] > 2 * 1024 * 1024) {
                throw new RuntimeException('Ukuran foto maksimal 2 MB.');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $ekstensiDiizinkan = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($ekstensiDiizinkan[$mime])) {
                throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
            }

            $folder = __DIR__ . '/../uploads/foto_profil';

            if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
                throw new RuntimeException('Folder penyimpanan foto tidak dapat dibuat.');
            }

            $namaFile = 'user_' . $user_id . '_' . bin2hex(random_bytes(8)) . '.' . $ekstensiDiizinkan[$mime];

            if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $namaFile)) {
                throw new RuntimeException('Foto gagal disimpan. Periksa izin folder uploads.');
            }

            $stmt = $koneksi->prepare('SELECT foto_profil FROM users WHERE id = ?');
            $stmt->execute([$user_id]);
            $fotoLama = $stmt->fetchColumn();

            $stmt = $koneksi->prepare('UPDATE users SET foto_profil = ? WHERE id = ?');
            $stmt->execute([$namaFile, $user_id]);

            if ($fotoLama && basename($fotoLama) === $fotoLama && is_file($folder . '/' . $fotoLama)) {
                @unlink($folder . '/' . $fotoLama);
            }

            $_SESSION['flash_profil'] = [
                'jenis' => 'success',
                'pesan' => 'Foto profil berhasil diperbarui.'
            ];

            header('Location: profil.php');
            exit;
        }

        throw new RuntimeException('Permintaan tidak dikenali.');
    }

    $stmt = $koneksi->prepare('SELECT id, nama_lengkap, email, foto_profil FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$user_id]);
    $pengguna = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pengguna) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
} catch (Throwable $e) {
    if ($e instanceof PDOException) {
        error_log($e->getMessage());
        $pesan = 'Terjadi kesalahan database. Periksa struktur tabel users.';
    } elseif ($e instanceof RuntimeException) {
        $pesan = $e->getMessage();
    } else {
        error_log($e->getMessage());
        $pesan = 'Terjadi kesalahan. Silakan coba kembali.';
    }

    $jenis_pesan = 'error';

    if (!isset($pengguna)) {
        $stmt = $koneksi->prepare('SELECT id, nama_lengkap, email, foto_profil FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$user_id]);

        $pengguna = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'nama_lengkap' => $_SESSION['nama_lengkap'] ?? 'Mahasiswa',
            'email' => '',
            'foto_profil' => null
        ];
    }
}

$nama = $pengguna['nama_lengkap'] ?? 'Mahasiswa';
$fotoUrl = !empty($pengguna['foto_profil'])
    ? '../uploads/foto_profil/' . rawurlencode(basename($pengguna['foto_profil']))
    : '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | TEAMTASK</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .profil-grid {
            display: grid;
            grid-template-columns: minmax(260px, .8fr) minmax(0, 1.6fr);
            gap: 22px;
            align-items: start;
        }

        .profil-card {
            background: var(--kartu, #141f31);
            color: var(--teks, #f8fafc);
            border: 1px solid var(--garis, #263247);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .12);
            margin-bottom: 20px;
        }

        .profil-avatar {
            width: 112px;
            height: 112px;
            border-radius: 50%;
            object-fit: cover;
            background: #263247;
            border: 4px solid var(--garis, #263247);
            box-shadow: 0 2px 12px #00000030;
        }

        .profil-avatar-fallback {
            width: 112px;
            height: 112px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #2563eb25;
            color: #93c5fd;
            font-size: 40px;
            font-weight: 700;
            border: 4px solid var(--garis, #263247);
        }

        .profil-identitas {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .profil-subtitle {
            color: var(--teks-redup, #94a3b8);
            font-size: 14px;
        }

        .profil-form {
            display: grid;
            gap: 15px;
        }

        .profil-form .form-group {
            margin: 0;
        }

        .profil-form input {
            width: 100%;
            box-sizing: border-box;
        }

        .profil-form input[type=text],
        .profil-form input[type=email],
        .profil-form input[type=password],
        .profil-form input[type=file] {
            background: var(--latar-input, #0f172a);
            color: var(--teks, #f8fafc);
            border: 1px solid var(--garis, #334155);
            border-radius: 9px;
        }

        .profil-form input:focus {
            outline: none;
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px #60a5fa25;
        }

        .profil-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 5px;
        }

        .profil-section-title {
            margin: 0 0 7px;
            font-size: 18px;
            color: var(--teks, #f8fafc);
        }

        .profil-section-desc {
            margin: 0 0 20px;
            color: var(--teks-redup, #94a3b8);
            font-size: 14px;
            line-height: 1.6;
        }

        .btn-danger {
            background: #7f1d1d25;
            color: #fca5a5;
            border: 1px solid #7f1d1d;
        }

        .logout-card {
            border-color: #7f1d1d80;
        }

        .logout-card p {
            color: var(--teks-redup, #94a3b8);
            font-size: 14px;
        }

        .profil-card hr {
            border-top-color: var(--garis, #263247) !important;
        }

        /* POPUP KONFIRMASI LOGOUT */
        .popup-overlay-logout {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(2, 6, 23, .65);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            opacity: 0;
            visibility: hidden;
            transition: opacity .2s ease, visibility .2s ease;
        }

        .popup-overlay-logout.aktif {
            opacity: 1;
            visibility: visible;
        }

        .popup-box-logout {
            width: 100%;
            max-width: 390px;
            padding: 28px;
            text-align: center;
            background: var(--kartu, #141f31);
            color: var(--teks, #f8fafc);
            border: 1px solid var(--garis, #334155);
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .4);
            transform: translateY(12px) scale(.96);
            transition: transform .2s ease;
        }

        .popup-overlay-logout.aktif .popup-box-logout {
            transform: translateY(0) scale(1);
        }

        .popup-icon-logout {
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            border-radius: 50%;
            background: #7f1d1d30;
            color: #fca5a5;
            font-size: 28px;
            font-weight: 700;
        }

        .popup-box-logout h3 {
            margin: 0 0 10px;
            font-size: 20px;
            color: var(--teks, #f8fafc);
        }

        .popup-box-logout p {
            margin: 0;
            color: var(--teks-redup, #94a3b8);
            font-size: 14px;
            line-height: 1.6;
        }

        .popup-actions-logout {
            display: flex;
            gap: 10px;
            margin-top: 24px;
        }

        .popup-actions-logout button {
            flex: 1;
            padding: 11px 15px;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s ease;
        }

        .popup-btn-batal-logout {
            background: var(--latar-input, #0f172a);
            color: var(--teks, #f8fafc);
            border: 1px solid var(--garis, #334155);
        }

        .popup-btn-batal-logout:hover {
            background: #334155;
        }

        .popup-btn-konfirmasi-logout {
            background: #dc2626;
            color: white;
            border: 1px solid #dc2626;
        }

        .popup-btn-konfirmasi-logout:hover {
            background: #b91c1c;
        }

        @media(max-width:800px) {
            .profil-grid {
                grid-template-columns: 1fr;
            }

            .profil-card {
                padding: 18px;
            }
        }

        @media(max-width:420px) {
            .popup-box-logout {
                padding: 23px 18px;
            }
        }
    </style>
</head>

<body>
    <div class="app-layout" id="appLayout">
        <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

        <aside class="sidebar" id="sidebar">
            <a href="dashboard.php" class="brand">TEAM<span>TASK</span></a>
            <div class="sidebar-label">Menu Utama</div>

            <nav class="nav-menu">
                <a href="dashboard.php" class="nav-link">
                    <span class="ikon-menu">▦</span>
                    <span class="nav-text">Dashboard</span>
                </a>

                <a href="kelompok.php" class="nav-link">
                    <span class="ikon-menu">♧</span>
                    <span class="nav-text">Kelompok</span>
                </a>

                <a href="proyek.php" class="nav-link">
                    <span class="ikon-menu">▤</span>
                    <span class="nav-text">Proyek</span>
                </a>

                <a href="tugas.php" class="nav-link">
                    <span class="ikon-menu">☑</span>
                    <span class="nav-text">Tugas Saya</span>
                </a>

                <div class="sidebar-label">Akun</div>

                <a href="profil.php" class="nav-link active">
                    <span class="ikon-menu">♙</span>
                    <span class="nav-text">Profil Saya</span>
                </a>
            </nav>

            <div class="sidebar-bottom">
                <a href="#" class="nav-link" onclick="bukaPopupLogout(event)">
                    <span class="ikon-menu">↪</span>
                    <span class="nav-text">Keluar</span>
                </a>
            </div>
        </aside>

        <main class="main-area">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="sidebar-toggle" id="sidebarToggle"
                        aria-label="Buka atau tutup sidebar"
                        aria-controls="sidebar" aria-expanded="true">☰</button>

                    <div class="topbar-title">TEAMTASK — Profil Saya</div>
                </div>

                <div class="nama-pengguna">
                    Halo, <strong><?= h($nama) ?></strong>
                </div>
            </header>

            <div class="page-content">
                <section class="page-heading">
                    <div>
                        <h1>Profil Saya</h1>
                        <p class="text-muted">Kelola foto, informasi akun, dan keamanan akunmu.</p>
                    </div>
                </section>

                <?php if ($pesan !== ''): ?>
                    <div class="form-message <?= h($jenis_pesan) ?>">
                        <?= h($pesan) ?>
                    </div>
                <?php endif; ?>

                <div class="profil-grid">
                    <section class="profil-card">
                        <div class="profil-identitas">
                            <?php if ($fotoUrl !== ''): ?>
                                <img class="profil-avatar"
                                    src="<?= h($fotoUrl) ?>?v=<?= time() ?>"
                                    alt="Foto profil">
                            <?php else: ?>
                                <div class="profil-avatar-fallback">
                                    <?= h(mb_strtoupper(mb_substr($nama, 0, 1))) ?>
                                </div>
                            <?php endif; ?>

                            <h2 style="margin:5px 0 0"><?= h($nama) ?></h2>
                            <div class="profil-subtitle">
                                <?= h($pengguna['email'] ?? '') ?>
                            </div>
                        </div>

                        <hr style="border:0;border-top:1px solid var(--garis,#263247);margin:22px 0">

                        <h3 class="profil-section-title">Foto Profil</h3>
                        <p class="profil-section-desc">
                            Gunakan foto JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.
                        </p>

                        <form method="POST" enctype="multipart/form-data" class="profil-form">
                            <input type="hidden" name="aksi" value="unggah_foto">

                            <div class="form-group">
                                <label for="foto_profil">Pilih foto</label>
                                <input type="file" id="foto_profil" name="foto_profil"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    required>
                            </div>

                            <div class="profil-actions">
                                <button type="submit" class="btn btn-primary">Simpan Foto</button>
                            </div>
                        </form>
                    </section>

                    <div>
                        <section class="profil-card">
                            <h2 class="profil-section-title">Informasi Akun</h2>
                            <p class="profil-section-desc">
                                Perbarui nama lengkap dan alamat email akunmu.
                            </p>

                            <form method="POST" class="profil-form">
                                <input type="hidden" name="aksi" value="ubah_informasi">

                                <div class="form-group">
                                    <label for="nama_lengkap">Nama lengkap</label>
                                    <input type="text" id="nama_lengkap" name="nama_lengkap"
                                        maxlength="100"
                                        value="<?= h($pengguna['nama_lengkap'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="form-group">
                                    <label for="email">Alamat email</label>
                                    <input type="email" id="email" name="email"
                                        maxlength="150"
                                        value="<?= h($pengguna['email'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="profil-actions">
                                    <button type="submit" class="btn btn-primary">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </section>

                        <section class="profil-card">
                            <h2 class="profil-section-title">Ubah Kata Sandi</h2>
                            <p class="profil-section-desc">
                                Masukkan kata sandi lama untuk mengatur kata sandi baru.
                                Minimal 8 karakter.
                            </p>

                            <form method="POST" class="profil-form" autocomplete="off">
                                <input type="hidden" name="aksi" value="ubah_kata_sandi">

                                <div class="form-group">
                                    <label for="kata_sandi_lama">Kata sandi lama</label>
                                    <input type="password" id="kata_sandi_lama"
                                        name="kata_sandi_lama"
                                        autocomplete="current-password" required>
                                </div>

                                <div class="form-group">
                                    <label for="kata_sandi_baru">Kata sandi baru</label>
                                    <input type="password" id="kata_sandi_baru"
                                        name="kata_sandi_baru" minlength="8"
                                        autocomplete="new-password" required>
                                </div>

                                <div class="form-group">
                                    <label for="konfirmasi_kata_sandi">Konfirmasi kata sandi baru</label>
                                    <input type="password" id="konfirmasi_kata_sandi"
                                        name="konfirmasi_kata_sandi" minlength="8"
                                        autocomplete="new-password" required>
                                </div>

                                <div class="profil-actions">
                                    <button type="submit" class="btn btn-primary">
                                        Ubah Kata Sandi
                                    </button>
                                </div>
                            </form>
                        </section>

                        <section class="profil-card logout-card">
                            <h2 class="profil-section-title">Keluar Akun</h2>
                            <p>Pastikan perubahan akun sudah tersimpan sebelum keluar.</p>

                            <button type="button" class="btn btn-danger"
                                onclick="bukaPopupLogout(event)">
                                Keluar dari Akun
                            </button>
                        </section>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- POPUP KONFIRMASI LOGOUT -->
    <div id="popupLogout" class="popup-overlay-logout" aria-hidden="true">
        <div class="popup-box-logout"
            role="dialog"
            aria-modal="true"
            aria-labelledby="judulPopupLogout">

            <div class="popup-icon-logout" aria-hidden="true">↪</div>

            <h3 id="judulPopupLogout">Keluar dari Akun?</h3>

            <p>
                Apakah kamu yakin ingin keluar dari akun TEAMTASK?
                Kamu perlu login kembali untuk mengakses akunmu.
            </p>

            <div class="popup-actions-logout">
                <button type="button"
                    class="popup-btn-batal-logout"
                    id="batalPopupLogout">
                    Batal
                </button>

                <button type="button"
                    class="popup-btn-konfirmasi-logout"
                    id="konfirmasiPopupLogout">
                    Ya, Logout
                </button>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const sidebar = document.getElementById('sidebar');
            const tombol = document.getElementById('sidebarToggle');
            const overlay = document.getElementById('sidebarOverlay');
            const layout = document.getElementById('appLayout');

            if (!sidebar || !tombol || !overlay || !layout) return;

            const tampilanPonsel = () =>
                window.matchMedia('(max-width: 700px)').matches;

            function aturSidebar(buka) {
                sidebar.classList.toggle('closed', !buka);
                layout.classList.toggle('sidebar-collapsed', !buka);

                const aktif = tampilanPonsel() && buka;

                overlay.classList.toggle('active', aktif);
                document.body.classList.toggle('sidebar-open', aktif);

                tombol.setAttribute('aria-expanded', String(buka));
                tombol.innerHTML = '&#9776;';
            }

            tombol.addEventListener('click', () => {
                aturSidebar(sidebar.classList.contains('closed'));
            });

            overlay.addEventListener('click', () => aturSidebar(false));

            sidebar.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    if (tampilanPonsel()) aturSidebar(false);
                });
            });

            let sebelumnyaPonsel = tampilanPonsel();

            window.addEventListener('resize', () => {
                const sekarang = tampilanPonsel();

                if (sekarang !== sebelumnyaPonsel) {
                    aturSidebar(!sekarang);
                    sebelumnyaPonsel = sekarang;
                }
            });

            aturSidebar(!tampilanPonsel());
        })();

        // POPUP KONFIRMASI LOGOUT
        (() => {
            const popup = document.getElementById('popupLogout');
            const tombolBatal = document.getElementById('batalPopupLogout');
            const tombolKonfirmasi = document.getElementById('konfirmasiPopupLogout');

            function bukaPopupLogout(event) {
                if (event) event.preventDefault();

                popup.classList.add('aktif');
                popup.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';

                tombolBatal.focus();
            }

            function tutupPopupLogout() {
                popup.classList.remove('aktif');
                popup.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }

            window.bukaPopupLogout = bukaPopupLogout;

            tombolBatal.addEventListener('click', tutupPopupLogout);

            tombolKonfirmasi.addEventListener('click', () => {
                window.location.href = 'logout.php';
            });

            popup.addEventListener('click', event => {
                if (event.target === popup) {
                    tutupPopupLogout();
                }
            });

            document.addEventListener('keydown', event => {
                if (
                    event.key === 'Escape' &&
                    popup.classList.contains('aktif')
                ) {
                    tutupPopupLogout();
                }
            });
        })();
    </script>
</body>

</html>
