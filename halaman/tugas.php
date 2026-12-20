<?php
session_start();

require_once __DIR__ . '/../konfigurasi/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'] ?? 'Mahasiswa';
$kelompok_id = filter_input(INPUT_GET, 'kelompok', FILTER_VALIDATE_INT) ?: 0;

const BATAS_FILE = 50 * 1024 * 1024;

function e($nilai): string
{
    return htmlspecialchars(
        (string) ($nilai ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function labelStatusTugas(string $status): string
{
    return match ($status) {
        'dikerjakan' => 'Sedang Dikerjakan',
        'selesai' => 'Selesai',
        default => 'Belum Dikerjakan'
    };
}

function kelasStatusTugas(string $status): string
{
    return match ($status) {
        'dikerjakan' => 'status-proses',
        'selesai' => 'status-selesai',
        default => 'status-belum'
    };
}

/*
|--------------------------------------------------------------------------
| FORMAT BERKAS YANG DIDUKUNG
|--------------------------------------------------------------------------
*/

function daftarEkstensiDiizinkan(): array
{
    return [
        // Dokumen
        'pdf',
        'doc',
        'docx',
        'odt',
        'rtf',
        'txt',
        'md',

        // Spreadsheet
        'xls',
        'xlsx',
        'csv',
        'ods',

        // Presentasi
        'ppt',
        'pptx',
        'odp',
        'key',

        // Gambar
        'jpg',
        'jpeg',
        'png',
        'gif',
        'webp',
        'bmp',
        'svg',
        'tif',
        'tiff',
        'heic',

        // Arsip
        'zip',
        'rar',
        '7z',
        'tar',
        'gz',
        'bz2',

        // Pemrograman
        'php',
        'html',
        'htm',
        'css',
        'js',
        'ts',
        'jsx',
        'tsx',
        'py',
        'java',
        'c',
        'h',
        'cpp',
        'hpp',
        'cs',
        'sql',
        'json',
        'xml',
        'ipynb',
        'go',
        'rs',
        'rb',
        'php',
        'sh',
        'bat',
        'ps1',
        'yml',
        'yaml',
        'ini',
        'toml',
        'vue',
        'svelte',

        // Audio
        'mp3',
        'wav',
        'm4a',
        'aac',
        'ogg',
        'flac',
        'wma',

        // Video
        'mp4',
        'mov',
        'avi',
        'mkv',
        'webm',
        'mpeg',
        'mpg',
        'm4v',

        // Desain dan diagram
        'psd',
        'ai',
        'eps',
        'fig',
        'drawio',
        'vsdx',
        'vsd',

        // Database dan model 3D
        'db',
        'sqlite',
        'stl',
        'obj',
        'fbx',
        'blend',
        'gltf',
        'glb',
        'mtl',
        'dae',
        'step',
        'stp'
    ];
}

/*
|--------------------------------------------------------------------------
| MIME TYPE
|--------------------------------------------------------------------------
| Beberapa format tidak memiliki MIME type yang konsisten pada semua
| sistem operasi. Karena itu, daftar ini dipakai sebagai pemeriksaan
| tambahan, bukan satu-satunya validasi.
*/

function mimeDiizinkan(string $ekstensi): array
{
    $daftar = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream'
        ],
        'odt' => ['application/vnd.oasis.opendocument.text', 'application/zip'],
        'rtf' => ['application/rtf', 'text/rtf', 'text/plain'],
        'txt' => ['text/plain', 'application/octet-stream'],
        'md' => ['text/plain', 'text/markdown', 'application/octet-stream'],

        'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/octet-stream'
        ],
        'csv' => ['text/csv', 'text/plain', 'application/octet-stream'],
        'ods' => ['application/vnd.oasis.opendocument.spreadsheet', 'application/zip'],

        'ppt' => ['application/vnd.ms-powerpoint', 'application/octet-stream'],
        'pptx' => [
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip',
            'application/octet-stream'
        ],
        'odp' => ['application/vnd.oasis.opendocument.presentation', 'application/zip'],
        'key' => ['application/zip', 'application/octet-stream'],

        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'bmp' => ['image/bmp', 'image/x-ms-bmp'],
        'svg' => ['image/svg+xml', 'text/plain', 'application/octet-stream'],
        'tif' => ['image/tiff'],
        'tiff' => ['image/tiff'],
        'heic' => ['image/heic', 'image/heif', 'application/octet-stream'],

        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        'rar' => ['application/vnd.rar', 'application/x-rar-compressed', 'application/octet-stream'],
        '7z' => ['application/x-7z-compressed', 'application/octet-stream'],
        'tar' => ['application/x-tar', 'application/octet-stream'],
        'gz' => ['application/gzip', 'application/x-gzip', 'application/octet-stream'],
        'bz2' => ['application/x-bzip2', 'application/octet-stream'],

        'php' => ['text/plain', 'text/x-php', 'application/octet-stream'],
        'html' => ['text/html', 'text/plain', 'application/octet-stream'],
        'htm' => ['text/html', 'text/plain', 'application/octet-stream'],
        'css' => ['text/css', 'text/plain', 'application/octet-stream'],
        'js' => ['text/javascript', 'application/javascript', 'text/plain', 'application/octet-stream'],
        'ts' => ['text/plain', 'application/octet-stream'],
        'jsx' => ['text/plain', 'application/octet-stream'],
        'tsx' => ['text/plain', 'application/octet-stream'],
        'py' => ['text/plain', 'application/octet-stream'],
        'java' => ['text/plain', 'application/octet-stream'],
        'c' => ['text/plain', 'application/octet-stream'],
        'h' => ['text/plain', 'application/octet-stream'],
        'cpp' => ['text/plain', 'application/octet-stream'],
        'hpp' => ['text/plain', 'application/octet-stream'],
        'cs' => ['text/plain', 'application/octet-stream'],
        'sql' => ['text/plain', 'application/octet-stream'],
        'json' => ['application/json', 'text/plain', 'application/octet-stream'],
        'xml' => ['application/xml', 'text/xml', 'text/plain', 'application/octet-stream'],
        'ipynb' => ['application/json', 'text/plain', 'application/octet-stream'],
        'go' => ['text/plain', 'application/octet-stream'],
        'rs' => ['text/plain', 'application/octet-stream'],
        'rb' => ['text/plain', 'application/octet-stream'],
        'sh' => ['text/plain', 'application/octet-stream'],
        'bat' => ['text/plain', 'application/octet-stream'],
        'ps1' => ['text/plain', 'application/octet-stream'],
        'yml' => ['text/plain', 'application/octet-stream'],
        'yaml' => ['text/plain', 'application/octet-stream'],
        'ini' => ['text/plain', 'application/octet-stream'],
        'toml' => ['text/plain', 'application/octet-stream'],
        'vue' => ['text/plain', 'application/octet-stream'],
        'svelte' => ['text/plain', 'application/octet-stream'],

        'mp3' => ['audio/mpeg', 'application/octet-stream'],
        'wav' => ['audio/wav', 'audio/x-wav', 'application/octet-stream'],
        'm4a' => ['audio/mp4', 'audio/x-m4a', 'application/octet-stream'],
        'aac' => ['audio/aac', 'application/octet-stream'],
        'ogg' => ['audio/ogg', 'application/ogg', 'application/octet-stream'],
        'flac' => ['audio/flac', 'audio/x-flac', 'application/octet-stream'],
        'wma' => ['audio/x-ms-wma', 'application/octet-stream'],

        'mp4' => ['video/mp4', 'application/octet-stream'],
        'mov' => ['video/quicktime', 'application/octet-stream'],
        'avi' => ['video/x-msvideo', 'application/octet-stream'],
        'mkv' => ['video/x-matroska', 'application/octet-stream'],
        'webm' => ['video/webm', 'application/octet-stream'],
        'mpeg' => ['video/mpeg', 'application/octet-stream'],
        'mpg' => ['video/mpeg', 'application/octet-stream'],
        'm4v' => ['video/x-m4v', 'application/octet-stream'],

        'psd' => ['image/vnd.adobe.photoshop', 'application/octet-stream'],
        'ai' => ['application/postscript', 'application/pdf', 'application/octet-stream'],
        'eps' => ['application/postscript', 'application/octet-stream'],
        'fig' => ['application/octet-stream'],
        'drawio' => ['application/xml', 'text/xml', 'text/plain', 'application/octet-stream'],
        'vsdx' => ['application/zip', 'application/octet-stream'],
        'vsd' => ['application/vnd.visio', 'application/octet-stream'],

        'db' => ['application/octet-stream', 'application/x-sqlite3'],
        'sqlite' => ['application/octet-stream', 'application/x-sqlite3'],
        'stl' => ['model/stl', 'application/sla', 'text/plain', 'application/octet-stream'],
        'obj' => ['text/plain', 'application/octet-stream'],
        'fbx' => ['application/octet-stream', 'text/plain'],
        'blend' => ['application/octet-stream'],
        'gltf' => ['model/gltf+json', 'application/json', 'text/plain', 'application/octet-stream'],
        'glb' => ['model/gltf-binary', 'application/octet-stream'],
        'mtl' => ['text/plain', 'application/octet-stream'],
        'dae' => ['model/vnd.collada+xml', 'application/xml', 'text/xml', 'application/octet-stream'],
        'step' => ['model/step', 'application/step', 'text/plain', 'application/octet-stream'],
        'stp' => ['model/step', 'application/step', 'text/plain', 'application/octet-stream'],
    ];

    return $daftar[$ekstensi] ?? ['application/octet-stream'];
}

