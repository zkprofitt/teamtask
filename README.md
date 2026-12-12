# TEAMTASK — Ruang Tugas Mahasiswa

Website manajemen tugas kelompok untuk mahasiswa: buat kelompok, bagi tugas ke anggota lengkap dengan penanggung jawab dan tenggat, pantau progres, dan kumpulkan berkas di satu tempat, tidak lagi tertimbun di grup chat.

> Proyek Capstone **Kelompok 3 — Web Dev & UI/UX**

## Latar Belakang Singkat

Hasil wawancara 5 mahasiswa menunjukkan masalah yang berulang saat kerja kelompok:

- Pengingat manual menyita waktu (sekitar 30-60 menit per hari).
- Informasi deadline tertimbun di grup chat.
- Pembagian tugas tidak tercatat sehingga ada pekerjaan ganda atau terlewat.
- Progres anggota sulit dipantau tanpa bertanya satu per satu.

TEAMTASK menjawabnya dengan satu platform terpusat. Detail lengkap ada di [PRD.md](./PRD.md).

## Tim

| No | Nama | Universitas | Peran |
|----|------|-------------|------------------|
| 1 | Moch Iqbal Dwi Ardiansyah | Politeknik Elektronika Negeri Surabaya | frontend specialist |
| 2 | Zaky Daffa Fiddien | Universitas Bina Sarana Informatika |QA & Technical Writer |
| 3 | Muhamad Adlis Fachril Husaini | Universitas Buana Perjuangan Karawang | frontend specialist |
| 4 | Muhamad Andriyansa Ihram | Universitas Bina Sarana Informatika |  backend & devOps |
| 5 | Muhamad Arifin | Universitas Bina Sarana Informatika | database |

## Desain (Figma)

- Wireframe : https://www.figma.com/design/YZMXUzNk1WMfDcqVzlE9ly/Untitled?node-id=0-1&t=qyOm7PGouIDLaUoN-1
- Prototype:https://www.figma.com/proto/YZMXUzNk1WMfDcqVzlE9ly/vinix7?node-id=79-2&p=f&t=01sVM04yFvemuquH-1&scaling=min-zoom&content-scaling=fixed&page-id=76%3A2&starting-point-node-id=79%3A2

## Fitur Utama

1.Registrasi dan login
2.Buat kelompok / gabung dengan kode undangan
3.Buat proyek dan bagikan tugas ke anggota
4.Penanggung jawab, prioritas, dan tenggat waktu
5.Update status tugas dan pengumpulan berkas
6.Dashboard progres kelompok dan pribadi
7.Profil pengguna (info akun, foto, kata sandi)

### Hak Akses Singkat

- **Anggota** hanya melihat tugas yang ditugaskan kepadanya, dan hanya penanggung jawab yang bisa mengumpulkan berkas serta mengubah status tugasnya.
- **Ketua** melihat semua tugas di kelompoknya, membuat dan menghapus tugas, serta mengunduh berkas pengumpulan.
- Status tugas **Selesai** hanya bisa dipilih jika berkas sudah diunggah.


## Uji Coba untuk Mentor

Mentor dapat mencoba aplikasi langsung di **https://teamtask.freedev.app/** tanpa instalasi apa pun.


### Halaman dan fitur yang dapat dicoba

| Halaman | Alamat | Yang dapat dicoba |
|---|---|---|
| Landing | `/` | Ringkasan fitur dan cara kerja; tombol Masuk dan Mulai Sekarang |
| Registrasi | `/halaman/registrasi.php` | Membuat akun (nama, NIM opsional, email, kata sandi) |
| Login | `/halaman/login.php` | Masuk dengan email dan kata sandi |
| Dashboard | `/halaman/dashboard.php` | 4 kartu ringkasan, progres tiap kelompok, progres tugas pribadi, 8 tugas terdekat |
| Kelompok | `/halaman/kelompok.php` | Membuat kelompok, bergabung dengan kode undangan, menyalin kode, melihat anggota, keluar dari kelompok, membubarkan kelompok (Ketua), memfilter/mencari kelompok menggunakan search bar |
| Proyek | `/halaman/proyek.php` | Membuat, mengubah, dan menghapus proyek beserta tanggal mulai, tenggat, dan status, memfilter/mencari kelompok  |
| Tugas Saya | `/halaman/tugas.php` | Memilih kelompok, membagikan tugas (Ketua), mengubah status, mengunggah dan mengganti berkas, mengunduh berkas, menghapus tugas (Ketua), mencari/memfilter tugas saya  |
| Profil | `/halaman/profil.php` | Mengubah nama dan email, mengubah kata sandi, mengunggah foto profil, keluar akun |

### Interaksi di sisi tampilan (UX STATE)

