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
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

function labelStatus(string $status): string
{
    return match ($status) {
        'selesai' => 'Selesai',
        'dikerjakan' => 'Sedang Dikerjakan',
        default => 'Belum Dikerjakan'
    };
}

function kelasStatus(string $status): string
{
    return match ($status) {
        'selesai' => 'status-selesai',
        'dikerjakan' => 'status-proses',
        default => 'status-belum'
    };
}

// Total tugas yang secara khusus ditugaskan kepada pengguna.
$stmt = $koneksi->prepare(
    'SELECT COUNT(DISTINCT t.id)
     FROM tasks t
     WHERE t.penanggung_jawab = ?'
);
$stmt->execute([$user_id]);
$total_tugas = (int) $stmt->fetchColumn();

$stmt = $koneksi->prepare(
    "SELECT COUNT(DISTINCT t.id)
     FROM tasks t
     WHERE t.penanggung_jawab = ? AND t.status = 'selesai'"
);
$stmt->execute([$user_id]);
$tugas_selesai = (int) $stmt->fetchColumn();

$stmt = $koneksi->prepare(
    "SELECT COUNT(DISTINCT t.id)
     FROM tasks t
     WHERE t.penanggung_jawab = ? AND t.status = 'dikerjakan'"
);
$stmt->execute([$user_id]);
$tugas_berjalan = (int) $stmt->fetchColumn();

$stmt = $koneksi->prepare(
    "SELECT COUNT(DISTINCT t.id)
     FROM tasks t
     WHERE t.penanggung_jawab = ? AND t.status = 'belum_dikerjakan'"
);
$stmt->execute([$user_id]);
$tugas_belum = (int) $stmt->fetchColumn();

// Daftar kelompok yang diikuti pengguna, beserta progres seluruh tugas di setiap kelompok.
$stmt = $koneksi->prepare(
    "SELECT
        sg.id AS group_id,
        sg.nama_kelompok,
        COUNT(DISTINCT t.id) AS total_tugas_kelompok,
        COUNT(DISTINCT CASE WHEN t.status = 'selesai' THEN t.id END) AS tugas_selesai_kelompok
     FROM student_groups sg
     INNER JOIN group_members gm ON gm.group_id = sg.id
     LEFT JOIN projects p ON p.group_id = sg.id
     LEFT JOIN tasks t ON t.project_id = p.id
     WHERE gm.user_id = ?
     GROUP BY sg.id, sg.nama_kelompok
     ORDER BY sg.nama_kelompok ASC"
);
$stmt->execute([$user_id]);
$daftar_kelompok = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($daftar_kelompok as &$kelompok) {
    $totalKelompok = (int) $kelompok['total_tugas_kelompok'];
    $selesaiKelompok = (int) $kelompok['tugas_selesai_kelompok'];
    $kelompok['persentase'] = $totalKelompok > 0
        ? (int) round(($selesaiKelompok / $totalKelompok) * 100)
        : 0;
}
unset($kelompok);

