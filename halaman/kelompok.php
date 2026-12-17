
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

function h($nilai): string {
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

function buatKodeUndangan(PDO $koneksi): string {
    do {
        $kode = strtoupper(bin2hex(random_bytes(4)));

        $stmt = $koneksi->prepare(
            'SELECT COUNT(*) FROM student_groups WHERE kode_undangan = ?'
        );
        $stmt->execute([$kode]);
    } while ((int) $stmt->fetchColumn() > 0);

    return $kode;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'buat_kelompok') {
            $nama_kelompok = trim($_POST['nama_kelompok'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');

            if ($nama_kelompok === '') {
                throw new RuntimeException('Nama kelompok wajib diisi.');
            }

            if (mb_strlen($nama_kelompok) > 100) {
                throw new RuntimeException(
                    'Nama kelompok maksimal 100 karakter.'
                );
            }

            $kode = buatKodeUndangan($koneksi);

            $koneksi->beginTransaction();

            $stmt = $koneksi->prepare(
                'INSERT INTO student_groups
                    (nama_kelompok, kode_undangan, deskripsi, dibuat_oleh)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $nama_kelompok,
                $kode,
                $deskripsi !== '' ? $deskripsi : null,
                $user_id
            ]);

            $group_id = (int) $koneksi->lastInsertId();

            $stmt = $koneksi->prepare(
                'INSERT INTO group_members
                    (group_id, user_id, peran)
                 VALUES (?, ?, ?)'
            );

            $stmt->execute([$group_id, $user_id, 'ketua']);

            $koneksi->commit();

            $_SESSION['flash_kelompok'] = [
                'jenis' => 'success',
                'pesan' => 'Kelompok berhasil dibuat. Kode undangan: ' . $kode
            ];

            header('Location: kelompok.php');
            exit;
        }

        if ($aksi === 'gabung_kelompok') {
            $kode = strtoupper(trim($_POST['kode_undangan'] ?? ''));

            if ($kode === '') {
                throw new RuntimeException(
                    'Masukkan kode undangan kelompok.'
                );
            }

            $stmt = $koneksi->prepare(
                'SELECT id, nama_kelompok
                 FROM student_groups
                 WHERE UPPER(kode_undangan) = ?
                 LIMIT 1'
            );
            $stmt->execute([$kode]);
            $kelompok = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$kelompok) {
                throw new RuntimeException(
                    'Kode undangan tidak ditemukan. Periksa kembali kodenya.'
                );
            }

            $group_id = (int) $kelompok['id'];

            $stmt = $koneksi->prepare(
                'SELECT id FROM group_members
                 WHERE group_id = ? AND user_id = ?
                 LIMIT 1'
            );
            $stmt->execute([$group_id, $user_id]);

            if ($stmt->fetch()) {
                throw new RuntimeException(
                    'Kamu sudah menjadi anggota kelompok tersebut.'
                );
            }

            $stmt = $koneksi->prepare(
                'INSERT INTO group_members (group_id, user_id, peran)
                 VALUES (?, ?, ?)'
            );
            $stmt->execute([$group_id, $user_id, 'anggota']);

            $_SESSION['flash_kelompok'] = [
                'jenis' => 'success',
                'pesan' => 'Berhasil bergabung ke kelompok ' .
                    $kelompok['nama_kelompok'] . '.'
            ];

            header('Location: kelompok.php');
            exit;
        }

        if ($aksi === 'keluar_kelompok') {
            $group_id = (int) ($_POST['group_id'] ?? 0);

            if ($group_id <= 0) {
                throw new RuntimeException('Kelompok tidak valid.');
            }

            $koneksi->beginTransaction();

            $stmt = $koneksi->prepare(
                'SELECT sg.id, sg.nama_kelompok, gm.peran
                 FROM student_groups sg
                 INNER JOIN group_members gm
                    ON gm.group_id = sg.id
                 WHERE sg.id = ?
                   AND gm.user_id = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute([$group_id, $user_id]);
            $kelompokKeluar = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$kelompokKeluar) {
                throw new RuntimeException(
                    'Kamu bukan anggota kelompok tersebut.'
                );
            }

            $nama_kelompok_keluar = $kelompokKeluar['nama_kelompok'];

            if ($kelompokKeluar['peran'] === 'ketua') {
                $stmt = $koneksi->prepare(
                    'DELETE FROM student_groups WHERE id = ?'
                );
                $stmt->execute([$group_id]);

                $_SESSION['flash_kelompok'] = [
                    'jenis' => 'success',
                    'pesan' => 'Kelompok "' . $nama_kelompok_keluar .
                        '" berhasil dibubarkan karena ketuanya keluar. ' .
                        'Seluruh anggota telah dikeluarkan dari kelompok.'
                ];
            } else {
                $stmt = $koneksi->prepare(
                    'DELETE FROM group_members
                     WHERE group_id = ?
                       AND user_id = ?'
                );
                $stmt->execute([$group_id, $user_id]);

                $_SESSION['flash_kelompok'] = [
                    'jenis' => 'success',
                    'pesan' => 'Kamu berhasil keluar dari kelompok "' .
                        $nama_kelompok_keluar . '".'
                ];
            }

            $koneksi->commit();

            header('Location: kelompok.php');
            exit;
        }

    } catch (Throwable $e) {
        if ($koneksi->inTransaction()) {
            $koneksi->rollBack();
        }

        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            $pesan = 'Terjadi kesalahan database. Periksa struktur tabel dan coba lagi.';
        } elseif ($e instanceof RuntimeException) {
            $pesan = $e->getMessage();
        } else {
            error_log($e->getMessage());
            $pesan = 'Terjadi kesalahan. Silakan coba kembali.';
        }
    }
}

