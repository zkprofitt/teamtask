<?php
// Landing page publik TEAMTASK / Ruang Tugas Mahasiswa.
// Simpan sebagai index.php di folder utama htdocs.
session_start();
$tujuanMasuk = isset($_SESSION['user_id']) ? 'halaman/dashboard.php' : 'halaman/login.php';
$tujuanDaftar = 'halaman/registrasi.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Ruang Tugas membantu mahasiswa mengelola kelompok, proyek, pembagian tugas, tenggat, dan pengumpulan berkas dalam satu tempat.">
    <title>TEAMTASK — Ruang Tugas Mahasiswa</title>
    <style>
        :root {
            --latar: #0b1220;
            --kartu: #142238;
            --garis: rgba(148, 163, 184, .18);
            --teks: #f1f5f9;
            --redup: #a5b4c8;
            --biru: #60a5fa;
            --hijau: #34d399
        }

        * {
            box-sizing: border-box
        }

        html {
            scroll-behavior: smooth
        }

        body {
            margin: 0;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: var(--latar);
            color: var(--teks);
            line-height: 1.6
        }

        a {
            color: inherit;
            text-decoration: none
        }

        .wadah {
            width: min(1120px, calc(100% - 40px));
            margin: 0 auto
        }

        .navbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 22px 0
        }

        .logo {
            font-size: 23px;
            font-weight: 850;
            letter-spacing: -.8px;
            color: #ffffff;
        }

        .logo span {
            color: #fbbf24;
        }

        .nav-kanan {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .tautan-nav {
            color: var(--redup);
            font-size: 14px;
            padding: 9px 12px
        }

        .tombol {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            border-radius: 11px;
            padding: 12px 18px;
            font-size: 14px;
            font-weight: 750;
            transition: .2s ease;
            border: 1px solid transparent
        }

        .tombol:hover {
            transform: translateY(-2px)
        }

        .tombol-utama {
            color: white;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            box-shadow: 0 10px 30px rgba(37, 99, 235, .2)
        }

        .tombol-garis {
            border-color: var(--garis);
            background: rgba(255, 255, 255, .025)
        }

        .hero {
            padding: 76px 0 88px;
            display: grid;
            grid-template-columns: 1.08fr .92fr;
            align-items: center;
            gap: 54px
        }

        .label-hero {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 7px 12px;
            color: #bfdbfe;
            background: rgba(37, 99, 235, .13);
            border: 1px solid rgba(96, 165, 250, .23);
            border-radius: 999px;
            font-size: 12px;
            font-weight: 750
        }

        .titik {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--hijau);
            box-shadow: 0 0 0 4px rgba(52, 211, 153, .12)
        }

        h1 {
            font-size: clamp(38px, 5.1vw, 61px);
            line-height: 1.1;
            letter-spacing: -2.4px;
            margin: 22px 0 20px
        }

        h1 span {
            color: var(--biru)
        }

        .deskripsi-hero {
            color: var(--redup);
            font-size: 17px;
            max-width: 590px;
            margin: 0 0 28px
        }

        .aksi-hero {
            display: flex;
            flex-wrap: wrap;
            gap: 12px
        }

        .catatan-hero {
            margin-top: 18px;
            font-size: 12px;
            color: #8493a8
        }

        .pratinjau {
            background: linear-gradient(145deg, rgba(30, 50, 78, .95), rgba(15, 27, 45, .98));
            border: 1px solid rgba(148, 163, 184, .22);
            padding: 20px;
            border-radius: 22px;
            box-shadow: 0 30px 90px rgba(0, 0, 0, .3);
            transform: rotate(1deg)
        }

        .pratinjau-atas {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--garis)
        }

        .titik-jendela {
            display: flex;
            gap: 5px
        }

        .titik-jendela i {
            width: 8px;
            height: 8px;
            display: block;
            background: #64748b;
            border-radius: 50%
        }

        .pratinjau-judul {
            font-size: 12px;
            font-weight: 750;
            color: #dbeafe
        }

        .mini-statistik {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 16px 0
        }

        .mini-kartu {
            padding: 13px;
            border: 1px solid var(--garis);
            background: rgba(7, 15, 28, .42);
            border-radius: 12px
        }

        .mini-kartu small {
            display: block;
            color: var(--redup);
            font-size: 10px
        }

        .mini-kartu strong {
            display: block;
            margin-top: 5px;
            font-size: 22px
        }

        .mini-kartu .biru {
            color: var(--biru)
        }

        .daftar-mini {
            background: rgba(7, 15, 28, .38);
            border: 1px solid var(--garis);
            border-radius: 13px;
            padding: 15px
        }

        .daftar-mini h3 {
            font-size: 12px;
            margin: 0 0 12px
        }

        .baris-tugas {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 0;
            border-top: 1px solid rgba(148, 163, 184, .1);
            font-size: 11px
        }

        .baris-tugas small {
            display: block;
            color: var(--redup)
        }

        .status-mini {
            color: #86efac;
            background: rgba(34, 197, 94, .12);
            border-radius: 7px;
            padding: 4px 7px;
            white-space: nowrap;
            font-size: 10px
        }

        section.bagian {
            padding: 76px 0
        }

        .bagian-latar {
            background: #0e1929;
            border-top: 1px solid rgba(148, 163, 184, .08);
            border-bottom: 1px solid rgba(148, 163, 184, .08)
        }

        .judul-bagian {
            text-align: center;
            max-width: 670px;
            margin: 0 auto 38px
        }

        .judul-bagian .kecil {
            color: var(--biru);
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.6px
        }

        h2 {
            font-size: clamp(27px, 3vw, 36px);
            line-height: 1.2;
            letter-spacing: -1px;
            margin: 10px 0 12px
        }

        .judul-bagian p {
            color: var(--redup);
            margin: 0
        }

        .fitur-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 17px
        }

        .fitur {
            background: var(--kartu);
            border: 1px solid var(--garis);
            padding: 24px;
            border-radius: 17px
        }

        .fitur-ikon {
            display: grid;
            place-items: center;
            width: 45px;
            height: 45px;
            border-radius: 13px;
            background: rgba(59, 130, 246, .13);
            color: #93c5fd;
            font-size: 22px;
            margin-bottom: 17px
        }

        .fitur h3 {
            margin: 0 0 8px;
            font-size: 16px
        }

        .fitur p {
            color: var(--redup);
            font-size: 13px;
            margin: 0
        }

        .alur-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px
        }

        .alur {
            padding: 8px 8px 8px 0
        }

        .nomor {
            font-size: 12px;
            font-weight: 850;
            color: var(--biru);
            letter-spacing: 1px
        }

        .alur h3 {
            font-size: 17px;
            margin: 8px 0
        }

        .alur p {
            color: var(--redup);
            font-size: 13px;
            margin: 0
        }

        .ajakan {
            padding: 36px;
            border-radius: 22px;
            border: 1px solid rgba(96, 165, 250, .22);
            background: radial-gradient(ellipse at top right, rgba(37, 99, 235, .2), transparent 60%), var(--kartu);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px
        }

        .ajakan h2 {
            margin-top: 0
        }

        .ajakan p {
            color: var(--redup);
            margin: 0
        }

        footer {
            padding: 25px 0;
            color: #8391a5;
            font-size: 12px
        }

        .footer-dalam {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px
        }

        @media(max-width:820px) {
            .hero {
                grid-template-columns: 1fr;
                padding: 54px 0 65px;
                gap: 38px
            }

            .pratinjau {
                max-width: 600px;
                width: 100%;
                margin: 0 auto
            }

            .fitur-grid {
                grid-template-columns: repeat(2, 1fr)
            }
        }

        @media(max-width:560px) {
            .wadah {
                width: min(100% - 30px, 1120px)
            }

            .navbar {
                padding: 17px 0
            }

            .logo {
                font-size: 20px
            }

            .tautan-nav {
                display: none
            }

            .nav-kanan {
                gap: 6px
            }

            .nav-kanan .tombol {
                padding: 9px 11px;
                font-size: 12px
            }

            .hero {
                padding-top: 43px
            }

            h1 {
                letter-spacing: -1.6px
            }

            .deskripsi-hero {
                font-size: 15px
            }

            .fitur-grid,
            .alur-grid {
                grid-template-columns: 1fr
            }

            section.bagian {
                padding: 56px 0
            }

            .ajakan {
                padding: 25px;
                align-items: flex-start;
                flex-direction: column
            }

            .mini-statistik {
                gap: 6px
            }

            .mini-kartu {
                padding: 10px
            }

            .mini-kartu strong {
                font-size: 19px
            }

            .footer-dalam {
                flex-direction: column;
                align-items: flex-start
            }
        }
    </style>