// Tugas terbaru yang ditugaskan kepada pengguna.
$stmt = $koneksi->prepare(
    'SELECT t.id, t.judul_tugas, t.status, t.prioritas,
            t.tenggat_waktu, p.nama_proyek
     FROM tasks t
     INNER JOIN projects p ON p.id = t.project_id
     WHERE t.penanggung_jawab = ?
     ORDER BY
        CASE WHEN t.tenggat_waktu IS NULL THEN 1 ELSE 0 END,
        t.tenggat_waktu ASC,
        t.created_at DESC
     LIMIT 8'
);
$stmt->execute([$user_id]);
$daftar_tugas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$persentase_pribadi = $total_tugas > 0
    ? (int) round(($tugas_selesai / $total_tugas) * 100)
    : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | TEAMTASK</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .ikon-menu{width:22px;text-align:center;flex-shrink:0}
        .sapaan{color:var(--teks-redup);margin-bottom:0}
        .nama-pengguna{font-size:13px;color:var(--teks-redup)}
        .stat-top{display:flex;justify-content:space-between;align-items:center;gap:8px}
        .stat-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:11px;background:#2563eb25;color:#93c5fd;font-size:20px;flex-shrink:0}
        .group-progress-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-bottom:24px}
        .group-progress-card{padding:22px;text-align:center;min-width:0}
        .group-progress-card h3{font-size:16px;margin:0 0 18px;overflow-wrap:anywhere}
        .progress-circle{--progress:0;--circle-color:#60a5fa;width:132px;height:132px;margin:0 auto 16px;border-radius:50%;display:grid;place-items:center;background:conic-gradient(var(--circle-color) calc(var(--progress)*1%),#263247 0);position:relative}
        .progress-circle::before{content:"";position:absolute;inset:10px;background:var(--kartu, #141f31);border-radius:50%}
        .progress-circle span{position:relative;z-index:1;font-size:25px;font-weight:800;color:var(--teks, #fff)}
        .group-progress-detail{font-size:13px;color:var(--teks-redup);line-height:1.7}
        .group-progress-detail strong{color:var(--teks, #fff)}
        .section-title{font-size:19px;margin:0}
        .section-subtitle{font-size:13px;color:var(--teks-redup);margin:6px 0 0}
        .section-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;margin-bottom:16px}
        .personal-progress{margin-bottom:24px}
        .progress-track{height:8px;margin-top:12px;overflow:hidden;background:#263247;border-radius:20px}
        .progress-fill{height:100%;background:#60a5fa;border-radius:20px;transition:width .3s ease}
        .tabel-card{padding:0;overflow:hidden}
        .tabel-heading{padding:22px 24px;border-bottom:1px solid var(--garis)}
        .tabel-heading h2{margin:0;font-size:18px}
        .kosong{padding:36px 20px;text-align:center;color:var(--teks-redup)}
        .group-empty{grid-column:1/-1;padding:28px;text-align:center;color:var(--teks-redup)}
        @media(max-width:900px){.group-progress-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:600px){.group-progress-grid{grid-template-columns:1fr}.group-progress-card{padding:20px}.progress-circle{width:120px;height:120px}.tabel-heading{padding:18px}.topbar-title{font-size:13px}th,td{padding:12px}}
    </style>
</head>
<body>
<div class="app-layout" id="appLayout">
    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>
    <aside class="sidebar" id="sidebar">
        <a href="dashboard.php" class="brand">TEAM<span>TASK</span></a>
        <div class="sidebar-label">Menu Utama</div>
        <nav class="nav-menu">
            <a href="dashboard.php" class="nav-link active"><span class="ikon-menu">▦</span><span class="nav-text">Dashboard</span></a>
            <a href="kelompok.php" class="nav-link"><span class="ikon-menu">♧</span><span class="nav-text">Kelompok</span></a>
            <a href="proyek.php" class="nav-link"><span class="ikon-menu">▤</span><span class="nav-text">Proyek</span></a>
            <a href="tugas.php" class="nav-link"><span class="ikon-menu">☑</span><span class="nav-text">Tugas Saya</span></a>
            <div class="sidebar-label">Akun</div>
            <a href="profil.php" class="nav-link"><span class="ikon-menu">♙</span><span class="nav-text">Profil Saya</span></a>
        </nav>
        <div class="sidebar-bottom"><a href="logout.php" class="nav-link"><span class="ikon-menu">↪</span><span class="nav-text">Keluar</span></a></div>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Tutup sidebar" aria-controls="sidebar" aria-expanded="true" title="Buka atau tutup menu">☰</button>
                <div class="topbar-title">TEAMTASK — Ruang Tugas Mahasiswa</div>
            </div>
            <div class="nama-pengguna">Halo, <strong><?= e($nama) ?></strong></div>
        </header>

        <div class="page-content">
            <section class="page-heading">
                <div>
                    <h1>Dashboard</h1>
                    <p class="sapaan">Pantau progres setiap kelompok mata kuliah dan total tugas yang diberikan kepadamu.</p>
                </div>
                <a href="kelompok.php" class="btn btn-primary">+ Buat Kelompok</a>
            </section>

            <section class="stats-grid">
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label">Kelompok Saya</span><span class="stat-icon">♧</span></div>
                    <div class="stat-value"><?= count($daftar_kelompok) ?></div>
                    <div class="stat-label">Kelompok mata kuliah yang kamu ikuti</div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label">Total Tugas Saya</span><span class="stat-icon">☷</span></div>
                    <div class="stat-value"><?= $total_tugas ?></div>
                    <div class="stat-label">Tugas yang ditugaskan kepadamu</div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label">Sedang Dikerjakan</span><span class="stat-icon">◷</span></div>
                    <div class="stat-value"><?= $tugas_berjalan ?></div>
                    <div class="stat-label">Tugas dalam proses</div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label">Tugas Selesai</span><span class="stat-icon">✓</span></div>
                    <div class="stat-value"><?= $tugas_selesai ?></div>
                    <div class="stat-label">Tugas yang sudah selesai</div>
                </article>
            </section>

            <section style="margin:26px 0 16px">
                <div class="section-heading">
                    <div><h2 class="section-title">Progres Kelompok</h2><p class="section-subtitle">Pantau Progres kelompok disini.</p></div>
                </div>
                <div class="group-progress-grid">
                    <?php if (count($daftar_kelompok) > 0): ?>
                        <?php foreach ($daftar_kelompok as $kelompok): ?>
                            <article class="card group-progress-card">
                                <h3><?= e($kelompok['nama_kelompok'] ?: 'Kelompok tanpa nama') ?></h3>
                                <div class="progress-circle" style="--progress:<?= (int) $kelompok['persentase'] ?>">
                                    <span><?= (int) $kelompok['persentase'] ?>%</span>
                                </div>
                                <div class="group-progress-detail">
                                    <strong><?= (int) $kelompok['tugas_selesai_kelompok'] ?></strong> dari
                                    <strong><?= (int) $kelompok['total_tugas_kelompok'] ?></strong> tugas selesai<br>
                                    <?php if ((int) $kelompok['total_tugas_kelompok'] === 0): ?>Belum ada tugas di kelompok ini<?php else: ?>Progres tugas kelompok<?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="card group-empty">Kamu belum tergabung dalam kelompok. Buat kelompok atau bergabung dengan kelompok terlebih dahulu.</div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card personal-progress">
                <div class="stat-top">
                    <div><h2 class="card-title">Progres Tugas Saya</h2><p class="text-muted" style="margin:0">Persentase tugas pribadi yang sudah selesai</p></div>
                    <strong><?= $persentase_pribadi ?>%</strong>
                </div>
                <div class="progress-track"><div class="progress-fill" style="width:<?= $persentase_pribadi ?>%"></div></div>
                <p class="text-muted" style="margin:12px 0 0;font-size:13px"><?= $tugas_selesai ?> dari <?= $total_tugas ?> tugas selesai · <?= $tugas_berjalan ?> sedang dikerjakan · <?= $tugas_belum ?> belum dikerjakan.</p>
            </section>

            <section class="card tabel-card">
                <div class="tabel-heading"><h2>Tugas Terbaru Saya</h2><p class="text-muted" style="margin:5px 0 0;font-size:13px">Daftar tugas yang menjadi tanggung jawabmu.</p></div>
                <?php if (count($daftar_tugas) > 0): ?>
                    <div class="table-wrap"><table>
                        <thead><tr><th>Nama Tugas</th><th>Proyek</th><th>Tenggat</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($daftar_tugas as $tugas): ?>
                            <tr>
                                <td><strong><?= e($tugas['judul_tugas']) ?></strong><div class="text-muted" style="font-size:12px">Prioritas: <?= e(ucfirst($tugas['prioritas'])) ?></div></td>
                                <td><?= e($tugas['nama_proyek']) ?></td>
                                <td><?= $tugas['tenggat_waktu'] ? e(date('d/m/Y H:i', strtotime($tugas['tenggat_waktu']))) : 'Belum ditentukan' ?></td>
                                <td><span class="status <?= e(kelasStatus($tugas['status'])) ?>"><?= e(labelStatus($tugas['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php else: ?>
                    <div class="kosong"><div style="font-size:34px;margin-bottom:10px">☷</div><strong>Belum ada tugas untuk ditampilkan</strong><p style="margin:8px 0 0">Setelah tugas diberikan kepadamu, tugas akan muncul di sini.</p></div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>
<script>
(() => {
    const sidebar = document.getElementById('sidebar');
    const tombol = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');
    const layout = document.getElementById('appLayout');
    if (!sidebar || !tombol || !overlay || !layout) return;
    const tampilanPonsel = () => window.matchMedia('(max-width: 700px)').matches;
    function aturSidebar(buka) {
        sidebar.classList.toggle('closed', !buka);
        layout.classList.toggle('sidebar-collapsed', !buka);
        const overlayAktif = tampilanPonsel() && buka;
        overlay.classList.toggle('active', overlayAktif);
        document.body.classList.toggle('sidebar-open', overlayAktif);
        tombol.setAttribute('aria-expanded', String(buka));
        tombol.setAttribute('aria-label', buka ? 'Tutup sidebar' : 'Buka sidebar');
        tombol.innerHTML = buka ? '&#10005;' : '&#9776;';
    }
    tombol.addEventListener('click', () => aturSidebar(sidebar.classList.contains('closed')));
    overlay.addEventListener('click', () => aturSidebar(false));
    sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', () => { if (tampilanPonsel()) aturSidebar(false); }));
    let sebelumnyaPonsel = tampilanPonsel();
    window.addEventListener('resize', () => {
        const sekarangPonsel = tampilanPonsel();
        if (sekarangPonsel !== sebelumnyaPonsel) { aturSidebar(!sekarangPonsel); sebelumnyaPonsel = sekarangPonsel; }
    });
    aturSidebar(!tampilanPonsel());
})();
</script>
</body>
</html>