if (isset($_SESSION['flash_kelompok'])) {
    $flash = $_SESSION['flash_kelompok'];
    $pesan = $flash['pesan'];
    $jenis_pesan = $flash['jenis'];
    unset($_SESSION['flash_kelompok']);
}

// Ambil kelompok yang diikuti pengguna beserta progres tugas.
$stmt = $koneksi->prepare(
    'SELECT
        sg.id,
        sg.nama_kelompok,
        sg.kode_undangan,
        sg.deskripsi,
        sg.dibuat_oleh,
        sg.created_at,
        gm.peran,
        (SELECT COUNT(*)
         FROM group_members anggota
         WHERE anggota.group_id = sg.id) AS jumlah_anggota,
        (SELECT COUNT(DISTINCT t.id)
         FROM projects p
         LEFT JOIN tasks t ON t.project_id = p.id
         WHERE p.group_id = sg.id) AS total_tugas,
        (SELECT COUNT(DISTINCT t.id)
         FROM projects p
         INNER JOIN tasks t ON t.project_id = p.id
         WHERE p.group_id = sg.id
           AND t.status = "selesai") AS tugas_selesai
     FROM student_groups sg
     INNER JOIN group_members gm ON gm.group_id = sg.id
     WHERE gm.user_id = ?
     ORDER BY sg.created_at DESC'
);
$stmt->execute([$user_id]);
$daftar_kelompok = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil daftar anggota untuk setiap kelompok.
$anggota_kelompok = [];

$stmtAnggota = $koneksi->prepare(
    'SELECT u.nama_lengkap, u.email, gm.peran
     FROM group_members gm
     INNER JOIN users u ON u.id = gm.user_id
     WHERE gm.group_id = ?
     ORDER BY
        CASE WHEN gm.peran = "ketua" THEN 0 ELSE 1 END,
        gm.joined_at ASC'
);

foreach ($daftar_kelompok as $kelompok) {
    $stmtAnggota->execute([(int) $kelompok['id']]);
    $anggota_kelompok[$kelompok['id']] =
        $stmtAnggota->fetchAll(PDO::FETCH_ASSOC);
}

