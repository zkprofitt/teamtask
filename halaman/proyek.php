
<?php
session_start();

require_once __DIR__ . '/../konfigurasi/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'] ?? 'Mahasiswa';

function e($nilai): string
{
    return htmlspecialchars((string) ($nilai ?? ''), ENT_QUOTES, 'UTF-8');
}

function labelStatusProyek(string $status): string
{
    return match ($status) {
        'selesai' => 'Selesai',
        'berjalan' => 'Sedang Dikerjakan',
        'perencanaan' => 'Belum Dikerjakan',
        default => 'Belum Dikerjakan'
    };
}

function kelasStatusProyek(string $status): string
{
    return match ($status) {
        'selesai' => 'status-selesai',
        'berjalan' => 'status-proses',
        'perencanaan' => 'status-belum',
        default => 'status-belum'
    };
}

function anggotaKelompok(PDO $koneksi, int $group_id, int $user_id): bool
{
    $stmt = $koneksi->prepare(
        'SELECT COUNT(*) FROM group_members
         WHERE group_id = ? AND user_id = ?'
    );
    $stmt->execute([$group_id, $user_id]);

    return (int) $stmt->fetchColumn() > 0;
}

$pesan = '';
$jenis_pesan = 'error';
$mode_edit = false;
$data_edit = null;

// Kelompok yang diikuti pengguna.
$stmt = $koneksi->prepare(
    'SELECT sg.id, sg.nama_kelompok
     FROM student_groups sg
     INNER JOIN group_members gm ON gm.group_id = sg.id
     WHERE gm.user_id = ?
     ORDER BY sg.nama_kelompok ASC'
);
$stmt->execute([$user_id]);
$daftar_kelompok = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses formulir.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $project_id = (int) ($_POST['project_id'] ?? 0);
        $group_id = (int) ($_POST['group_id'] ?? 0);
        $nama_proyek = trim($_POST['nama_proyek'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $tanggal_mulai = trim($_POST['tanggal_mulai'] ?? '');
        $tenggat_waktu = trim($_POST['tenggat_waktu'] ?? '');

        // Status disesuaikan dengan ENUM database.
        $status = $_POST['status'] ?? 'perencanaan';

        $status_valid = [
            'perencanaan',
            'berjalan',
            'selesai'
        ];

        $tanggal_valid = static function (string $tanggal): bool {
            if ($tanggal === '') {
                return true;
            }

            $hasil = DateTime::createFromFormat('!Y-m-d', $tanggal);

            return $hasil !== false
                && $hasil->format('Y-m-d') === $tanggal;
        };

        if ($nama_proyek === '') {
            $pesan = 'Nama proyek wajib diisi.';
        } elseif (!anggotaKelompok($koneksi, $group_id, $user_id)) {
            $pesan = 'Pilih kelompok yang benar-benar kamu ikuti.';
        } elseif (!in_array($status, $status_valid, true)) {
            $pesan = 'Status proyek tidak valid.';
        } elseif (
            !$tanggal_valid($tanggal_mulai) ||
            !$tanggal_valid($tenggat_waktu)
        ) {
            $pesan = 'Tanggal yang dimasukkan tidak valid.';
        } elseif (
            $tanggal_mulai !== '' &&
            $tenggat_waktu !== '' &&
            $tenggat_waktu < $tanggal_mulai
        ) {
            $pesan = 'Tenggat waktu tidak boleh sebelum tanggal mulai.';
        } else {
            try {
                if ($project_id > 0) {
                    // Pastikan proyek memang berada di kelompok yang diikuti.
                    $cek = $koneksi->prepare(
                        'SELECT p.id
                         FROM projects p
                         INNER JOIN group_members gm
                            ON gm.group_id = p.group_id
                         WHERE p.id = ? AND gm.user_id = ?'
                    );
                    $cek->execute([$project_id, $user_id]);

                    if (!$cek->fetchColumn()) {
                        $pesan = 'Proyek tidak ditemukan atau kamu tidak punya akses.';
                    } else {
                        $stmt = $koneksi->prepare(
                            'UPDATE projects
                             SET group_id = ?,
                                 nama_proyek = ?,
                                 deskripsi = ?,
                                 tanggal_mulai = ?,
                                 tenggat_waktu = ?,
                                 status = ?
                             WHERE id = ?'
                        );

                        $stmt->execute([
                            $group_id,
                            $nama_proyek,
                            $deskripsi,
                            $tanggal_mulai ?: null,
                            $tenggat_waktu ?: null,
                            $status,
                            $project_id
                        ]);

                        header('Location: proyek.php?pesan=edit');
                        exit;
                    }
                } else {
                    $stmt = $koneksi->prepare(
                        'INSERT INTO projects
                         (group_id, nama_proyek, deskripsi,
                          tanggal_mulai, tenggat_waktu, status, dibuat_oleh)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );

                    $stmt->execute([
                        $group_id,
                        $nama_proyek,
                        $deskripsi,
                        $tanggal_mulai ?: null,
                        $tenggat_waktu ?: null,
                        $status,
                        $user_id
                    ]);

                    header('Location: proyek.php?pesan=tambah');
                    exit;
                }
            } catch (PDOException $err) {
                die('<pre>Gagal menyimpan proyek: '
                    . htmlspecialchars($err->getMessage(), ENT_QUOTES, 'UTF-8')
                    . '</pre>');
            }
        }
    } elseif ($aksi === 'hapus') {
        $project_id = (int) ($_POST['project_id'] ?? 0);

        $cek = $koneksi->prepare(
            'SELECT p.id
             FROM projects p
             INNER JOIN group_members gm ON gm.group_id = p.group_id
             WHERE p.id = ? AND gm.user_id = ?'
        );
        $cek->execute([$project_id, $user_id]);

        if ($cek->fetchColumn()) {
            try {
                $hapus = $koneksi->prepare(
                    'DELETE FROM projects WHERE id = ?'
                );
                $hapus->execute([$project_id]);

                header('Location: proyek.php?pesan=hapus');
                exit;
            } catch (PDOException $err) {
                $pesan = 'Proyek tidak bisa dihapus. Mungkin masih digunakan oleh data tugas.';
            }
        } else {
            $pesan = 'Proyek tidak ditemukan atau kamu tidak punya akses.';
        }
    }
}