- Sidebar yang dapat dibuka dan ditutup (menjadi overlay di layar ponsel).
- Dropdown **Tugaskan kepada** terisi otomatis setelah proyek dipilih.
- Tombol **Salin Kode** untuk kode undangan kelompok tulisan pada button nya berubah menjadi **disalin**.
- Dialog konfirmasi (pop up) sebelum menghapus, keluar dari kelompok, membubarkan kelompok, dan keluar akun.
- loading state ketika sedang login

### Skenario validasi yang bisa dicoba

| Form | Cara mencoba | Hasil yang diharapkan |
|---|---|---|
| Login | Isi email atau kata sandi yang salah | Pesan "Email atau password salah." |
| Registrasi | Kata sandi kurang dari 8 karakter, konfirmasi tidak cocok, atau email/NIM yang sudah terdaftar | Pendaftaran ditolak dengan pesan error |
| Gabung kelompok | Masukkan kode yang salah | Pesan "Kode undangan tidak ditemukan" |
| Gabung kelompok | Masukkan kode kelompok yang sudah Anda ikuti | Pesan "Kamu sudah menjadi anggota kelompok tersebut." |
| Buat proyek | Isi tenggat lebih awal dari tanggal mulai | Proyek ditolak |
| Ubah status tugas | Pilih **Selesai** sebelum mengunggah berkas | Perubahan ditolak |
| Unggah berkas | Pilih berkas lebih dari 50 MB atau format yang tidak didukung | Unggahan ditolak |
| Profil | Foto selain JPG/PNG/WEBP atau lebih dari 2 MB; kata sandi lama salah; kata sandi baru kurang dari 8 karakter | Perubahan ditolak dengan pesan error |

### Menguji perbedaan peran

Masuk bergantian sebagai Ketua dan Anggota (gunakan dua browser, atau satu jendela biasa dan satu incognito), lalu bandingkan:

1. Hanya **Ketua** yang melihat form **Bagikan Tugas** dan tombol **Hapus** tugas; hanya Ketua yang melihat tombol **Bubarkan Kelompok**.
2. **Anggota** hanya melihat tugas yang ditugaskan kepadanya, dan hanya penanggung jawab yang dapat mengunggah berkas serta mengubah status tugas itu.
3. **Ketua** dapat mengunduh berkas pengumpulan semua anggota.