function anggotaKelompok(PDO $koneksi, int $group_id, int $user_id): bool
{
    $stmt = $koneksi->prepare(
        'SELECT COUNT(*)
         FROM group_members
         WHERE group_id = ? AND user_id = ?'
    );

    $stmt->execute([$group_id, $user_id]);

    return (int) $stmt->fetchColumn() > 0;
}

/*
|--------------------------------------------------------------------------
| AKSES TUGAS
|--------------------------------------------------------------------------
| Anggota hanya bisa mengakses tugas yang diberikan kepadanya.
| Ketua bisa mengakses tugas dalam kelompok yang dia ikuti sebagai ketua.
*/

function ambilAksesTugas(PDO $koneksi, int $task_id, int $user_id): ?array
{
    $stmt = $koneksi->prepare(
        'SELECT
            t.id,
            t.project_id,
            t.judul_tugas,
            t.penanggung_jawab,
            p.group_id,
            gm.peran AS peran_pengguna
         FROM tasks t
         INNER JOIN projects p ON p.id = t.project_id
         INNER JOIN group_members gm
            ON gm.group_id = p.group_id
            AND gm.user_id = ?
         WHERE t.id = ?
           AND (
                t.penanggung_jawab = ?
                OR gm.peran = "ketua"
           )
         LIMIT 1'
    );

    $stmt->execute([$user_id, $task_id, $user_id]);

    $hasil = $stmt->fetch(PDO::FETCH_ASSOC);

    return $hasil ?: null;
}

/*
|--------------------------------------------------------------------------
| DOWNLOAD BERKAS
|--------------------------------------------------------------------------
*/

if (isset($_GET['unduh'])) {
    $submission_id = (int) $_GET['unduh'];

    $stmt = $koneksi->prepare(
        'SELECT
            ts.*,
            t.id AS task_id,
            t.penanggung_jawab,
            p.group_id,
            gm.peran AS peran_pengguna
         FROM task_submissions ts
         INNER JOIN tasks t ON t.id = ts.task_id
         INNER JOIN projects p ON p.id = t.project_id
         INNER JOIN group_members gm
            ON gm.group_id = p.group_id
            AND gm.user_id = ?
         WHERE ts.id = ?
           AND (
                t.penanggung_jawab = ?
                OR gm.peran = "ketua"
           )
         LIMIT 1'
    );

    $stmt->execute([$user_id, $submission_id, $user_id]);
    $berkas = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$berkas) {
        http_response_code(403);
        exit('Kamu tidak memiliki akses untuk mengunduh berkas ini.');
    }

    $folderUpload = __DIR__ . '/../uploads/pengumpulan/';
    $namaSimpan = basename((string) $berkas['nama_file_simpan']);
    $lokasi = $folderUpload . $namaSimpan;

    if (
        $namaSimpan === '' ||
        !is_file($lokasi) ||
        !is_readable($lokasi)
    ) {
        http_response_code(404);
        exit('Berkas tidak ditemukan di server.');
    }

    $namaAsli = (string) $berkas['nama_file_asli'];
    $namaAsli = str_replace(["\r", "\n", '"'], '', $namaAsli);

    $ukuran = filesize($lokasi);

    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($namaAsli) . '"; filename*=UTF-8\'\'' . rawurlencode(basename($namaAsli)));
    header('Content-Length: ' . $ukuran);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    readfile($lokasi);
    exit;
}

/*
|--------------------------------------------------------------------------
| PROSES FORM
|--------------------------------------------------------------------------
*/

$pesan = '';
$jenis_pesan = 'error';