// Notifikasi setelah operasi berhasil.
if (isset($_GET['pesan'])) {
    $notifikasi = [
        'tambah' => 'Proyek berhasil dibuat!',
        'edit' => 'Perubahan proyek berhasil disimpan!',
        'hapus' => 'Proyek berhasil dihapus!'
    ];

    if (isset($notifikasi[$_GET['pesan']])) {
        $pesan = $notifikasi[$_GET['pesan']];
        $jenis_pesan = 'sukses';
    }
}

// Data proyek yang akan diedit.
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];

    $stmt = $koneksi->prepare(
        'SELECT p.*
         FROM projects p
         INNER JOIN group_members gm ON gm.group_id = p.group_id
         WHERE p.id = ? AND gm.user_id = ?'
    );
    $stmt->execute([$edit_id, $user_id]);
    $data_edit = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($data_edit) {
        $mode_edit = true;
    } else {
        $pesan = 'Proyek tidak ditemukan atau kamu tidak punya akses.';
        $jenis_pesan = 'error';
    }
}

// Daftar proyek.
$stmt = $koneksi->prepare(
    'SELECT p.*, sg.nama_kelompok, u.nama_lengkap AS nama_pembuat
     FROM projects p
     INNER JOIN student_groups sg ON sg.id = p.group_id
     INNER JOIN group_members gm ON gm.group_id = p.group_id
     LEFT JOIN users u ON u.id = p.dibuat_oleh
     WHERE gm.user_id = ?
     ORDER BY p.created_at DESC'
);
$stmt->execute([$user_id]);
$daftar_proyek = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_proyek = count($daftar_proyek);
$total_selesai = 0;
$total_proses = 0;
$total_belum = 0;

