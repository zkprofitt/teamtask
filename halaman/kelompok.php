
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

            // Pembuat kelompok otomatis menjadi ketua.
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

        /*
        |--------------------------------------------------------------------------
        | KELUAR DARI KELOMPOK
        |--------------------------------------------------------------------------
        | Anggota biasa: hanya keanggotaannya yang dihapus.
        | Ketua: kelompok langsung dibubarkan saat ketua keluar.
        */

        if ($aksi === 'keluar_kelompok') {
            $group_id = (int) ($_POST['group_id'] ?? 0);

            if ($group_id <= 0) {
                throw new RuntimeException('Kelompok tidak valid.');
            }

            $koneksi->beginTransaction();

            // Pastikan pengguna benar-benar anggota kelompok.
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
                /*
                 * Hapus kelompok.
                 * ON DELETE CASCADE akan menghapus keanggotaan,
                 * proyek, tugas, komentar, berkas, dan pengumpulan
                 * tugas yang terkait di database.
                 */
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
                // Anggota biasa hanya keluar dari kelompok tersebut.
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

// Tampilkan pesan setelah pengalihan halaman.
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

            <section class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));">
                <article class="card">
                    <h2 class="card-title">Buat Kelompok Baru</h2>
                    <p class="text-muted">
                        Kamu otomatis menjadi ketua kelompok.
                    </p>

                    <form method="POST">
                        <input
                            type="hidden"
                            name="aksi"
                            value="buat_kelompok"
                        >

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

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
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
                        <input
                            type="hidden"
                            name="aksi"
                            value="gabung_kelompok"
                        >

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

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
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

                    <?php foreach ($daftar_kelompok as $kelompok): ?>
                        <article class="card" style="margin-bottom:20px">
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
                                    onclick="salinKode('<?= h($kelompok['kode_undangan']) ?>')"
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

                            <form
                                    method="POST"
                                    style="margin-top:20px"
                                    onsubmit="return confirm(
                                        <?= json_encode(
                                            $kelompok['peran'] === 'ketua'
                                                ? 'Kamu adalah ketua kelompok. Jika keluar, kelompok "' .
                                                    $kelompok['nama_kelompok'] .
                                                    '" akan dibubarkan dan seluruh data proyek serta tugas terkait di database akan dihapus. Anggota lain juga akan dikeluarkan. Lanjutkan?'
                                                : 'Yakin ingin keluar dari kelompok "' .
                                                    $kelompok['nama_kelompok'] .
                                                    '"? Kelompok dan data tugas anggota lain akan tetap ada.',
                                            JSON_HEX_TAG |
                                            JSON_HEX_APOS |
                                            JSON_HEX_QUOT |
                                            JSON_HEX_AMP
                                        ) ?>
                                    );"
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
                                        type="submit"
                                        class="btn btn-secondary"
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

<script>
function salinKode(kode) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(kode)
            .then(() => alert('Kode undangan berhasil disalin: ' + kode))
            .catch(() => prompt('Salin kode undangan ini:', kode));
    } else {
        prompt('Salin kode undangan ini:', kode);
    }
}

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
            if (tampilanPonsel()) aturSidebar(false);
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