/* HAPUS TUGAS: hanya ketua kelompok yang bisa menghapus */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['aksi'] ?? '') === 'hapus_tugas'
) {
    $task_id = (int) ($_POST['task_id'] ?? 0);
    $kelompok_hapus = (int) ($_POST['kelompok_id'] ?? 0);
    $akses = ambilAksesTugas($koneksi, $task_id, $user_id);

    if (
        !$akses
        || ($akses['peran_pengguna'] ?? '') !== 'ketua'
        || (int) $akses['group_id'] !== $kelompok_hapus
    ) {
        header('Location: tugas.php?kelompok=' . max(0, $kelompok_hapus) . '&pesan=hapus_gagal');
        exit;
    }

    $folderUpload = __DIR__ . '/../uploads/pengumpulan/';
    $berkasUntukDihapus = [];

    try {
        $koneksi->beginTransaction();

        $stmtBerkas = $koneksi->prepare(
            'SELECT nama_file_simpan FROM task_submissions WHERE task_id = ?'
        );
        $stmtBerkas->execute([$task_id]);
        $berkasUntukDihapus = $stmtBerkas->fetchAll(PDO::FETCH_COLUMN);

        $hapusPengumpulan = $koneksi->prepare(
            'DELETE FROM task_submissions WHERE task_id = ?'
        );
        $hapusPengumpulan->execute([$task_id]);

        $hapusTugas = $koneksi->prepare('DELETE FROM tasks WHERE id = ?');
        $hapusTugas->execute([$task_id]);

        if ($hapusTugas->rowCount() < 1) {
            throw new RuntimeException('Tugas tidak ditemukan atau sudah dihapus.');
        }

        $koneksi->commit();

        foreach ($berkasUntukDihapus as $namaFile) {
            $namaFile = basename((string) $namaFile);
            $lokasiFile = $folderUpload . $namaFile;
            if ($namaFile !== '' && is_file($lokasiFile)) {
                @unlink($lokasiFile);
            }
        }

        header('Location: tugas.php?kelompok=' . $kelompok_hapus . '&pesan=hapus');
        exit;
    } catch (Throwable $err) {
        if ($koneksi->inTransaction()) {
            $koneksi->rollBack();
        }
        header('Location: tugas.php?kelompok=' . $kelompok_hapus . '&pesan=hapus_gagal');
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| UBAH STATUS TUGAS
|--------------------------------------------------------------------------
| Status hanya boleh diubah oleh penanggung jawab setelah berkas
| pengumpulan berhasil tersimpan di database dan di server.
*/
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['aksi'] ?? '') === 'ubah_status_tugas'
) {
    $task_id = (int) ($_POST['task_id'] ?? 0);
    $status_baru = (string) ($_POST['status_baru'] ?? '');
    $kelompok_status = (int) ($_POST['kelompok_id'] ?? 0);
    $akses = ambilAksesTugas($koneksi, $task_id, $user_id);

    if (
        !$akses
        || (int) $akses['penanggung_jawab'] !== $user_id
        || (int) $akses['group_id'] !== $kelompok_status
    ) {
        header('Location: tugas.php?kelompok=' . max(0, $kelompok_status) . '&pesan=status_gagal');
        exit;
    }

    if (!in_array($status_baru, ['belum_dikerjakan', 'dikerjakan', 'selesai'], true)) {
        header('Location: tugas.php?kelompok=' . $kelompok_status . '&pesan=status_gagal');
        exit;
    }

    $cekPengumpulan = $koneksi->prepare(
        'SELECT nama_file_simpan
         FROM task_submissions
         WHERE task_id = ? AND user_id = ?
         ORDER BY id DESC
         LIMIT 1'
    );
    $cekPengumpulan->execute([$task_id, $user_id]);
    $pengumpulan = $cekPengumpulan->fetch(PDO::FETCH_ASSOC);

    $folderUploadStatus = __DIR__ . '/../uploads/pengumpulan/';
    $namaFileStatus = $pengumpulan ? basename((string) $pengumpulan['nama_file_simpan']) : '';
    $fileValid = $namaFileStatus !== '' && is_file($folderUploadStatus . $namaFileStatus);

    if ($status_baru === 'selesai' && !$fileValid) {
        header('Location: tugas.php?kelompok=' . $kelompok_status . '&pesan=status_perlu_upload');
        exit;
    }

    try {
        $ubahStatus = $koneksi->prepare(
            'UPDATE tasks
             SET status = ?
             WHERE id = ? AND penanggung_jawab = ?'
        );
        $ubahStatus->execute([$status_baru, $task_id, $user_id]);

        header('Location: tugas.php?kelompok=' . $kelompok_status . '&pesan=status_diubah');
        exit;
    } catch (PDOException $err) {
        header('Location: tugas.php?kelompok=' . $kelompok_status . '&pesan=status_gagal');
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| UPLOAD / REVISI TUGAS
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['aksi'] ?? '') === 'kumpulkan_tugas'
) {
    $task_id = (int) ($_POST['task_id'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    $akses = ambilAksesTugas($koneksi, $task_id, $user_id);

    if (!$akses) {
        $pesan = 'Tugas tidak ditemukan atau kamu tidak punya akses.';
    } elseif ((int) $akses['penanggung_jawab'] !== $user_id) {
        $pesan = 'Hanya anggota yang ditugaskan yang bisa mengumpulkan berkas.';
    } elseif (
        !isset($_FILES['berkas'])
        || !is_array($_FILES['berkas'])
    ) {
        $pesan = 'Pilih berkas yang ingin dikumpulkan.';
    } elseif ($_FILES['berkas']['error'] !== UPLOAD_ERR_OK) {
        $kodeUpload = (int) $_FILES['berkas']['error'];

        $pesan = match ($kodeUpload) {
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas melebihi batas yang diizinkan server.',
            UPLOAD_ERR_PARTIAL => 'Berkas hanya terunggah sebagian. Coba lagi.',
            UPLOAD_ERR_NO_FILE => 'Pilih berkas terlebih dahulu.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara upload tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis berkas.',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh konfigurasi server.',
            default => 'Terjadi kesalahan saat mengunggah berkas.'
        };
    } else {
        $file = $_FILES['berkas'];
        $namaAsli = basename((string) $file['name']);
        $ukuran = (int) $file['size'];
        $ekstensi = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

        if ($namaAsli === '' || $ekstensi === '') {
            $pesan = 'Nama atau ekstensi berkas tidak valid.';
        } elseif (!in_array($ekstensi, daftarEkstensiDiizinkan(), true)) {
            $pesan = 'Format berkas tersebut belum didukung.';
        } elseif ($ukuran <= 0) {
            $pesan = 'Berkas kosong atau ukuran berkas tidak valid.';
        } elseif ($ukuran > BATAS_FILE) {
            $pesan = 'Ukuran berkas maksimal 50 MB.';
        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $pesan = 'Berkas upload tidak valid.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']) ?: 'application/octet-stream';
            $mimeValid = mimeDiizinkan($ekstensi);

            if (!in_array($mime, $mimeValid, true)) {
                $pesan = 'Jenis berkas tidak cocok dengan ekstensi yang dipilih. Periksa berkasmu.';
            } else {
                $folderUpload = __DIR__ . '/../uploads/pengumpulan/';

                if (
                    !is_dir($folderUpload)
                    && !mkdir($folderUpload, 0750, true)
                    && !is_dir($folderUpload)
                ) {
                    $pesan = 'Folder penyimpanan berkas gagal dibuat.';
                } else {
                    /*
                     * Blokir eksekusi berkas di folder upload pada server Apache.
                     * Berkas hanya disajikan melalui proses download terautentikasi.
                     */
                    $htaccess = $folderUpload . '.htaccess';

                    if (!file_exists($htaccess)) {
                        @file_put_contents(
                            $htaccess,
                            "Options -Indexes\n<FilesMatch \"\\.(php[0-9]?|phtml|phar|cgi|pl|py|sh|bat|cmd)$\">\nRequire all denied\n</FilesMatch>\n"
                        );
                    }

                    $namaAcak = bin2hex(random_bytes(24)) . '.' . $ekstensi;
                    $lokasiBaru = $folderUpload . $namaAcak;

                    try {
                        /*
                         * Cek pengumpulan lama untuk tugas dan pengguna ini.
                         * Jika ada, kita ganti berkas aktifnya agar revisi
                         * tidak membuat baris ganda di tabel.
                         */
                        $cekLama = $koneksi->prepare(
                            'SELECT id, nama_file_simpan
                             FROM task_submissions
                             WHERE task_id = ? AND user_id = ?
                             ORDER BY id DESC
                             LIMIT 1'
                        );
                        $cekLama->execute([$task_id, $user_id]);
                        $submissionLama = $cekLama->fetch(PDO::FETCH_ASSOC);

                        if (!move_uploaded_file($file['tmp_name'], $lokasiBaru)) {
                            $pesan = 'Berkas gagal disimpan ke server.';
                        } else {
                            if ($submissionLama) {
                                $simpan = $koneksi->prepare(
                                    'UPDATE task_submissions
                                     SET nama_file_asli = ?,
                                         nama_file_simpan = ?,
                                         jenis_file = ?,
                                         ukuran_file = ?,
                                         keterangan = ?,
                                         dikumpulkan_pada = NOW(),
                                         diperbarui_pada = NOW()
                                     WHERE id = ? AND user_id = ?'
                                );

                                $simpan->execute([
                                    $namaAsli,
                                    $namaAcak,
                                    $mime,
                                    $ukuran,
                                    $keterangan !== '' ? $keterangan : null,
                                    (int) $submissionLama['id'],
                                    $user_id
                                ]);

                                $namaLama = basename((string) $submissionLama['nama_file_simpan']);
                                $lokasiLama = $folderUpload . $namaLama;

                                if (
                                    $namaLama !== ''
                                    && $namaLama !== $namaAcak
                                    && is_file($lokasiLama)
                                ) {
                                    @unlink($lokasiLama);
                                }
                            } else {
                                $simpan = $koneksi->prepare(
                                    'INSERT INTO task_submissions
                                     (task_id, user_id, nama_file_asli,
                                      nama_file_simpan, jenis_file, ukuran_file,
                                      keterangan, dikumpulkan_pada, diperbarui_pada)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
                                );

                                $simpan->execute([
                                    $task_id,
                                    $user_id,
                                    $namaAsli,
                                    $namaAcak,
                                    $mime,
                                    $ukuran,
                                    $keterangan !== '' ? $keterangan : null
                                ]);
                            }

                            header('Location: tugas.php?kelompok=' . (int) $akses['group_id'] . '&pesan=kumpul');
                            exit;
                        }
                    } catch (PDOException $err) {
                        if (isset($lokasiBaru) && is_file($lokasiBaru)) {
                            @unlink($lokasiBaru);
                        }

                        $pesan = 'Pengumpulan gagal disimpan ke database. Periksa struktur tabel task_submissions.';
                    }
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| MEMBUAT TUGAS BARU
|--------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['aksi'] ?? '') === 'buat_tugas'
) {
    $project_id = (int) ($_POST['project_id'] ?? 0);
    $judul_tugas = trim($_POST['judul_tugas'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $penanggung_jawab = (int) ($_POST['penanggung_jawab'] ?? 0);
    $prioritas = $_POST['prioritas'] ?? 'sedang';
    $tenggat_input = trim($_POST['tenggat_waktu'] ?? '');

    $prioritas_valid = ['rendah', 'sedang', 'tinggi'];
    $tenggat_valid = true;
    $tenggat_waktu = null;

    if ($tenggat_input !== '') {
        $tanggal = DateTime::createFromFormat('!Y-m-d\TH:i', $tenggat_input);

        $tenggat_valid = $tanggal !== false
            && $tanggal->format('Y-m-d\TH:i') === $tenggat_input;

        if ($tenggat_valid) {
            $tenggat_waktu = $tanggal->format('Y-m-d H:i:s');
        }
    }

    if ($judul_tugas === '') {
        $pesan = 'Judul tugas wajib diisi.';
    } elseif (!in_array($prioritas, $prioritas_valid, true)) {
        $pesan = 'Prioritas tugas tidak valid.';
    } elseif (!$tenggat_valid) {
        $pesan = 'Format tenggat waktu tidak valid.';
    } else {
        $cekProyek = $koneksi->prepare(
            'SELECT p.id, p.group_id
             FROM projects p
             INNER JOIN group_members gm ON gm.group_id = p.group_id
             WHERE p.id = ?
               AND gm.user_id = ?
               AND gm.peran = "ketua"
             LIMIT 1'
        );

        $cekProyek->execute([$project_id, $user_id]);
        $proyekDipilih = $cekProyek->fetch(PDO::FETCH_ASSOC);

        if (!$proyekDipilih) {
            $pesan = 'Tugas hanya bisa dibuat oleh ketua kelompok pada proyek yang sesuai.';
        } else {
            $cekAnggota = $koneksi->prepare(
                'SELECT COUNT(*)
                 FROM group_members
                 WHERE group_id = ? AND user_id = ?'
            );

            $cekAnggota->execute([
                (int) $proyekDipilih['group_id'],
                $penanggung_jawab
            ]);

            if ((int) $cekAnggota->fetchColumn() < 1) {
                $pesan = 'Pilih penanggung jawab yang merupakan anggota kelompok proyek ini.';
            } else {
                try {
                    $simpan = $koneksi->prepare(
                        'INSERT INTO tasks
                         (project_id, judul_tugas, deskripsi,
                          penanggung_jawab, dibuat_oleh,
                          prioritas, status, tenggat_waktu)
                         VALUES (?, ?, ?, ?, ?, ?, "belum_dikerjakan", ?)'
                    );

                    $simpan->execute([
                        $project_id,
                        $judul_tugas,
                        $deskripsi !== '' ? $deskripsi : null,
                        $penanggung_jawab,
                        $user_id,
                        $prioritas,
                        $tenggat_waktu
                    ]);

                    header('Location: tugas.php?kelompok=' . (int) $proyekDipilih['group_id'] . '&pesan=tambah');
                    exit;
                } catch (PDOException $err) {
                    $pesan = 'Tugas gagal disimpan. Periksa kembali struktur database.';
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| NOTIFIKASI
|--------------------------------------------------------------------------
*/

if (isset($_GET['pesan'])) {
    $notifikasi = [
        'tambah' => 'Tugas berhasil dibuat dan dibagikan kepada anggota.',
        'kumpul' => 'Berkas tugas berhasil dikumpulkan.',
        'hapus' => 'Tugas berhasil dihapus beserta berkas pengumpulannya.',
        'hapus_gagal' => 'Tugas gagal dihapus atau kamu tidak memiliki akses.',
        'status_diubah' => 'Status tugas berhasil diperbarui.',
        'status_perlu_upload' => 'Kamu harus mengunggah berkas tugas terlebih dahulu sebelum mengubah status menjadi selesai.',
        'status_gagal' => 'Status tugas gagal diubah atau kamu tidak memiliki akses.',
    ];

    if (isset($notifikasi[$_GET['pesan']])) {
        $pesan = $notifikasi[$_GET['pesan']];
        $jenis_pesan = 'sukses';
    }
}

/*
|--------------------------------------------------------------------------
| DAFTAR KELOMPOK DAN PROGRES TUGAS
|--------------------------------------------------------------------------
*/

$stmt = $koneksi->prepare(
    'SELECT
        sg.id,
        sg.nama_kelompok,
        gm.peran,
        COUNT(DISTINCT t.id) AS total_tugas,
        COUNT(DISTINCT CASE
            WHEN t.status = "selesai" THEN t.id
        END) AS tugas_selesai
     FROM student_groups sg
     INNER JOIN group_members gm
        ON gm.group_id = sg.id
     LEFT JOIN projects p
        ON p.group_id = sg.id
     LEFT JOIN tasks t
        ON t.project_id = p.id
     WHERE gm.user_id = ?
     GROUP BY sg.id, sg.nama_kelompok, gm.peran
     ORDER BY sg.nama_kelompok ASC'
);

$stmt->execute([$user_id]);
$daftar_kelompok = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| PROYEK YANG DIIKUTI PENGGUNA
|--------------------------------------------------------------------------
*/

$stmt = $koneksi->prepare(
    'SELECT
        p.id,
        p.nama_proyek,
        p.group_id,
        p.created_at,
        sg.nama_kelompok,
        gm.peran AS peran_pengguna
     FROM projects p
     INNER JOIN student_groups sg ON sg.id = p.group_id
     INNER JOIN group_members gm ON gm.group_id = p.group_id
     WHERE gm.user_id = ?
       AND (? = 0 OR p.group_id = ?)
     ORDER BY p.created_at DESC'
);

$stmt->execute([$user_id, $kelompok_id, $kelompok_id]);
$daftar_proyek = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| PROYEK YANG BOLEH DIKELOLA KETUA
|--------------------------------------------------------------------------
*/

$stmt = $koneksi->prepare(
    'SELECT
        p.id,
        p.nama_proyek,
        p.group_id,
        p.created_at,
        sg.nama_kelompok
     FROM projects p
     INNER JOIN student_groups sg ON sg.id = p.group_id
     INNER JOIN group_members gm ON gm.group_id = p.group_id
     WHERE gm.user_id = ?
       AND gm.peran = "ketua"
       AND (? = 0 OR p.group_id = ?)
     ORDER BY p.created_at DESC'
);

$stmt->execute([$user_id, $kelompok_id, $kelompok_id]);
$proyek_ketua = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| ANGGOTA UNTUK DROPDOWN
|--------------------------------------------------------------------------
*/

$anggota_per_proyek = [];

foreach ($proyek_ketua as $proyek) {
    $stmtAnggota = $koneksi->prepare(
        'SELECT u.id, u.nama_lengkap, gm.peran
         FROM group_members gm
         INNER JOIN users u ON u.id = gm.user_id
         WHERE gm.group_id = ?
         ORDER BY
            CASE WHEN gm.peran = "ketua" THEN 0 ELSE 1 END,
            u.nama_lengkap'
    );

    $stmtAnggota->execute([(int) $proyek['group_id']]);

    $anggota_per_proyek[(int) $proyek['id']] =
        $stmtAnggota->fetchAll(PDO::FETCH_ASSOC);
}

/*
|--------------------------------------------------------------------------
| DAFTAR TUGAS DAN STATUS PENGUMPULAN
|--------------------------------------------------------------------------
*/

$stmt = $koneksi->prepare(
    'SELECT
        t.id,
        t.project_id,
        t.judul_tugas,
        t.deskripsi,
        t.penanggung_jawab,
        t.prioritas,
        t.status,
        t.tenggat_waktu,
        t.created_at,
        p.nama_proyek,
        p.group_id,
        sg.nama_kelompok,
        pj.nama_lengkap AS nama_penanggung_jawab,
        pembuat.nama_lengkap AS nama_pembuat,
        ts.id AS submission_id,
        ts.user_id AS submission_user_id,
        ts.nama_file_asli,
        ts.nama_file_simpan,
        ts.ukuran_file,
        ts.keterangan AS keterangan_pengumpulan,
        ts.dikumpulkan_pada,
        gm.peran AS peran_pengguna
     FROM tasks t
     INNER JOIN projects p ON p.id = t.project_id
     INNER JOIN student_groups sg ON sg.id = p.group_id
     INNER JOIN group_members gm
        ON gm.group_id = p.group_id
        AND gm.user_id = ?
     LEFT JOIN users pj ON pj.id = t.penanggung_jawab
     LEFT JOIN users pembuat ON pembuat.id = t.dibuat_oleh
     LEFT JOIN task_submissions ts
        ON ts.task_id = t.id
        AND ts.user_id = t.penanggung_jawab
     WHERE (
        gm.peran = "ketua"
        OR t.penanggung_jawab = ?
     )
       AND (? = 0 OR p.group_id = ?)
     ORDER BY
        CASE WHEN t.tenggat_waktu IS NULL THEN 1 ELSE 0 END,
        t.tenggat_waktu ASC,
        t.created_at DESC'
);

$stmt->execute([$user_id, $user_id, $kelompok_id, $kelompok_id]);
$daftar_tugas = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| STATISTIK
|--------------------------------------------------------------------------
*/

$total_tugas = count($daftar_tugas);
$total_selesai = 0;
$total_pengumpulan = 0;
$total_belum_kumpul = 0;

foreach ($daftar_tugas as $tugas) {
    if ($tugas['status'] === 'selesai') {
        $total_selesai++;
    }

    if ($tugas['submission_id'] !== null) {
        $total_pengumpulan++;
    } else {
        $total_belum_kumpul++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Saya | TEAMTASK</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .ikon-menu {
            width: 22px;
            text-align: center;
            flex-shrink: 0
        }

        .nama-pengguna {
            font-size: 13px;
            color: var(--teks-redup)
        }

        .sapaan {
            color: var(--teks-redup);
            margin-bottom: 0
        }

        .tugas-statistik {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px
        }

        .tugas-statistik .stat-card {
            min-width: 0
        }

        .tugas-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 22px;
            align-items: start
        }

        .tugas-form-heading {
            padding-bottom: 18px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--garis)
        }

        .tugas-form-heading h2,
        .tugas-daftar-heading h2 {
            margin: 0 0 6px;
            font-size: 18px
        }

        .tugas-form-heading p,
        .tugas-daftar-heading p {
            margin: 0;
            color: var(--teks-redup);
            font-size: 13px;
            line-height: 1.6
        }

        .tugas-field {
            margin-bottom: 16px
        }

        .tugas-field label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600
        }

        .tugas-field input,
        .tugas-field select,
        .tugas-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 12px 13px;
            border: 1px solid var(--garis);
            border-radius: 9px;
            background: var(--latar, #fff);
            color: inherit;
            font: inherit;
            font-size: 14px
        }

        .tugas-field textarea {
            min-height: 95px;
            resize: vertical
        }

        .tugas-field input:focus,
        .tugas-field select:focus,
        .tugas-field textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px #3b82f620
        }

        .tugas-notifikasi {
            margin-bottom: 20px;
            padding: 14px 18px;
            border: 1px solid var(--garis);
            border-radius: 10px;
            font-size: 14px
        }

        .tugas-notifikasi.sukses {
            color: #15803d;
            background: #22c55e12;
            border-color: #22c55e55
        }

        .tugas-notifikasi.error {
            color: #dc2626;
            background: #ef444412;
            border-color: #ef444455
        }

        .tugas-daftar-card {
            padding: 0;
            overflow: hidden
        }

        .tugas-daftar-heading {
            padding: 22px 24px;
            border-bottom: 1px solid var(--garis)
        }

        .tugas-table-wrap {
            width: 100%;
            overflow-x: auto
        }

        .tugas-table-wrap table {
            width: 100%;
            border-collapse: collapse;
            text-align: left
        }

        .tugas-table-wrap th,
        .tugas-table-wrap td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--garis);
            vertical-align: top
        }

        .tugas-table-wrap th {
            color: var(--teks-redup);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .4px;
            white-space: nowrap
        }

        .tugas-table-wrap td {
            font-size: 13px
        }

        .tugas-table-wrap tbody tr:last-child td {
            border-bottom: none
        }

        .tugas-judul {
            min-width: 170px
        }

        .tugas-judul strong {
            display: block;
            color: var(--teks);
            font-size: 14px;
            margin-bottom: 5px
        }

        .tugas-judul span {
            display: block;
            color: var(--teks-redup);
            line-height: 1.5;
            overflow-wrap: anywhere
        }

        .tugas-meta {
            display: block;
            margin-top: 5px;
            color: var(--teks-redup);
            font-size: 12px;
            overflow-wrap: anywhere
        }

        .status-pengumpulan {
            display: inline-block;
            padding: 5px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap
        }

        .status-pengumpulan.sudah {
            color: #15803d;
            background: #22c55e18
        }

        .status-pengumpulan.belum {
            color: #b45309;
            background: #f59e0b18
        }

        .tugas-kosong {
            padding: 35px 20px;
            text-align: center;
            color: var(--teks-redup)
        }

        .tugas-kosong strong {
            display: block;
            color: var(--teks);
            margin-bottom: 7px
        }

        .tugas-info {
            padding: 13px 15px;
            background: #64748b0c;
            border: 1px solid var(--garis);
            border-radius: 9px;
            color: var(--teks-redup);
            font-size: 12px;
            line-height: 1.6;
            margin-bottom: 16px
        }

        .kelompok-kartu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
            align-items: stretch
        }

        .kelompok-kartu {
            border: 1px solid var(--garis);
            border-radius: 15px;
            padding: 20px;
            background: var(--kartu, #131e30);
            display: flex;
            flex-direction: column;
            gap: 16px;
            min-width: 0
        }

        .kelompok-kartu h2 {
            font-size: 17px;
            margin: 0;
            overflow-wrap: anywhere
        }

        .kelompok-kartu .peran {
            font-size: 12px;
            color: var(--teks-redup);
            margin-top: 5px
        }

        .kelompok-progres {
            display: flex;
            align-items: center;
            gap: 16px
        }

        .lingkaran-progres {
            --progres: 0%;
            width: 86px;
            height: 86px;
            flex: 0 0 86px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: conic-gradient(#3b82f6 var(--progres), #273449 0);
            position: relative
        }

        .lingkaran-progres::before {
            content: "";
            position: absolute;
            inset: 7px;
            border-radius: 50%;
            background: var(--kartu, #131e30)
        }

        .lingkaran-progres strong {
            position: relative;
            z-index: 1;
            font-size: 18px;
            color: var(--teks, #fff)
        }

        .kelompok-progres-info {
            font-size: 13px;
            color: var(--teks-redup);
            line-height: 1.6
        }

        .kelompok-kartu .btn {
            width: 100%;
            box-sizing: border-box;
            text-align: center;
            margin-top: auto
        }

        .tombol-kembali {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            color: var(--teks-redup);
            text-decoration: none;
            font-size: 13px
        }

        .tombol-kembali:hover {
            color: var(--teks)
        }

        .pengumpulan-form {
            min-width: 230px;
            max-width: 300px
        }

        .pengumpulan-form input[type=file] {
            width: 100%;
            max-width: 260px;
            font-size: 12px;
            margin: 8px 0
        }

        .pengumpulan-form textarea {
            width: 100%;
            box-sizing: border-box;
            min-height: 55px;
            padding: 8px;
            border: 1px solid var(--garis);
            border-radius: 7px;
            font: inherit;
            font-size: 12px;
            resize: vertical
        }

        .pengumpulan-form button,
        .tombol-unduh {
            display: inline-block;
            margin-top: 8px;
            padding: 8px 11px;
            border: 0;
            border-radius: 7px;
            background: #2563eb;
            color: white;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer
        }

        .tombol-unduh {
            background: #15803d
        }

        .tombol-hapus-tugas {
            display: inline-block;
            padding: 8px 10px;
            border: 0;
            border-radius: 7px;
            background: #dc2626;
            color: #fff;
            font-size: 12px;
            cursor: pointer
        }

        .tombol-hapus-tugas:hover {
            filter: brightness(.92)
        }

        .nama-berkas {
            display: block;
            max-width: 250px;
            overflow-wrap: anywhere;
            font-weight: 600
        }

        .ukuran-berkas {
            color: var(--teks-redup);
            font-size: 11px
        }

        .pengumpulan-form button:hover,
        .tombol-unduh:hover {
            filter: brightness(.95)
        }

        .kelompok-filter-tools {
            display: grid;
            grid-template-columns: minmax(220px, 1fr) minmax(190px, 240px);
            gap: 12px;
            margin: 0 0 12px;
        }

        .kelompok-search-wrap input,
        .kelompok-filter-tools select {
            width: 100%;
            min-height: 46px;
            box-sizing: border-box;
            padding: 11px 14px;
            border: 1px solid var(--garis);
            border-radius: 10px;
            background: var(--kartu, #151f30);
            color: inherit;
            font: inherit;
            font-size: 13px;
        }

        .kelompok-search-wrap input:focus,
        .kelompok-filter-tools select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px #3b82f620;
        }

        .kelompok-filter-info {
            margin: 0 0 14px;
            color: var(--teks-redup);
            font-size: 12px;
        }

        [hidden] {
            display: none !important;
        }

        /* Mengubah ikon kalender menjadi putih */
        input[type="datetime-local"]::-webkit-calendar-picker-indicator,
        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
            cursor: pointer;
        }

        @media(max-width:1050px) {
            .tugas-grid {
                grid-template-columns: 1fr
            }
        }

        @media(max-width:700px) {
            .tugas-statistik {
                grid-template-columns: 1fr;
                gap: 12px
            }

            .tugas-daftar-heading {
                padding: 18px
            }

            .kelompok-filter-tools {
                grid-template-columns: 1fr;
            }

            .tugas-table-wrap th,
            .tugas-table-wrap td {
                padding: 12px
            }

            .pengumpulan-form {
                min-width: 220px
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

                <a href="tugas.php" class="nav-link active">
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
                    <button type="button" class="sidebar-toggle" id="sidebarToggle"
                        aria-label="Tutup sidebar" aria-controls="sidebar"
                        aria-expanded="true" title="Buka atau tutup menu">☰</button>

                    <div class="topbar-title">TEAMTASK — Ruang Tugas Mahasiswa</div>
                </div>

                <div class="nama-pengguna">
                    Halo, <strong><?= e($nama) ?></strong>
                </div>
            </header>

            <div class="page-content">
                <section class="page-heading">
                    <div>
                        <h1><?= $kelompok_id > 0 ? 'Tugas Kelompok' : 'Tugas Saya' ?></h1>
                        <p class="sapaan"><?= $kelompok_id > 0 ? 'Kelola tugas dan pengumpulan pada kelompok yang dipilih.' : 'Pilih kelompok untuk melihat progres dan masuk ke halaman tugasnya.' ?></p>
                    </div>
                </section>

                <?php if ($pesan !== ''): ?>
                    <div class="tugas-notifikasi <?= e($jenis_pesan) ?>">
                        <?= e($pesan) ?>
                    </div>
                <?php endif; ?>

                <?php if ($kelompok_id === 0): ?>
                    <?php if (count($daftar_kelompok) > 0): ?>
                        <div class="kelompok-filter-tools">
                            <div class="kelompok-search-wrap">
                                <input
                                    type="search"
                                    id="cariNamaKelompok"
                                    placeholder="Cari nama kelompok..."
                                    aria-label="Cari berdasarkan nama kelompok">
                            </div>
                            <select id="filterProgresKelompok" aria-label="Filter progres kelompok">
                                <option value="semua">Semua Progres</option>
                                <option value="selesai">Progres 100%</option>
                                <option value="belum">Belum 100%</option>
                            </select>
                        </div>
                        <div class="kelompok-filter-info" id="jumlahKelompokHasil" aria-live="polite"></div>
                    <?php endif; ?>
                    <section class="kelompok-kartu-grid" id="daftarKartuKelompok">
                        <?php if (count($daftar_kelompok) > 0): ?>
                            <?php foreach ($daftar_kelompok as $kelompok): ?>
                                <?php
                                $totalKelompok = (int) $kelompok['total_tugas'];
                                $selesaiKelompok = (int) $kelompok['tugas_selesai'];
                                $progresKelompok = $totalKelompok > 0 ? (int) round(($selesaiKelompok / $totalKelompok) * 100) : 0;
                                ?>
                                <article
                                    class="kelompok-kartu"
                                    data-progres="<?= $progresKelompok === 100 ? 'selesai' : 'belum' ?>"
                                    data-search="<?= e($kelompok['nama_kelompok']) ?>">
                                    <div>
                                        <h2><?= e($kelompok['nama_kelompok']) ?></h2>
                                        <div class="peran"><?= $kelompok['peran'] === 'ketua' ? 'Ketua Kelompok' : 'Anggota Kelompok' ?></div>
                                    </div>
                                    <div class="kelompok-progres">
                                        <div class="lingkaran-progres" style="--progres:<?= $progresKelompok ?>%" role="img" aria-label="Progres kelompok <?= $progresKelompok ?> persen"><strong><?= $progresKelompok ?>%</strong></div>
                                        <div class="kelompok-progres-info"><strong><?= $selesaiKelompok ?> dari <?= $totalKelompok ?> tugas selesai</strong><br><?= $totalKelompok === 0 ? 'Belum ada tugas di kelompok ini.' : 'Progres penyelesaian tugas kelompok.' ?></div>
                                    </div>
                                    <a class="btn btn-primary" href="tugas.php?kelompok=<?= (int) $kelompok['id'] ?>">Masuk</a>
                                </article>
                            <?php endforeach; ?>
                            <div class="card tugas-kosong" id="kelompokTidakDitemukan" hidden>
                                <strong>Kelompok tidak ditemukan</strong>
                                <p>Tidak ada kelompok yang memiliki judul tugas sesuai pencarian atau filter progres.</p>
                            </div>
                        <?php else: ?>
                            <div class="card tugas-kosong"><strong>Lo belum tergabung dalam kelompok</strong>
                                <p>Buat kelompok baru atau gabung kelompok terlebih dahulu.</p><a href="kelompok.php" class="btn btn-primary">Buka Kelompok</a>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <a class="tombol-kembali" href="tugas.php">← Kembali ke daftar kelompok</a>
                    <section class="tugas-statistik">
                        <article class="stat-card">
                            <div class="stat-top">
                                <span class="stat-label">Tugas Terlihat</span>
                                <span class="stat-icon">☑</span>
                            </div>
                            <div class="stat-value"><?= $total_tugas ?></div>
                            <div class="stat-label">Sesuai akses kelompokmu</div>
                        </article>

                        <article class="stat-card">
                            <div class="stat-top">
                                <span class="stat-label">Tugas Selesai</span>
                                <span class="stat-icon">✓</span>
                            </div>
                            <div class="stat-value"><?= $total_selesai ?></div>
                            <div class="stat-label">Status pengerjaan selesai</div>
                        </article>

                        <article class="stat-card">
                            <div class="stat-top">
                                <span class="stat-label">Sudah Dikumpulkan</span>
                                <span class="stat-icon">⇧</span>
                            </div>
                            <div class="stat-value"><?= $total_pengumpulan ?></div>
                            <div class="stat-label">
                                <?= $total_belum_kumpul ?> tugas belum ada pengumpulan
                            </div>
                        </article>
                    </section>

                    <div class="tugas-grid">
                        <?php if (count($proyek_ketua) > 0): ?>
                            <section class="card">
                                <div class="tugas-form-heading">
                                    <h2>Bagikan Tugas</h2>
                                    <p>Pilih proyek, anggota penanggung jawab, dan tenggat tugas.</p>
                                </div>

                                <form action="tugas.php?kelompok=<?= $kelompok_id ?>" method="POST">
                                    <input type="hidden" name="aksi" value="buat_tugas">

                                    <div class="tugas-field">
                                        <label for="project_id">Proyek</label>
                                        <select id="project_id" name="project_id" required>
                                            <option value="">Pilih proyek</option>
                                            <?php foreach ($proyek_ketua as $proyek): ?>
                                                <option value="<?= (int) $proyek['id'] ?>">
                                                    <?= e($proyek['nama_proyek']) ?> — <?= e($proyek['nama_kelompok']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="tugas-field">
                                        <label for="judul_tugas">Nama Tugas</label>
                                        <input type="text" id="judul_tugas" name="judul_tugas"
                                            maxlength="150" required placeholder="Contoh: Membuat laporan">
                                    </div>

                                    <div class="tugas-field">
                                        <label for="deskripsi">Deskripsi</label>
                                        <textarea id="deskripsi" name="deskripsi"
                                            placeholder="Jelaskan hasil yang harus dikumpulkan..."></textarea>
                                    </div>

                                    <div class="tugas-field">
                                        <label for="penanggung_jawab">Tugaskan Kepada</label>
                                        <select id="penanggung_jawab" name="penanggung_jawab" required disabled>
                                            <option value="">Pilih proyek terlebih dahulu</option>
                                        </select>
                                    </div>

                                    <div class="tugas-field">
                                        <label for="prioritas">Prioritas</label>
                                        <select id="prioritas" name="prioritas" required>
                                            <option value="rendah">Rendah</option>
                                            <option value="sedang" selected>Sedang</option>
                                            <option value="tinggi">Tinggi</option>
                                        </select>
                                    </div>

                                    <div class="tugas-field">
                                        <label for="tenggat_waktu">Tenggat Waktu</label>
                                        <input type="datetime-local" id="tenggat_waktu" name="tenggat_waktu">
                                    </div>

                                    <div class="tugas-info">
                                        Anggota yang ditunjuk dapat mengumpulkan berkas dari daftar tugas.
                                        Ukuran maksimal 50 MB per berkas.
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        + Buat dan Bagikan Tugas
                                    </button>
                                </form>
                            </section>
                        <?php endif; ?>

                        <section class="card tugas-daftar-card">
                            <div class="tugas-daftar-heading">
                                <h2>Daftar Tugas</h2>
                                <p>Anggota mengumpulkan berkas. Ketua bisa melihat dan mengunduh hasil pengumpulan.</p>
                            </div>

                            <?php if (count($daftar_tugas) > 0): ?>
                                <div class="tugas-table-wrap">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Tugas</th>
                                                <th>Penanggung Jawab</th>
                                                <th>Tenggat</th>
                                                <th>Status</th>
                                                <th>Pengumpulan</th>
                                                <?php if (count($proyek_ketua) > 0): ?>
                                                    <th>Aksi</th>
                                                <?php endif; ?>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            <?php foreach ($daftar_tugas as $tugas): ?>
                                                <tr>
                                                    <td>
                                                        <div class="tugas-judul">
                                                            <strong><?= e($tugas['judul_tugas']) ?></strong>
                                                            <span>
                                                                <?= e($tugas['nama_proyek']) ?>
                                                                · <?= e($tugas['nama_kelompok']) ?>
                                                            </span>

                                                            <?php if (!empty($tugas['deskripsi'])): ?>
                                                                <span class="tugas-meta"><?= e($tugas['deskripsi']) ?></span>
                                                            <?php endif; ?>

                                                            <span class="tugas-meta">
                                                                Prioritas: <?= e(ucfirst($tugas['prioritas'])) ?>
                                                            </span>
                                                        </div>
                                                    </td>

                                                    <td><?= e($tugas['nama_penanggung_jawab'] ?? 'Belum ditentukan') ?></td>

                                                    <td>
                                                        <?= !empty($tugas['tenggat_waktu'])
                                                            ? e(date('d/m/Y H:i', strtotime($tugas['tenggat_waktu'])))
                                                            : 'Belum ditentukan' ?>
                                                    </td>

                                                    <td>
                                                        <?php if ((int) $tugas['penanggung_jawab'] === $user_id): ?>
                                                            <?php
                                                            $berkasStatusAda = $tugas['submission_id'] !== null;
                                                            $namaFileStatusAda = $berkasStatusAda
                                                                ? basename((string) ($tugas['nama_file_simpan'] ?? ''))
                                                                : '';
                                                            $fileStatusTersimpan = $namaFileStatusAda !== ''
                                                                && is_file(__DIR__ . '/../uploads/pengumpulan/' . $namaFileStatusAda);
                                                            ?>
                                                            <form method="POST" action="tugas.php?kelompok=<?= (int) $kelompok_id ?>">
                                                                <input type="hidden" name="aksi" value="ubah_status_tugas">
                                                                <input type="hidden" name="task_id" value="<?= (int) $tugas['id'] ?>">
                                                                <input type="hidden" name="kelompok_id" value="<?= (int) $kelompok_id ?>">
                                                                <select name="status_baru" aria-label="Ubah status tugas" onchange="this.form.submit()"
                                                                    <?= !$fileStatusTersimpan ? 'disabled' : '' ?>
                                                                    style="max-width:180px;padding:8px;border:1px solid var(--garis);border-radius:8px;background:var(--latar, #fff);color:inherit;font:inherit;font-size:12px">
                                                                    <option value="belum_dikerjakan" <?= $tugas['status'] === 'belum_dikerjakan' ? 'selected' : '' ?>>Belum Dikerjakan</option>
                                                                    <option value="dikerjakan" <?= $tugas['status'] === 'dikerjakan' ? 'selected' : '' ?>>Sedang Dikerjakan</option>
                                                                    <option value="selesai" <?= $tugas['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                                                </select>
                                                            </form>
                                                            <?php if (!$fileStatusTersimpan): ?>
                                                                <span class="tugas-meta">Upload berkas dulu untuk mengubah status.</span>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="status <?= e(kelasStatusTugas($tugas['status'])) ?>">
                                                                <?= e(labelStatusTugas($tugas['status'])) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>

                                                    <td>
                                                        <?php if ($tugas['submission_id'] !== null): ?>
                                                            <span class="status-pengumpulan sudah">Sudah dikumpulkan</span>

                                                            <span class="tugas-meta nama-berkas">
                                                                <?= e($tugas['nama_file_asli']) ?>
                                                            </span>

                                                            <span class="ukuran-berkas">
                                                                <?= number_format(((int) $tugas['ukuran_file']) / 1024 / 1024, 2) ?> MB
                                                            </span>

                                                            <span class="tugas-meta">
                                                                <?= e(date('d/m/Y H:i', strtotime($tugas['dikumpulkan_pada']))) ?>
                                                            </span>

                                                            <?php if (!empty($tugas['keterangan_pengumpulan'])): ?>
                                                                <span class="tugas-meta">
                                                                    Keterangan: <?= e($tugas['keterangan_pengumpulan']) ?>
                                                                </span>
                                                            <?php endif; ?>

                                                            <a class="tombol-unduh"
                                                                href="tugas.php?unduh=<?= (int) $tugas['submission_id'] ?>">
                                                                Unduh Berkas
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="status-pengumpulan belum">Belum dikumpulkan</span>
                                                        <?php endif; ?>

                                                        <?php if ((int) $tugas['penanggung_jawab'] === $user_id): ?>
                                                            <form class="pengumpulan-form"
                                                                action="tugas.php?kelompok=<?= $kelompok_id ?>"
                                                                method="POST"
                                                                enctype="multipart/form-data">

                                                                <input type="hidden" name="aksi" value="kumpulkan_tugas">
                                                                <input type="hidden" name="task_id" value="<?= (int) $tugas['id'] ?>">

                                                                <label for="berkas_<?= (int) $tugas['id'] ?>">
                                                                    <?= $tugas['submission_id'] !== null
                                                                        ? 'Ganti berkas / revisi'
                                                                        : 'Pilih berkas tugas' ?>
                                                                </label>

                                                                <input
                                                                    type="file"
                                                                    id="berkas_<?= (int) $tugas['id'] ?>"
                                                                    name="berkas"
                                                                    required
                                                                    accept="<?= e(implode(',', array_map(
                                                                                static fn($ext) => '.' . $ext,
                                                                                daftarEkstensiDiizinkan()
                                                                            ))) ?>">

                                                                <span class="tugas-meta">
                                                                    Format yang didukung, maksimal 50 MB.
                                                                </span>

                                                                <textarea
                                                                    name="keterangan"
                                                                    maxlength="2000"
                                                                    placeholder="Keterangan pengumpulan (opsional)"><?= e($tugas['keterangan_pengumpulan'] ?? '') ?></textarea>

                                                                <button type="submit">
                                                                    <?= $tugas['submission_id'] !== null
                                                                        ? 'Unggah Revisi'
                                                                        : 'Kumpulkan Tugas' ?>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </td>

                                                    <?php if (count($proyek_ketua) > 0): ?>
                                                        <td>
                                                            <?php if (($tugas['peran_pengguna'] ?? '') === 'ketua'): ?>
                                                                <form action="tugas.php?kelompok=<?= (int) $kelompok_id ?>" method="POST"
                                                                    onsubmit="return confirm('Yakin ingin menghapus tugas ini beserta semua data dan berkas pengumpulannya?');">
                                                                    <input type="hidden" name="aksi" value="hapus_tugas">
                                                                    <input type="hidden" name="task_id" value="<?= (int) $tugas['id'] ?>">
                                                                    <input type="hidden" name="kelompok_id" value="<?= (int) $kelompok_id ?>">
                                                                    <button type="submit" class="tombol-hapus-tugas">Hapus</button>
                                                                </form>
                                                            <?php else: ?>
                                                                —
                                                            <?php endif; ?>
                                                        </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="tugas-kosong" id="tugasTidakDitemukan" hidden>
                                    <strong>Tugas tidak ditemukan</strong>
                                    <p>Coba ubah kata pencarian atau pilihan filter status.</p>
                                </div>
                            <?php else: ?>
                                <div class="tugas-kosong">
                                    <strong>Belum ada tugas</strong>
                                    <p>Tugas yang kamu buat atau ditugaskan kepadamu akan muncul di sini.</p>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        (() => {
            const sidebar = document.getElementById('sidebar');
            const tombol = document.getElementById('sidebarToggle');
            const overlay = document.getElementById('sidebarOverlay');
            const layout = document.getElementById('appLayout');

            if (sidebar && tombol && overlay && layout) {
                const tampilanPonsel = () =>
                    window.matchMedia('(max-width: 700px)').matches;

                function aturSidebar(buka) {
                    sidebar.classList.toggle('closed', !buka);
                    layout.classList.toggle('sidebar-collapsed', !buka);

                    const overlayAktif = tampilanPonsel() && buka;

                    overlay.classList.toggle('active', overlayAktif);
                    document.body.classList.toggle('sidebar-open', overlayAktif);

                    tombol.setAttribute('aria-expanded', String(buka));
                    tombol.setAttribute('aria-label', buka ? 'Tutup sidebar' : 'Buka sidebar');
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
                    const sekarangPonsel = tampilanPonsel();

                    if (sekarangPonsel !== sebelumnyaPonsel) {
                        aturSidebar(!sekarangPonsel);
                        sebelumnyaPonsel = sekarangPonsel;
                    }
                });

                aturSidebar(!tampilanPonsel());
            }

            // Isi dropdown anggota berdasarkan proyek yang dipilih.
            const anggotaPerProyek = <?= json_encode(
                                            $anggota_per_proyek,
                                            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                                        ) ?>;

            const pilihProyek = document.getElementById('project_id');
            const pilihAnggota = document.getElementById('penanggung_jawab');

            if (pilihProyek && pilihAnggota) {
                function muatAnggota() {
                    const projectId = pilihProyek.value;
                    pilihAnggota.innerHTML = '';

                    const daftar = anggotaPerProyek[projectId] || [];

                    if (!projectId || daftar.length === 0) {
                        const opsi = document.createElement('option');
                        opsi.value = '';
                        opsi.textContent = projectId ?
                            'Anggota tidak ditemukan' :
                            'Pilih proyek terlebih dahulu';

                        pilihAnggota.appendChild(opsi);
                        pilihAnggota.disabled = true;
                        return;
                    }

                    const awal = document.createElement('option');
                    awal.value = '';
                    awal.textContent = 'Pilih anggota';
                    pilihAnggota.appendChild(awal);

                    daftar.forEach(anggota => {
                        const opsi = document.createElement('option');
                        opsi.value = anggota.id;
                        opsi.textContent = anggota.nama_lengkap +
                            (anggota.peran === 'ketua' ? ' (Ketua)' : '');

                        pilihAnggota.appendChild(opsi);
                    });

                    pilihAnggota.disabled = false;
                }

                pilihProyek.addEventListener('change', muatAnggota);
                muatAnggota();
            }

            // Pencarian judul tugas dan filter progres pada kartu kelompok.
            const cariNamaKelompok = document.getElementById('cariNamaKelompok');
            const filterProgresKelompok = document.getElementById('filterProgresKelompok');
            const kartuKelompok = Array.from(document.querySelectorAll('#daftarKartuKelompok .kelompok-kartu'));
            const kelompokTidakDitemukan = document.getElementById('kelompokTidakDitemukan');
            const jumlahKelompokHasil = document.getElementById('jumlahKelompokHasil');

            if (cariNamaKelompok && filterProgresKelompok) {
                function terapkanFilterKelompok() {
                    const kataKunci = cariNamaKelompok.value.trim().toLocaleLowerCase('id-ID');
                    const progresDipilih = filterProgresKelompok.value;
                    let jumlahTerlihat = 0;

                    kartuKelompok.forEach(kartu => {
                        const namaKelompok = (kartu.dataset.search || '').toLocaleLowerCase('id-ID');
                        const progres = kartu.dataset.progres || 'belum';
                        const cocokNamaKelompok = kataKunci === '' || namaKelompok.includes(kataKunci);
                        const cocokProgres = progresDipilih === 'semua' || progres === progresDipilih;
                        const tampilkan = cocokNamaKelompok && cocokProgres;

                        kartu.hidden = !tampilkan;
                        if (tampilkan) jumlahTerlihat++;
                    });

                    if (kelompokTidakDitemukan) {
                        kelompokTidakDitemukan.hidden = jumlahTerlihat !== 0;
                    }

                    if (jumlahKelompokHasil) {
                        jumlahKelompokHasil.textContent =
                            'Menampilkan ' + jumlahTerlihat + ' dari ' + kartuKelompok.length + ' kelompok';
                    }
                }

                cariNamaKelompok.addEventListener('input', terapkanFilterKelompok);
                filterProgresKelompok.addEventListener('change', terapkanFilterKelompok);
                terapkanFilterKelompok();
            }

            // Cegah pengguna mengirim berkas di atas 50 MB dari browser.
            // Pemeriksaan utama tetap dilakukan oleh PHP di server.
            document.querySelectorAll('input[type="file"][name="berkas"]').forEach(input => {
                input.addEventListener('change', () => {
                    if (input.files.length && input.files[0].size > 50 * 1024 * 1024) {
                        alert('Ukuran maksimal berkas adalah 50 MB.');
                        input.value = '';
                    }
                });
            });
        })();
    </script>
</body>

</html>