$nama = $_SESSION['nama_lengkap'] ?? 'Mahasiswa';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelompok | TEAMTASK</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        /* SEARCH BAR */
        .search-group {
            position: relative;
            margin: 18px 0 20px;
        }

        .search-group input {
            width: 100%;
            padding: 14px 16px 14px 45px;
            border: 1px solid #29374d;
            border-radius: 10px;
            background: #111c2e;
            color: #f1f5f9;
            outline: none;
            box-sizing: border-box;
        }

        .search-group input:focus {
            border-color: #3b82f6;
        }

        .search-group input::placeholder {
            color: #94a3b8;
        }

        .search-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
            font-size: 20px;
        }

        .group-card.hidden {
            display: none;
        }

        .empty-search {
            display: none;
            padding: 25px;
            text-align: center;
            color: #94a3b8;
        }

        /* POPUP KONFIRMASI */
        .popup-overlay-kelompok {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(0, 0, 0, .7);
            backdrop-filter: blur(5px);
            opacity: 0;
            visibility: hidden;
            transition: .25s ease;
        }

        .popup-overlay-kelompok.active {
            opacity: 1;
            visibility: visible;
        }

        .popup-box-kelompok {
            width: 100%;
            max-width: 420px;
            padding: 30px;
            border: 1px solid #29374d;
            border-radius: 16px;
            background: #111c2e;
            text-align: center;
            transform: translateY(15px) scale(.97);
            transition: .25s ease;
        }

        .popup-overlay-kelompok.active .popup-box-kelompok {
            transform: translateY(0) scale(1);
        }

        .popup-icon-kelompok {
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: rgba(255, 193, 7, .12);
            border: 1px solid rgba(255, 193, 7, .3);
            color: #ffc107;
            font-size: 30px;
            font-weight: bold;
        }

        .popup-box-kelompok h3 {
            color: #f1f5f9;
            font-size: 20px;
            margin: 0 0 10px;
        }

        .popup-box-kelompok p {
            color: #94a3b8;
            font-size: 14px;
            line-height: 1.7;
            margin: 0 0 25px;
        }

        .popup-actions-kelompok {
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        .popup-actions-kelompok button {
            padding: 11px 20px;
            border-radius: 9px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s ease;
        }

        .popup-btn-batal {
            background: #263449;
            color: #e2e8f0;
            border: 1px solid #3b4b63;
        }

        .popup-btn-batal:hover {
            background: #34445b;
        }

        .popup-btn-konfirmasi {
            background: #2563eb;
            color: white;
            border: 1px solid #2563eb;
        }

        .popup-btn-konfirmasi:hover {
            background: #1d4ed8;
        }

        .popup-btn-konfirmasi.danger {
            background: #dc2626;
            border-color: #dc2626;
        }

        .popup-btn-konfirmasi.danger:hover {
            background: #b91c1c;
        }

        @media (max-width: 480px) {
            .popup-box-kelompok {
                padding: 24px 18px;
            }

            .popup-actions-kelompok {
                flex-direction: column-reverse;
            }

            .popup-actions-kelompok button {
                width: 100%;
            }
        }
    </style>
</head>

<body>
<div class="app-layout" id="appLayout">

    <div
        class="sidebar-overlay"
        id="sidebarOverlay"
        aria-hidden="true"
    ></div>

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

            <a href="kelompok.php" class="nav-link active">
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
                    aria-label="Buka atau tutup sidebar"
                    aria-controls="sidebar"
                    aria-expanded="true"
                >☰</button>

                <div class="topbar-title">
                    TEAMTASK — Manajemen Kelompok
                </div>
            </div>

            <div class="nama-pengguna">
                Halo, <strong><?= h($nama) ?></strong>
            </div>
        </header>

        <div class="page-content">
            <section class="page-heading">
                <div>
                    <h1>Kelompok Saya</h1>
                    <p class="text-muted">
                        Buat kelompok baru atau bergabung dengan kelompok temanmu.
                    </p>
                </div>
            </section>

            <?php if ($pesan !== ''): ?>
                <div class="form-message <?= h($jenis_pesan) ?>">
                    <?= h($pesan) ?>
                </div>
            <?php endif; ?>

            <section class="stats-grid">
                <article class="stat-card">
                    <div class="stat-label">Kelompok yang Diikuti</div>
                    <div class="stat-value"><?= count($daftar_kelompok) ?></div>
                </article>
            </section>

            <section
                class="stats-grid"
                style="grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));"
            >
                <article class="card">
                    <h2 class="card-title">Buat Kelompok Baru</h2>
                    <p class="text-muted">
                        Kamu otomatis menjadi ketua kelompok.
                    </p>

                    <form method="POST">
                        <input type="hidden" name="aksi" value="buat_kelompok">

                        <div class="form-group">
                            <label for="nama_kelompok">Nama kelompok</label>
                            <input
                                type="text"
                                id="nama_kelompok"
                                name="nama_kelompok"
                                maxlength="100"
                                required
                                placeholder="Contoh: Kelompok Pemrograman Web"
                            >
                        </div>

                        <div class="form-group">
                            <label for="deskripsi">Deskripsi (opsional)</label>
                            <textarea
                                id="deskripsi"
                                name="deskripsi"
                                rows="3"
                                placeholder="Jelaskan tujuan kelompok"
                            ></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            Buat Kelompok
                        </button>
                    </form>
                </article>

                <article class="card">
                    <h2 class="card-title">Gabung Kelompok</h2>
                    <p class="text-muted">
                        Masukkan kode undangan yang diberikan ketua kelompok.
                    </p>

                    <form method="POST">
                        <input type="hidden" name="aksi" value="gabung_kelompok">

                        <div class="form-group">
                            <label for="kode_undangan">Kode undangan</label>
                            <input
                                type="text"
                                id="kode_undangan"
                                name="kode_undangan"
                                maxlength="20"
                                required
                                placeholder="Contoh: A1B2C3D4"
                                style="text-transform:uppercase"
                            >
                        </div>

                        <button type="submit" class="btn btn-primary">
                            Gabung Kelompok
                        </button>
                    </form>
                </article>
            </section>

            <section style="margin-top:30px">
                <h2>Daftar Kelompok</h2>

                <?php if (count($daftar_kelompok) === 0): ?>

                    <article class="card">
                        <p><strong>Kamu belum memiliki kelompok.</strong></p>
                        <p class="text-muted" style="margin-bottom:0">
                            Buat kelompok baru atau masukkan kode undangan
                            untuk mulai bekerja bersama temanmu.
                        </p>
                    </article>

                <?php else: ?>

                    <!-- SEARCH BAR -->
                    <div class="search-group">
                        <span class="search-icon">⌕</span>
                        <input
                            type="search"
                            id="searchKelompok"
                            placeholder="Cari nama kelompok, deskripsi, atau kode undangan..."
                            autocomplete="off"
                        >
                    </div>

                    <div id="emptySearch" class="card empty-search">
                        Kelompok yang kamu cari tidak ditemukan.
                    </div>

                    <?php foreach ($daftar_kelompok as $kelompok): ?>

                        <article
                            class="card group-card"
                            style="margin-bottom:20px"
                            data-search="<?= h(
                                $kelompok['nama_kelompok'] . ' ' .
                                ($kelompok['deskripsi'] ?? '') . ' ' .
                                $kelompok['kode_undangan']
                            ) ?>"
                        >
                            <h3>
                                <?= h($kelompok['nama_kelompok']) ?>
                            </h3>

                            <p class="text-muted">
                                <?= $kelompok['deskripsi']
                                    ? nl2br(h($kelompok['deskripsi']))
                                    : 'Belum ada deskripsi kelompok.' ?>
                            </p>

                            <p>
                                Peran kamu:
                                <strong><?= h(ucfirst($kelompok['peran'])) ?></strong>
                            </p>

                            <p>
                                Kode undangan:
                                <strong><?= h($kelompok['kode_undangan']) ?></strong>

                                <button
                                    type="button"
                                    class="btn btn-secondary"
                                    onclick="salinKode(<?= h(json_encode(
                                        $kelompok['kode_undangan'],
                                        JSON_HEX_TAG |
                                        JSON_HEX_APOS |
                                        JSON_HEX_QUOT |
                                        JSON_HEX_AMP
                                    )) ?>)"
                                >
                                    Salin Kode
                                </button>
                            </p>

                            <p>
                                Jumlah anggota:
                                <strong><?= (int) $kelompok['jumlah_anggota'] ?></strong>
                            </p>

                            <p>
                                Progres tugas:
                                <strong>
                                    <?= (int) $kelompok['tugas_selesai'] ?>
                                    / <?= (int) $kelompok['total_tugas'] ?> selesai
                                </strong>
                            </p>

                            <h4>Daftar Anggota</h4>

                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Nama</th>
                                            <th>Email</th>
                                            <th>Peran</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach (
                                            $anggota_kelompok[$kelompok['id']] ?? []
                                            as $anggota
                                        ): ?>
                                            <tr>
                                                <td><?= h($anggota['nama_lengkap']) ?></td>
                                                <td><?= h($anggota['email']) ?></td>
                                                <td><?= h(ucfirst($anggota['peran'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- FORM KELUAR / BUBARKAN -->
                            <form
                                method="POST"
                                class="form-aksi-kelompok"
                                style="margin-top:20px"
                                data-peran="<?= h($kelompok['peran']) ?>"
                                data-nama="<?= h($kelompok['nama_kelompok']) ?>"
                            >
                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="keluar_kelompok"
                                >

                                <input
                                    type="hidden"
                                    name="group_id"
                                    value="<?= (int) $kelompok['id'] ?>"
                                >

                                <button
                                    type="button"
                                    class="btn btn-secondary tombol-keluar"
                                >
                                    <?= $kelompok['peran'] === 'ketua'
                                        ? 'Bubarkan Kelompok'
                                        : 'Keluar dari Kelompok' ?>
                                </button>
                            </form>
                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<!-- POPUP KONFIRMASI -->
<div
    id="popupKelompok"
    class="popup-overlay-kelompok"
    aria-hidden="true"
>
    <div
        class="popup-box-kelompok"
        role="dialog"
        aria-modal="true"
        aria-labelledby="popupJudulKelompok"
    >
        <div class="popup-icon-kelompok" id="popupIconKelompok">
            !
        </div>

        <h3 id="popupJudulKelompok">Konfirmasi Tindakan</h3>

        <p id="popupPesanKelompok">
            Apakah kamu yakin ingin melanjutkan?
        </p>

        <div class="popup-actions-kelompok">
            <button
                type="button"
                class="popup-btn-batal"
                id="popupBatal"
            >
                Batal
            </button>

            <button
                type="button"
                class="popup-btn-konfirmasi"
                id="popupTombolKonfirmasi"
            >
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>

<script>
/* SALIN KODE UNDANGAN */
function salinKode(kode) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(kode)
            .then(() => {
                const tombol = document.activeElement;

                if (tombol && tombol.tagName === 'BUTTON') {
                    const teksAwal = tombol.textContent;
                    tombol.textContent = 'Tersalin!';

                    setTimeout(() => {
                        tombol.textContent = teksAwal;
                    }, 1500);
                }
            })
            .catch(() => {
                prompt('Salin kode undangan ini:', kode);
            });
    } else {
        prompt('Salin kode undangan ini:', kode);
    }
}

/* PENCARIAN KELOMPOK */
const searchKelompok = document.getElementById('searchKelompok');

if (searchKelompok) {
    searchKelompok.addEventListener('input', function () {
        const keyword = this.value.toLowerCase().trim();
        const cards = document.querySelectorAll('.group-card');
        const emptySearch = document.getElementById('emptySearch');

        let jumlahTampil = 0;

        cards.forEach(card => {
            const data = (card.dataset.search || '').toLowerCase();
            const cocok = data.includes(keyword);

            card.classList.toggle('hidden', !cocok);

            if (cocok) {
                jumlahTampil++;
            }
        });

        if (emptySearch) {
            emptySearch.style.display =
                jumlahTampil === 0 ? 'block' : 'none';
        }
    });
}

/* POPUP KONFIRMASI KELOMPOK */
const popupKelompok = document.getElementById('popupKelompok');
const popupJudul = document.getElementById('popupJudulKelompok');
const popupPesan = document.getElementById('popupPesanKelompok');
const popupIcon = document.getElementById('popupIconKelompok');
const popupBatal = document.getElementById('popupBatal');
const popupTombolKonfirmasi = document.getElementById('popupTombolKonfirmasi');

let formKelompokAktif = null;

document.querySelectorAll('.tombol-keluar').forEach(button => {
    button.addEventListener('click', function () {
        formKelompokAktif = this.closest('form');

        if (!formKelompokAktif) return;

        const peran = formKelompokAktif.dataset.peran;
        const nama = formKelompokAktif.dataset.nama;
        const isKetua = peran === 'ketua';

        popupJudul.textContent = isKetua
            ? 'Bubarkan Kelompok?'
            : 'Keluar dari Kelompok?';

        popupIcon.textContent = isKetua ? '!' : '?';

        popupPesan.textContent = isKetua
            ? `Kamu adalah ketua kelompok "${nama}". Jika kelompok dibubarkan, seluruh anggota akan dikeluarkan dan data proyek serta tugas terkait akan dihapus dari database. Tindakan ini tidak dapat dibatalkan.`
            : `Yakin ingin keluar dari kelompok "${nama}"? Keanggotaanmu akan dihapus, tetapi kelompok dan data anggota lainnya tetap ada.`;

        popupTombolKonfirmasi.textContent = isKetua
            ? 'Ya, Bubarkan'
            : 'Ya, Keluar';

        popupTombolKonfirmasi.classList.toggle('danger', isKetua);

        popupKelompok.classList.add('active');
        popupKelompok.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    });
});

function tutupPopupKelompok() {
    popupKelompok.classList.remove('active');
    popupKelompok.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    formKelompokAktif = null;
}

popupBatal.addEventListener('click', tutupPopupKelompok);

popupTombolKonfirmasi.addEventListener('click', function () {
    if (formKelompokAktif) {
        formKelompokAktif.submit();
    }
});

popupKelompok.addEventListener('click', function (event) {
    if (event.target === popupKelompok) {
        tutupPopupKelompok();
    }
});

document.addEventListener('keydown', function (event) {
    if (
        event.key === 'Escape' &&
        popupKelompok.classList.contains('active')
    ) {
        tutupPopupKelompok();
    }
});

/* SIDEBAR */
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
        tombol.innerHTML = buka ? '&#10005;' : '&#9776;';
    }

    tombol.addEventListener('click', () => {
        aturSidebar(sidebar.classList.contains('closed'));
    });

    overlay.addEventListener('click', () => aturSidebar(false));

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