Alur lengkap dari nol ada di bagian [Mencoba alur utama](#mencoba-alur-utama).



## Teknologi

| Lapisan | Yang dipakai |
|---|---|
| Backend | PHP 8 native (memakai `match`, jadi minimal PHP 8.0), PDO dengan prepared statements |
| Database | MySQL 8 (utf8mb4), nama database `taskmate_db` |
| Frontend | HTML, CSS buatan sendiri (`assets/css/style.css` dan CSS per halaman), JavaScript vanilla |
| Server lokal | Apache + MySQL (mis. laragon), ekstensi PHP `pdo_mysql` dan `fileinfo` aktif |



## Sumber Data dan Layanan Form

| Aspek | Yang dipakai |
|---|---|
| Sumber data | Database MySQL `taskmate_db` (8 tabel), diakses lewat PDO dengan prepared statements |
| Pemrosesan form | Form HTML dikirim dengan metode POST ke skrip PHP pada halaman yang sama; validasi dilakukan di sisi server, lalu data disimpan ke MySQL |
| Layanan pihak ketiga | Tidak ada (tanpa Formspree, MockAPI, atau layanan email) |
| Berkas unggahan | Disimpan di folder `uploads/` pada server, di luar Git; diunduh lewat PHP dengan pemeriksaan hak akses |
| Kata sandi | Disimpan dalam bentuk hash (`password_hash`) |

## Menjalankan di Lokal

Aplikasi ini PHP + MySQL, jadi tidak bisa dibuka dengan klik dua kali pada `index.php`. Ia harus berjalan lewat server (Apache atau server bawaan PHP) dan butuh database.

### Prasyarat

| Kebutuhan | Versi atau catatan |
|---|---|
| PHP | 8.0 atau lebih baru (memakai `match`); tim menguji di 8.3 |
| MySQL | 8.0 (versi yang dipakai tim) |
| Ekstensi PHP | `pdo_mysql` dan `fileinfo` (aktif bawaan di laragon) |
| Web server | Apache, misalnya lewat [laragon](https://www.apachefriends.org/) |
| Lainnya | Git dan browser |

### Langkah-langkah (laragon)

**1. Ambil kode**

```bash
git clone https://github.com/<username>/teamtask.git
cd teamtask
```

**2. Salin aplikasi ke folder web server**

Salin **isi** folder  ke `www/teamtask/`, sehingga `index.php` berada langsung di `www/teamtask/index.php`.

- Windows: `C:\laragon\www\teamtask\`
- Linux: `/opt/lampp/www/teamtask/` atau `/var/www/html/teamtask/`

**3. Nyalakan Laragon**

Buka laragon Control Panel, lalu klik **Start All** pada Apache dan MySQL sampai terdapat keterangan bahwa apache dan mysql sudah berjalan.

**4. Import database**

1. Buka `http://localhost/phpmyadmin`.
2. Klik tab **Import**, pilih file `database/schema.sql` dari repositori, lalu klik **Import**.
3. Database `taskmate_db` beserta 8 tabelnya terbentuk otomatis (file ini sudah berisi `CREATE DATABASE`, jadi tidak perlu membuat database dulu).



**5. Cek konfigurasi database**

Buka `konfigurasi/koneksi.php`. Nilai bawaannya cocok dengan laragon:

| Pengaturan | Nilai bawaan |
|---|---|
| Host | `localhost` |
| Nama database | `taskmate_db` |
| Username | `root` |
| Password | kosong |

Jika MySQL Anda memakai kata sandi, isi `$password`. Jika MySQL berjalan di port selain 3306 (mis. 3307), ubah baris DSN menjadi `mysql:host=$host;port=3307;dbname=$nama_database;charset=utf8mb4`.

**6. Buka aplikasi**

Kunjungi **http://localhost/teamtask/...**. Landing page tampil, lalu klik **Mulai Sekarang** untuk mendaftar. Setelah itu masuk dengan akun tersebut dan Anda diarahkan ke Dashboard.

**7. Naikkan batas unggah berkas (disarankan)**

Aplikasi menerima berkas sampai 50 MB, tetapi bawaan PHP hanya 2 MB. Di laragon: **Config pada baris Apache → PHP (php.ini)**, ubah nilai berikut, simpan, lalu restart Apache.

```ini
upload_max_filesize = 64M
post_max_size = 64M
```


### Mencoba alur utama

Karena database kosong, ikuti skenario ini untuk memastikan semuanya berjalan. Pakai dua browser, atau satu browser biasa dan satu jendela incognito, supaya bisa login sebagai dua pengguna.

1. **Pengguna A** mendaftar, login, lalu membuka menu **Kelompok** dan membuat kelompok. A otomatis menjadi Ketua. Salin kode undangannya.
2. **Pengguna B** mendaftar, login, lalu di menu **Kelompok** memasukkan kode undangan tersebut.
3. **A** membuka menu **Proyek** dan membuat proyek untuk kelompok itu.
4. **A** membuka **Tugas Saya**, masuk ke kelompok, lalu membagikan tugas kepada B.
5. **B** masuk ke menu **Tugas Saya**, mengunggah berkas, lalu mengubah status tugas menjadi Selesai. Status Selesai ditolak bila berkas belum diunggah.
6. **A** mengunduh berkas dari daftar tugas, lalu mengecek progres di **Dashboard**.

Folder `uploads/pengumpulan/` dan `uploads/foto_profil/` dibuat otomatis saat unggahan pertama. Di Linux, pastikan folder aplikasi bisa ditulis oleh pengguna web server.

### Masalah yang sering muncul

| Gejala | Penyebab dan solusi |
|---|---|
| "Koneksi database gagal. Periksa konfigurasi database." | MySQL belum menyala, database belum diimpor, atau username/password/port di `koneksi.php` tidak cocok. Nyalakan MySQL, impor `schema.sql`, lalu cek kembali langkah 5 |
| `could not find driver` | Aktifkan `extension=pdo_mysql` di `php.ini`, lalu restart Apache |
| `Class "finfo" not found` atau unggah berkas gagal | Aktifkan `extension=fileinfo` di `php.ini`, lalu restart Apache |
| Halaman kosong atau error 500 | Lihat log Apache (`laragon/apache/logs/error.log`) untuk pesan aslinya |
| Tampilan tidak bergaya (tanpa CSS) | Buka lewat `http://localhost/teamtask/`, bukan lewat `file://`; pastikan folder `assets/` ikut tersalin |
| Unggah berkas ditolak "melebihi batas" | Naikkan `upload_max_filesize` dan `post_max_size` (langkah 7) |
| Port 80 atau 3306 bentrok | Hentikan layanan lain yang memakai port itu, atau ganti port di laragon dan sesuaikan URL serta `koneksi.php` |

## Basis Data

Delapan tabel: `users`, `student_groups`, `group_members`, `projects`, `tasks`, `task_submissions`, `task_comments`, `task_files`.

`task_comments` dan `task_files` sudah ada di skema tetapi **belum dipakai** oleh kode (fitur komentar belum dibuat; pengumpulan memakai `task_submissions`).


# Cara Berkontribusi
1. git clone repositori ini.
2. Buat branch dari main, contoh docs/prd-scope atau feat/login-page.
3. Commit dengan pesan yang jelas (lihat panduan Git).
4. Push branch, buka Pull Request, minta review minimal 1 rekan.
5. Merge ke main setelah disetujui. Jangan push langsung ke main.