foreach ($daftar_proyek as $proyek) {
    if ($proyek['status'] === 'selesai') {
        $total_selesai++;
    } elseif ($proyek['status'] === 'berjalan') {
        $total_proses++;
    } else {
        $total_belum++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Proyek | TEAMTASK</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .ikon-menu {
            width: 22px;
            text-align: center;
            flex-shrink: 0;
        }

        .sapaan {
            color: var(--teks-redup);
            margin-bottom: 0;
        }

        .nama-pengguna {
            font-size: 13px;
            color: var(--teks-redup);
        }

        .logo-kecil {
            color: var(--kuning);
        }

        .proyek-statistik {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .proyek-statistik .stat-card {
            min-width: 0;
        }

        .proyek-form-card {
            margin-bottom: 24px;
        }

        .proyek-form-heading {
            padding-bottom: 18px;
            margin-bottom: 22px;
            border-bottom: 1px solid var(--garis);
        }

        .proyek-form-heading h2 {
            margin: 0 0 6px;
            font-size: 18px;
        }

        .proyek-form-heading p {
            margin: 0;
            color: var(--teks-redup);
            font-size: 13px;
        }

        .proyek-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 20px;
        }

        .proyek-field {
            min-width: 0;
        }

        .proyek-field.full {
            grid-column: 1 / -1;
        }

        .proyek-field label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .proyek-field input,
        .proyek-field select,
        .proyek-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 12px 13px;
            border: 1px solid var(--garis);
            border-radius: 9px;
            background: var(--latar, #fff);
            color: inherit;
            font: inherit;
            font-size: 14px;
        }

        .proyek-field textarea {
            min-height: 100px;
            resize: vertical;
        }

        .proyek-field input:focus,
        .proyek-field select:focus,
        .proyek-field textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px #3b82f620;
        }

        .proyek-form-actions {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 4px;
        }

        .proyek-notifikasi {
            margin-bottom: 20px;
            padding: 14px 18px;
            border: 1px solid var(--garis);
            border-radius: 10px;
            font-size: 14px;
        }

        .proyek-notifikasi.sukses {
            color: #15803d;
            background: #22c55e12;
            border-color: #22c55e55;
        }

        .proyek-notifikasi.error {
            color: #dc2626;
            background: #ef444412;
            border-color: #ef444455;
        }

        .proyek-tabel-card {
            padding: 0;
            overflow: hidden;
        }

        .proyek-tabel-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 22px 24px;
            border-bottom: 1px solid var(--garis);
        }

        .proyek-tabel-heading h2 {
            margin: 0;
            font-size: 18px;
        }

        .proyek-tabel-heading p {
            margin: 5px 0 0;
            font-size: 13px;
            color: var(--teks-redup);
        }

        /* Search bar proyek */
        .proyek-pencarian {
            position: relative;
            width: min(100%, 360px);
            margin: 0 24px 18px;
        }

        .proyek-pencarian input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px 14px 12px 40px;
            border: 1px solid var(--garis);
            border-radius: 9px;
            background: var(--latar, #fff);
            color: var(--teks);
            font: inherit;
            font-size: 13px;
            outline: none;
        }

        .proyek-pencarian input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px #3b82f620;
        }

        .proyek-pencarian::before {
            content: '⌕';
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--teks-redup);
            font-size: 21px;
            pointer-events: none;
        }

        .proyek-hasil-pencarian {
            display: none;
            padding: 22px 20px;
            color: var(--teks-redup);
            text-align: center;
            font-size: 13px;
        }

        .proyek-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .proyek-table-wrap table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .proyek-table-wrap th,
        .proyek-table-wrap td {
            padding: 15px 20px;
            border-bottom: 1px solid var(--garis);
            vertical-align: middle;
        }

        .proyek-table-wrap th {
            color: var(--teks-redup);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
            white-space: nowrap;
        }

        .proyek-table-wrap td {
            font-size: 13px;
        }

        .proyek-table-wrap tbody tr:last-child td {
            border-bottom: none;
        }

        .proyek-table-wrap tbody tr:hover {
            background: #64748b08;
        }

        .proyek-nama {
            min-width: 180px;
        }

        .proyek-nama strong {
            display: block;
            margin-bottom: 5px;
            color: var(--teks);
            font-size: 14px;
        }

        .proyek-deskripsi {
            display: block;
            max-width: 280px;
            color: var(--teks-redup);
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .proyek-aksi {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .proyek-aksi a,
        .proyek-aksi button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 11px;
            border: 1px solid var(--garis);
            border-radius: 7px;
            background: transparent;
            color: var(--teks);
            font: inherit;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
        }

        .proyek-aksi a:hover {
            border-color: #3b82f6;
            color: #3b82f6;
        }

        .proyek-aksi button {
            color: #dc2626;
            border-color: #ef444455;
        }

        .proyek-aksi button:hover {
            background: #ef444412;
        }

        .proyek-aksi form {
            margin: 0;
        }

        .proyek-kosong {
            padding: 42px 20px;
            text-align: center;
            color: var(--teks-redup);
        }

        .proyek-kosong .kosong-ikon {
            margin-bottom: 12px;
            font-size: 36px;
        }

        .proyek-kosong strong {
            display: block;
            color: var(--teks);
        }

        .proyek-kosong p {
            margin: 8px 0 18px;
            font-size: 13px;
        }

        @media (max-width: 900px) {
            .proyek-statistik {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .proyek-statistik {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .proyek-form {
                grid-template-columns: 1fr;
            }

            .proyek-field.full,
            .proyek-form-actions {
                grid-column: auto;
            }

            .proyek-tabel-heading {
                padding: 18px;
            }

            .proyek-pencarian {
                width: auto;
                margin: 0 18px 16px;
            }

            .proyek-table-wrap th,
            .proyek-table-wrap td {
                padding: 12px;
            }

            .proyek-aksi {
                flex-direction: column;
                align-items: stretch;
            }

            .proyek-aksi a,
            .proyek-aksi button {
                width: 100%;
                box-sizing: border-box;
            }
        }

        /* Popup konfirmasi hapus proyek */
        .modal-hapus-proyek {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(2, 6, 23, .72);
            backdrop-filter: blur(4px);
        }

        .modal-hapus-proyek.aktif {
            display: flex;
        }

        .modal-hapus-proyek-konten {
            width: min(100%, 420px);
            padding: 28px;
            border: 1px solid var(--garis);
            border-radius: 18px;
            background: var(--card, #142033);
            color: var(--teks, #f8fafc);
            box-shadow: 0 24px 70px rgba(0, 0, 0, .4);
            text-align: center;
            animation: modalProyekMasuk .18s ease-out;
        }

        @keyframes modalProyekMasuk {
            from {
                opacity: 0;
                transform: translateY(10px) scale(.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-hapus-proyek-ikon {
            display: grid;
            place-items: center;
            width: 58px;
            height: 58px;
            margin: 0 auto 16px;
            border-radius: 16px;
            color: #f87171;
            background: rgba(239, 68, 68, .13);
            font-size: 27px;
        }

        .modal-hapus-proyek h3 {
            margin: 0 0 9px;
            font-size: 19px;
        }

        .modal-hapus-proyek p {
            margin: 0;
            color: var(--teks-redup, #94a3b8);
            font-size: 13px;
            line-height: 1.65;
        }

        .modal-hapus-proyek-aksi {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 24px;
        }

        .modal-hapus-proyek-aksi button {
            min-width: 112px;
            padding: 11px 16px;
            border: 1px solid var(--garis);
            border-radius: 9px;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .modal-proyek-batal {
            color: var(--teks);
            background: transparent;
        }

        .modal-proyek-konfirmasi {
            color: #fff;
            border-color: #dc2626 !important;
            background: #dc2626;
        }

        .modal-proyek-konfirmasi:hover {
            background: #b91c1c;
        }

        @media (max-width: 480px) {
            .modal-hapus-proyek-konten {
                padding: 24px 19px;
            }

            .modal-hapus-proyek-aksi {
                flex-direction: column-reverse;
            }

            .modal-hapus-proyek-aksi button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="app-layout" id="appLayout">

        <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

        <aside class="sidebar" id="sidebar">
            <a href="dashboard.php" class="brand">
                TEAM<span>TASK</span>
            </a>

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

                <a href="proyek.php" class="nav-link active">
                    <span class="ikon-menu">▤</span>
                    <span class="nav-text">Proyek</span>
                </a>

                <a href="tugas.php" class="nav-link">
                    <span class="ikon-menu">☑</span>
                    <span class="nav-text">Tugas Saya</span>
                </a>

                <div class="sidebar-label">Akun</div>

                <a href="profil.php" class="nav-link">
                    <span class="ikon-menu">♙</span>
                    <span class="nav-text">Profil Saya</span>
                </a>
            </nav>

            <div class="sidebar-bottom">
                <a href="logout.php" class="nav-link">
                    <span class="ikon-menu">↪</span>
                    <span class="nav-text">Keluar</span>
                </a>
            </div>
        </aside>

        <main class="main-area">

            <header class="topbar">
                <div class="topbar-left">
                    <button
                        type="button"
                        class="sidebar-toggle"
                        id="sidebarToggle"
                        aria-label="Tutup sidebar"
                        aria-controls="sidebar"
                        aria-expanded="true"
                        title="Buka atau tutup menu">
                        ☰
                    </button>

                    <div class="topbar-title">
                        TEAMTASK — Ruang Tugas Mahasiswa
                    </div>
                </div>

                <div class="nama-pengguna">
                    Halo, <strong><?= e($nama) ?></strong>
                </div>
            </header>

            <div class="page-content">

                <section class="page-heading">
                    <div>
                        <h1>Manajemen Proyek</h1>
                        <p class="sapaan">
                            Kelola proyek dan pantau progres kelompokmu.
                        </p>
                    </div>

                    <a href="#formProyek" class="btn btn-primary">
                        + Buat Proyek
                    </a>
                </section>

                <?php if ($pesan !== ''): ?>
                    <div class="proyek-notifikasi <?= e($jenis_pesan) ?>">
                        <?= e($pesan) ?>
                    </div>
                <?php endif; ?>

                <section class="proyek-statistik">
                    <article class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Total Proyek</span>
                            <span class="stat-icon">▤</span>
                        </div>
                        <div class="stat-value"><?= $total_proyek ?></div>
                        <div class="stat-label">Dari kelompok yang kamu ikuti</div>
                    </article>

                    <article class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Sedang Dikerjakan</span>
                            <span class="stat-icon">◷</span>
                        </div>
                        <div class="stat-value"><?= $total_proses ?></div>
                        <div class="stat-label">Proyek dalam proses</div>
                    </article>

                    <article class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Proyek Selesai</span>
                            <span class="stat-icon">✓</span>
                        </div>
                        <div class="stat-value"><?= $total_selesai ?></div>
                        <div class="stat-label">Proyek yang sudah selesai</div>
                    </article>
                </section>

                <section class="card proyek-form-card" id="formProyek">
                    <div class="proyek-form-heading">
                        <h2><?= $mode_edit ? 'Edit Proyek' : 'Buat Proyek Baru' ?></h2>
                        <p>
                            <?= $mode_edit
                                ? 'Ubah informasi proyek sesuai kebutuhan.'
                                : 'Isi informasi di bawah untuk memulai proyek kelompok.' ?>
                        </p>
                    </div>

                    <?php if (count($daftar_kelompok) === 0): ?>
                        <div class="proyek-kosong">
                            <div class="kosong-ikon">♧</div>
                            <strong>Kamu belum punya kelompok</strong>
                            <p>Buat kelompok atau gabung ke kelompok terlebih dahulu.</p>
                            <a href="kelompok.php" class="btn btn-primary">
                                Buka Kelompok
                            </a>
                        </div>
                    <?php else: ?>

                        <form action="proyek.php" method="POST" class="proyek-form">
                            <input type="hidden" name="aksi" value="simpan">
                            <input
                                type="hidden"
                                name="project_id"
                                value="<?= (int) ($data_edit['id'] ?? 0) ?>">

                            <div class="proyek-field">
                                <label for="group_id">Kelompok</label>
                                <select name="group_id" id="group_id" required>
                                    <option value="">Pilih kelompok</option>
                                    <?php foreach ($daftar_kelompok as $kelompok): ?>
                                        <option
                                            value="<?= (int) $kelompok['id'] ?>"
                                            <?= (string) ($data_edit['group_id'] ?? '') === (string) $kelompok['id'] ? 'selected' : '' ?>>
                                            <?= e($kelompok['nama_kelompok']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="proyek-field">
                                <label for="nama_proyek">Nama Proyek</label>
                                <input
                                    type="text"
                                    id="nama_proyek"
                                    name="nama_proyek"
                                    maxlength="255"
                                    required
                                    placeholder="Contoh: Website Manajemen Tugas"
                                    value="<?= e($data_edit['nama_proyek'] ?? '') ?>">
                            </div>

                            <div class="proyek-field full">
                                <label for="deskripsi">Deskripsi Proyek</label>
                                <textarea
                                    id="deskripsi"
                                    name="deskripsi"
                                    placeholder="Jelaskan tujuan dan gambaran proyek..."><?= e($data_edit['deskripsi'] ?? '') ?></textarea>
                            </div>

                            <div class="proyek-field">
                                <label for="tanggal_mulai">Tanggal Mulai</label>
                                <input
                                    type="date"
                                    id="tanggal_mulai"
                                    name="tanggal_mulai"
                                    value="<?= e($data_edit['tanggal_mulai'] ?? '') ?>">
                            </div>

                            <div class="proyek-field">
                                <label for="tenggat_waktu">Tenggat Waktu</label>
                                <input
                                    type="date"
                                    id="tenggat_waktu"
                                    name="tenggat_waktu"
                                    value="<?= e($data_edit['tenggat_waktu'] ?? '') ?>">
                            </div>

                            <div class="proyek-field">
                                <label for="status">Status Proyek</label>
                                <select name="status" id="status" required>
                                    <?php
                                    $status_sekarang = $data_edit['status'] ?? 'perencanaan';

                                    $pilihan_status = [
                                        'perencanaan' => 'Belum Dikerjakan',
                                        'berjalan' => 'Sedang Dikerjakan',
                                        'selesai' => 'Selesai'
                                    ];

                                    foreach ($pilihan_status as $nilai => $label):
                                    ?>
                                        <option
                                            value="<?= e($nilai) ?>"
                                            <?= $status_sekarang === $nilai ? 'selected' : '' ?>>
                                            <?= e($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="proyek-form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <?= $mode_edit ? 'Simpan Perubahan' : 'Buat Proyek' ?>
                                </button>

                                <?php if ($mode_edit): ?>
                                    <a href="proyek.php" class="btn">
                                        Batal
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php endif; ?>
                </section>

                <section class="card proyek-tabel-card">
                    <div class="proyek-tabel-heading">
                        <div>
                            <h2>Daftar Proyek</h2>
                            <p>Semua proyek dari kelompok yang kamu ikuti.</p>
                        </div>
                    </div>

                    <?php if (count($daftar_proyek) > 0): ?>
                        <div class="proyek-pencarian">
                            <input
                                type="search"
                                id="cariProyek"
                                placeholder="Cari nama proyek, kelompok, status, atau pembuat..."
                                autocomplete="off"
                                aria-label="Cari proyek">
                        </div>

                        <div class="proyek-table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nama Proyek</th>
                                        <th>Kelompok</th>
                                        <th>Tenggat</th>
                                        <th>Status</th>
                                        <th>Pembuat</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($daftar_proyek as $proyek): ?>
                                        <?php
                                        $teks_pencarian = implode(' ', [
                                            $proyek['nama_proyek'] ?? '',
                                            $proyek['deskripsi'] ?? '',
                                            $proyek['nama_kelompok'] ?? '',
                                            labelStatusProyek($proyek['status'] ?? ''),
                                            $proyek['nama_pembuat'] ?? '-',
                                            !empty($proyek['tenggat_waktu'])
                                                ? date('d/m/Y', strtotime($proyek['tenggat_waktu']))
                                                : 'Belum ditentukan'
                                        ]);
                                        ?>
                                        <tr data-search="<?= e($teks_pencarian) ?>">
                                            <td>
                                                <div class="proyek-nama">
                                                    <strong><?= e($proyek['nama_proyek']) ?></strong>

                                                    <?php if (!empty($proyek['deskripsi'])): ?>
                                                        <span class="proyek-deskripsi">
                                                            <?= e($proyek['deskripsi']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>

                                            <td><?= e($proyek['nama_kelompok']) ?></td>

                                            <td>
                                                <?= !empty($proyek['tenggat_waktu'])
                                                    ? e(date('d/m/Y', strtotime($proyek['tenggat_waktu'])))
                                                    : 'Belum ditentukan' ?>
                                            </td>

                                            <td>
                                                <span class="status <?= e(kelasStatusProyek($proyek['status'])) ?>">
                                                    <?= e(labelStatusProyek($proyek['status'])) ?>
                                                </span>
                                            </td>

                                            <td><?= e($proyek['nama_pembuat'] ?? '-') ?></td>

                                            <td>
                                                <div class="proyek-aksi">
                                                    <a href="proyek.php?edit=<?= (int) $proyek['id'] ?>#formProyek">
                                                        Edit
                                                    </a>

                                                    <form
                                                        action="proyek.php"
                                                        method="POST"
                                                        class="form-hapus-proyek">
                                                        <input type="hidden" name="aksi" value="hapus">
                                                        <input
                                                            type="hidden"
                                                            name="project_id"
                                                            value="<?= (int) $proyek['id'] ?>">
                                                        <button type="submit">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                            <div class="proyek-hasil-pencarian" id="proyekTidakDitemukan">
                                Proyek yang kamu cari tidak ditemukan.
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="proyek-kosong">
                            <div class="kosong-ikon">▤</div>
                            <strong>Belum ada proyek</strong>
                            <p>Buat proyek pertamamu untuk mulai mengelola pekerjaan kelompok.</p>
                        </div>
                    <?php endif; ?>
                </section>

            </div>
        </main>
    </div>

    <div class="modal-hapus-proyek" id="modalHapusProyek" aria-hidden="true">
        <div
            class="modal-hapus-proyek-konten"
            role="dialog"
            aria-modal="true"
            aria-labelledby="judulModalHapusProyek">

            <div class="modal-hapus-proyek-ikon" aria-hidden="true">⌫</div>

            <h3 id="judulModalHapusProyek">Hapus Proyek?</h3>

            <p>
                Yakin ingin menghapus proyek ini?
                Tindakan ini tidak dapat dibatalkan.
            </p>

            <div class="modal-hapus-proyek-aksi">
                <button
                    type="button"
                    class="modal-proyek-batal"
                    id="batalHapusProyek">
                    Batal
                </button>

                <button
                    type="button"
                    class="modal-proyek-konfirmasi"
                    id="konfirmasiHapusProyek">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <script>
        (() => {
            // Pencarian proyek secara langsung tanpa memuat ulang halaman.
            const inputCari = document.getElementById('cariProyek');
            const barisProyek = document.querySelectorAll('.proyek-table-wrap tbody tr[data-search]');
            const pesanKosong = document.getElementById('proyekTidakDitemukan');

            inputCari?.addEventListener('input', () => {
                const kataKunci = inputCari.value.trim().toLocaleLowerCase('id-ID');
                let jumlahTampil = 0;

                barisProyek.forEach(baris => {
                    const teks = (baris.dataset.search || '').toLocaleLowerCase('id-ID');
                    const cocok = teks.includes(kataKunci);

                    baris.style.display = cocok ? '' : 'none';

                    if (cocok) {
                        jumlahTampil++;
                    }
                });

                if (pesanKosong) {
                    pesanKosong.style.display = jumlahTampil === 0 ? 'block' : 'none';
                }
            });
        })();

        (() => {
            // Konfirmasi hapus proyek menggunakan popup custom.
            const modalHapus = document.getElementById('modalHapusProyek');
            const tombolBatalHapus = document.getElementById('batalHapusProyek');
            const tombolKonfirmasiHapus = document.getElementById('konfirmasiHapusProyek');

            let formYangAkanDihapus = null;

            function tutupModalHapus() {
                if (!modalHapus) return;

                modalHapus.classList.remove('aktif');
                modalHapus.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
                formYangAkanDihapus = null;
            }

            document.querySelectorAll('.form-hapus-proyek').forEach(form => {
                form.addEventListener('submit', event => {
                    event.preventDefault();

                    formYangAkanDihapus = form;

                    modalHapus.classList.add('aktif');
                    modalHapus.setAttribute('aria-hidden', 'false');

                    document.body.style.overflow = 'hidden';
                    tombolBatalHapus.focus();
                });
            });

            tombolBatalHapus?.addEventListener('click', tutupModalHapus);

            tombolKonfirmasiHapus?.addEventListener('click', () => {
                if (formYangAkanDihapus) {
                    formYangAkanDihapus.submit();
                }
            });

            modalHapus?.addEventListener('click', event => {
                if (event.target === modalHapus) {
                    tutupModalHapus();
                }
            });

            document.addEventListener('keydown', event => {
                if (
                    event.key === 'Escape' &&
                    modalHapus?.classList.contains('aktif')
                ) {
                    tutupModalHapus();
                }
            });
        })();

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

                const overlayAktif = tampilanPonsel() && buka;

                overlay.classList.toggle('active', overlayAktif);
                document.body.classList.toggle('sidebar-open', overlayAktif);

                tombol.setAttribute('aria-expanded', String(buka));

                tombol.setAttribute(
                    'aria-label',
                    buka ? 'Tutup sidebar' : 'Buka sidebar'
                );

                tombol.innerHTML = buka ? '&#10005;' : '&#9776;';
            }

            tombol.addEventListener('click', () => {
                const sedangTerbuka = !sidebar.classList.contains('closed');
                aturSidebar(!sedangTerbuka);
            });

            overlay.addEventListener('click', () => {
                aturSidebar(false);
            });

            sidebar.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    if (tampilanPonsel()) {
                        aturSidebar(false);
                    }
                });
            });

            let sebelumnyaPonsel = tampilanPonsel();

            window.addEventListener('resize', () => {
                const sekarangPonsel = tampilanPonsel();

                if (sekarangPonsel !== sebelumnyaPonsel) {
                    aturSidebar(!sekarangPonsel);
                    sebelumnyaPonsel = sekarangPonsel;
                }
            });

            aturSidebar(!tampilanPonsel());
        })();
    </script>

</body>

</html>