</head>

<body>
    <header class="wadah navbar"><a class="logo" href="index.php">TEAM<span>TASK</span></a>
        <nav class="nav-kanan" aria-label="Navigasi utama"><a class="tautan-nav" href="#fitur">Fitur</a><a class="tautan-nav" href="#cara-kerja">Cara Kerja</a><a class="tombol tombol-garis" href="<?= htmlspecialchars($tujuanMasuk, ENT_QUOTES, 'UTF-8') ?>">Masuk</a><a class="tombol tombol-utama" href="<?= htmlspecialchars($tujuanDaftar, ENT_QUOTES, 'UTF-8') ?>">Mulai Sekarang</a></nav>
    </header>
    <main>
        <section class="wadah hero">
            <div>
                <div class="label-hero"><span class="titik"></span> Ruang kerja kelompok mahasiswa</div>
                <h1>Tugas kelompok lebih <span>terarah</span>, kerja sama lebih mudah.</h1>
                <p class="deskripsi-hero">TEAMTASK atau Ruang Tugas adalah website untuk membantu mahasiswa mengatur kelompok mata kuliah, menyusun proyek, membagi tanggung jawab, dan memantau pengumpulan tugas dalam satu tempat.</p>
                <div class="aksi-hero"><a class="tombol tombol-utama" href="<?= htmlspecialchars($tujuanDaftar, ENT_QUOTES, 'UTF-8') ?>">Mulai Gunakan Ruang Tugas <span aria-hidden="true">→</span></a><a class="tombol tombol-garis" href="#fitur">Lihat Fitur</a></div>
                <p class="catatan-hero">Dibuat untuk membantu kerja kelompok jadi lebih rapi dan mudah dipantau.</p>
            </div>
            <div class="pratinjau" aria-label="Ilustrasi tampilan dashboard Ruang Tugas">
                <div class="pratinjau-atas">
                    <div class="titik-jendela"><i></i><i></i><i></i></div>
                    <div class="pratinjau-judul">TEAMTASK / Dashboard</div><span style="font-size:11px;color:#93c5fd">● Aktif</span>
                </div>
                <div class="mini-statistik">
                    <div class="mini-kartu"><small>Kelompok</small><strong>03</strong></div>
                    <div class="mini-kartu"><small>Tugas Saya</small><strong class="biru">08</strong></div>
                    <div class="mini-kartu"><small>Selesai</small><strong style="color:#6ee7b7">05</strong></div>
                </div>
                <div class="daftar-mini">
                    <h3>Contoh daftar tugas</h3>
                    <div class="baris-tugas">
                        <div><strong>Laporan Proyek</strong><small>Proyek Sistem Informasi</small></div><span class="status-mini">Selesai</span>
                    </div>
                    <div class="baris-tugas">
                        <div><strong>Presentasi Kelompok</strong><small>Manajemen Proyek</small></div><span class="status-mini" style="color:#bfdbfe;background:rgba(59,130,246,.13)">Dikerjakan</span>
                    </div>
                    <div class="baris-tugas">
                        <div><strong>Dokumentasi</strong><small>Pengembangan Web</small></div><span class="status-mini" style="color:#fde68a;background:rgba(245,158,11,.12)">Belum</span>
                    </div>
                </div>
                <p style="margin:13px 2px 0;color:#8798ae;font-size:10px">Ilustrasi tampilan — bukan data akun sebenarnya.</p>
            </div>
        </section>
        <section class="bagian bagian-latar" id="fitur">
            <div class="wadah">
                <div class="judul-bagian">
                    <div class="kecil">Fitur Utama</div>
                    <h2>Semua kebutuhan tugas kelompok dalam satu tempat</h2>
                    <p>Kurangi kebingungan saat membagi pekerjaan dan pantau perkembangan tugas dengan lebih teratur.</p>
                </div>
                <div class="fitur-grid">
                    <article class="fitur">
                        <div class="fitur-ikon">♧</div>
                        <h3>Kelola Kelompok</h3>
                        <p>Buat kelompok mata kuliah atau bergabung ke kelompok yang sudah tersedia bersama anggota lainnya.</p>
                    </article>
                    <article class="fitur">
                        <div class="fitur-ikon">▤</div>
                        <h3>Atur Proyek</h3>
                        <p>Susun proyek untuk setiap kelompok agar pekerjaan dan kebutuhan tugas tidak tercampur.</p>
                    </article>
                    <article class="fitur">
                        <div class="fitur-ikon">☑</div>
                        <h3>Pembagian Tugas</h3>
                        <p>Ketua kelompok dapat membagikan tanggung jawab kepada anggota supaya setiap orang tahu pekerjaan masing-masing.</p>
                    </article>
                    <article class="fitur">
                        <div class="fitur-ikon">◷</div>
                        <h3>Pantau Tenggat</h3>
                        <p>Lihat status tugas dan tenggat waktu agar pekerjaan kelompok lebih mudah dipantau.</p>
                    </article>
                    <article class="fitur">
                        <div class="fitur-ikon">⇧</div>
                        <h3>Pengumpulan Berkas</h3>
                        <p>Anggota dapat mengunggah berkas hasil pekerjaan sehingga pengumpulan tugas lebih terpusat.</p>
                    </article>
                    <article class="fitur">
                        <div class="fitur-ikon">◔</div>
                        <h3>Pantau Progres</h3>
                        <p>Lihat ringkasan progres kelompok dan tugas pribadi melalui dashboard.</p>
                    </article>
                </div>
            </div>
        </section>
        <section class="bagian" id="cara-kerja">
            <div class="wadah">
                <div class="judul-bagian">
                    <div class="kecil">Cara Kerja</div>
                    <h2>Mulai dengan langkah sederhana</h2>
                    <p>Ruang Tugas membantu mengatur alur kerja kelompok dari awal sampai pengumpulan.</p>
                </div>
                <div class="alur-grid">
                    <article class="alur">
                        <div class="nomor">LANGKAH 01</div>
                        <h3>Buat atau gabung kelompok</h3>
                        <p>Siapkan ruang kerja untuk kelompok mata kuliah bersama teman sekelas.</p>
                    </article>
                    <article class="alur">
                        <div class="nomor">LANGKAH 02</div>
                        <h3>Susun proyek dan tugas</h3>
                        <p>Kelompok mengatur proyek, membagi tanggung jawab, serta menetapkan tenggat pekerjaan.</p>
                    </article>
                    <article class="alur">
                        <div class="nomor">LANGKAH 03</div>
                        <h3>Kumpulkan dan pantau</h3>
                        <p>Anggota mengirimkan berkas tugas dan kelompok memantau status penyelesaiannya.</p>
                    </article>
                </div>
            </div>
        </section>
        <section class="wadah bagian" style="padding-top:0">
            <div class="ajakan">
                <div>
                    <h2>Siap mengatur tugas dengan lebih rapi?</h2>
                    <p>Mulai gunakan TEAMTASK untuk membantu kerja kelompokmu lebih terorganisir.</p>
                </div><a class="tombol tombol-utama" href="<?= htmlspecialchars($tujuanDaftar, ENT_QUOTES, 'UTF-8') ?>">Mulai Sekarang →</a>
            </div>
        </section>
    </main>
    <footer>
        <div class="wadah footer-dalam"><a class="logo" href="index.php">TEAM<span>TASK</span></a>
            <div>© <?= date('Y') ?> TEAMTASK — Ruang Tugas Mahasiswa</div><a href="<?= htmlspecialchars($tujuanMasuk, ENT_QUOTES, 'UTF-8') ?>">Masuk ke akun</a>
        </div>
    </footer>
</body>

</html>