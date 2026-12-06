# PRD — TEAMTASK: Ruang Tugas Mahasiswa

## 1. Product Overview

### 1.1 Masalah yang Dipecahkan

Mahasiswa yang mengerjakan tugas kelompok biasanya membagi pekerjaan, deadline, dan progres lewat grup chat. Akibatnya:

| Masalah | Bukti dari riset |
|---|---|
| Pengingat manual menyita waktu | Narasumber menghabiskan 30-60 menit per hari untuk mengecek chat dan menanyakan progres; satu narasumber menyebut sekitar 3 hari hanya untuk koordinasi |
| Informasi tertimbun | Ada anggota yang lupa batas pengumpulan karena info deadline tertimbun chat lain |
| Tanggung jawab tidak jelas | Dua anggota mengerjakan bagian yang sama, atau bagian tertentu tidak dikerjakan siapa pun |
| Anggota pasif (free-rider) | Pekerjaan akhirnya diambil alih segelintir anggota aktif |
| Progres tidak transparan | Tidak ada indikator status tanpa bertanya satu per satu |

### 1.2 Rumusan Masalah

Mahasiswa kesulitan mengelola tugas kelompok karena pembagian pekerjaan, deadline, dan perkembangan tugas tersebar di berbagai media dan tidak terdokumentasi terstruktur.

### 1.3 Solusi

Web app terpusat tempat pengguna membuat kelompok, membagikan tugas dengan penanggung jawab dan tenggat, memperbarui status, serta mengumpulkan berkas.

**Proposisi nilai:** semua tugas kelompok di satu tempat, mudah dipantau seluruh anggota.

### 1.4 Target Persona

**mahasiswi (di samarkan)** — mahasiswi UNESA (Fakultas Ekonomi dan Bisnis) yang menjalankan proyek studi independen berkelompok.

| | |
|---|---|
| Kebutuhan | Dasbor progres yang mudah dipahami, status tugas per anggota, pengingat tugas, pembagian tugas transparan |
| Tujuan | Menyelesaikan tugas kelompok dengan pembagian kerja jelas; tahu progres tiap bagian tanpa mengecek satu per satu |
| Pain points | Pengingat manual berulang, progres anggota tidak terlihat jelas, anggota sulit dihubungi, beban tambahan saat harus mengambil alih pekerjaan |
| Perilaku saat ini | Menyamakan pemahaman di awal, membagi tugas ke tiap anggota, memakai Google Docs, mengecek dokumen dan grup chat untuk memantau progres |

> Persona dibangun dari pola kebutuhan hasil wawancara, bukan profil demografis lengkap.

**Pengguna utama:** Ketua kelompok (membuat kelompok, membagikan tugas, mengunduh hasil) dan Anggota (mengerjakan tugas dan mengumpulkan berkas).


### 1.5 Cakupan

**yang akan  diimplementasikan kedepannya (MVP):** registrasi dan login, kelompok dengan kode undangan, proyek, tugas dengan penanggung jawab, prioritas, dan tenggat, pengumpulan serta revisi berkas, dashboard progres, profil.

**perencanaan pengembangan selanjutnya diimplementasikan:**

- Komentar pada tugas (tabel `task_comments` sudah ada, belum ada kode maupun tampilan)
- Kalender tugas dan tampilan kanban
- Pengingat dan notifikasi otomatis (email/push)
- Edit tugas setelah dibuat (saat ini hanya buat, ubah status, dan hapus)
- Mengeluarkan anggota atau memindahkan peran Ketua
- Lupa kata sandi / reset lewat email
- Riwayat versi berkas revisi (berkas lama ditimpa)

---

## 2. User Flow Ringkas

1. **Autentikasi:** Landing → Daftar atau Masuk → Dashboard. Kredensial salah menampilkan "Email atau password salah." Setelah registrasi berhasil, pengguna diarahkan ke login dengan pesan sukses.
2. **Kelompok:** Buat kelompok (sistem membuat kode undangan 8 karakter, pembuat menjadi Ketua) atau gabung dengan kode (anggota baru berperan Anggota). Kode salah menampilkan "Kode undangan tidak ditemukan"; kode yang sudah dipakai pengguna menampilkan "Kamu sudah menjadi anggota kelompok tersebut."
3. **Proyek:** Anggota kelompok membuat proyek (kelompok, nama, deskripsi, tanggal mulai, tenggat, status). Status dipilih manual, bawaannya Perencanaan.
4. **Tugas:** Ketua memilih proyek, lalu penanggung jawab dari anggota kelompok itu, mengisi prioritas dan tenggat. Status awal Belum Dikerjakan.
5. **Pengerjaan:** Penanggung jawab mengubah status dan mengunggah berkas. Status Selesai ditolak bila berkas belum diunggah. Berkas bisa diganti (revisi) kapan saja; berkas lama dihapus dari server.
6. **Rekap:** Progres kelompok = tugas berstatus Selesai ÷ seluruh tugas kelompok × 100%. Ketua mengunduh berkas dari daftar tugas.

---

## 3. Feature Breakdown per Section Figma

| # | Section Figma | Fitur dan komponen | Aturan dan validasi | Hak akses |
|---|---|---|---|---|
| 01 | **Landing Page** | Hero, ringkasan fitur utama, cara kerja, tombol Masuk dan Mulai Sekarang | Ilustrasi di hero bukan data nyata | Publik |
| 02 | **Login** | Input email dan kata sandi, tombol "Masuk ke TEAMTASK", tautan Daftar Sekarang |Pesan error bila kredensial salah; sesi dibuat saat berhasil | Publik |
| 03 | **Registrasi** | Nama lengkap, NIM (opsional), email, kata sandi, konfirmasi | Kata sandi min. 8 karakter dan cocok dengan konfirmasi; email dan NIM harus unik; kata sandi di-hash `PASSWORD_DEFAULT` | Publik |
| 04 | **Dashboard** | 4 kartu (Kelompok Saya, Total Tugas Saya, Sedang Dikerjakan, Tugas Selesai), Progres Kelompok (satu kartu lingkaran persen per kelompok), Progres Tugas Saya (bar), Tugas Terbaru Saya , tombol + Buat Kelompok | Angka dihitung dari data nyata; state kosong ditampilkan | Semua pengguna login |
| 05 | **Kelompok Saya** | Form Buat Kelompok (nama wajib, deskripsi opsional), form Gabung (kode undangan), Daftar Kelompok (peran, kode + Salin Kode, jumlah anggota, progres, daftar anggota), Bubarkan Kelompok | Tombol nonaktif bila input kosong; Bubarkan hanya untuk Ketua dengan dialog konfirmasi | Semua; bubarkan: Ketua |
| 06 | **Manajemen Proyek** | 3 kartu ringkasan (Total Proyek, Sedang Dikerjakan, Proyek Selesai), form Buat/Edit Proyek, Daftar Proyek dengan Edit dan Hapus, notifikasi berhasil | Wajib: kelompok dan nama; kelompok harus yang diikuti pengguna; tenggat tidak boleh sebelum tanggal mulai; hapus meminta konfirmasi. **Tidak ada pemeriksaan peran** (lihat bagian 6) | Semua anggota kelompok |
| 07 | **Tugas Saya: Pilih Kelompok** | Kartu kelompok dengan peran (Ketua/Anggota), progres, tombol Masuk | Hanya kelompok yang diikuti | Semua |
| 08 | **Tugas Kelompok** | 3 kartu (Tugas Terlihat, Tugas Selesai, Sudah Dikumpulkan), form Bagikan Tugas (proyek, nama, deskripsi, tugaskan kepada, prioritas Rendah/Sedang/Tinggi, tenggat), Daftar Tugas dengan dropdown status, pengumpulan, dan Hapus | Dropdown anggota terisi setelah proyek dipilih; penanggung jawab harus anggota kelompok proyek itu; status awal Belum Dikerjakan; form dan tombol Hapus hanya muncul untuk Ketua | Bagikan dan hapus: Ketua; ubah status: penanggung jawab |
| 09 | **Pengumpulan Tugas** | Pilih berkas, keterangan opsional, "Ganti berkas / revisi", "Unggah Revisi", tombol unduh | Maks. 50 MB; lebih dari 90 ekstensi didukung (dokumen, spreadsheet, presentasi, gambar, arsip, kode, audio, video, desain); MIME dicocokkan dengan ekstensi; nama berkas diacak; unduh lewat PHP dengan pemeriksaan akses | Unggah: penanggung jawab; unduh: penanggung jawab dan Ketua |
| 10 | **Profil Saya** | Foto profil, Informasi Akun (nama, email, dapat diubah), Ubah Kata Sandi, Keluar Akun | Foto JPG/PNG/WEBP maks. 2 MB; email tidak boleh dipakai akun lain; kata sandi lama harus benar, baru min. 8 karakter; keluar meminta konfirmasi | Semua |

.

### 3.1 Matriks Hak Akses

| Aksi | Publik | Anggota | Ketua |
|---|:-:|:-:|:-:|
| Daftar dan masuk | ✓ | | |
| Buat kelompok atau gabung dengan kode | | ✓ | ✓ |
| Lihat kode undangan dan daftar anggota | | ✓ | ✓ |
| Keluar dari kelompok | | ✓ | (membubarkan kelompok) |
| Buat, ubah, hapus proyek | | ✓ | ✓ |
| Buat tugas dan pilih penanggung jawab | | | ✓ |
| Hapus tugas (beserta berkas) | | | ✓ |
| Lihat daftar tugas | | tugas miliknya | semua tugas kelompok |
| Ubah status tugas | | jika penanggung jawab | jika penanggung jawab |
| Unggah atau ganti berkas | | jika penanggung jawab | jika penanggung jawab |
| Unduh berkas pengumpulan | | berkas miliknya | semua berkas kelompok |
| Ubah profil dan kata sandi | | ✓ | ✓ |

Ketua juga dapat ditunjuk sebagai penanggung jawab. Peran ditentukan per kelompok: satu pengguna bisa menjadi Ketua di satu kelompok dan Anggota di kelompok lain.

### 3.2 Status

| Objek | Nilai di database | Label tampilan |
|---|---|---|
| Tugas | `belum_dikerjakan` → `dikerjakan` → `selesai` | Belum Dikerjakan, Sedang Dikerjakan, Selesai |
| Proyek | `perencanaan`, `berjalan`, `selesai` (dipilih manual) | Perencanaan, Sedang Berjalan, Selesai |
| Prioritas | `rendah`, `sedang` (bawaan), `tinggi` | Rendah, Sedang, Tinggi |

Penanggung jawab dapat memindahkan status ke arah mana pun, kecuali **Selesai** yang mensyaratkan berkas sudah terunggah. Mengganti berkas tidak mengubah status.

### 3.3 Model Data

Database `taskmate_db`, 8 tabel, semuanya InnoDB dengan foreign key.

| Tabel | Isi utama | Relasi dan aturan hapus |
|---|---|---|
| `users` | nama_lengkap, email (unik), password (hash), nim (unik, opsional), foto_profil | Induk bagi semua tabel lain |
| `student_groups` | nama_kelompok, kode_undangan (unik), deskripsi, dibuat_oleh | Dibuat oleh `users`; dihapus → keanggotaan dan proyek ikut terhapus |
| `group_members` | group_id, user_id, peran (`ketua`/`anggota`) | Unik per (kelompok, pengguna); cascade dari kelompok dan pengguna |
| `projects` | group_id, nama_proyek, deskripsi, tanggal_mulai, tenggat_waktu, status, dibuat_oleh | Cascade dari kelompok; tugas ikut terhapus bila proyek dihapus |
| `tasks` | project_id, judul_tugas, deskripsi, penanggung_jawab, dibuat_oleh, prioritas, status, tenggat_waktu | Cascade dari proyek; penanggung jawab menjadi NULL bila akun dihapus |
| `task_submissions` | task_id, user_id, nama_file_asli, nama_file_simpan, jenis_file, ukuran_file, keterangan, waktu | Satu baris aktif per tugas per pengguna (revisi menimpa) |
| `task_comments` | task_id, user_id, komentar | **Belum dipakai kode** |
| `task_files` | task_id, user_id, nama_file_asli, nama_file_simpan, lokasi_file | **Belum dipakai kode** |



---

## 4. Design Tokens 

Diambil dari tampilan high-fidelity. Verifikasi nilai pastinya langsung di Figma sebelum coding.

|Token |	Nilai (perkiraan) |	Pemakaian |
|---|---|---|
Latar utama |	Navy gelap (sekitar #0B1220) |	Background halaman
Permukaan kartu |	Navy lebih terang (sekitar #111A2B) |	Kartu, sidebar
Aksen utama |	Biru (sekitar #2563EB) |	Tombol utama, menu aktif, progres
Aksen merek	| Kuning (sekitar #F5C518)	| Kata "TASK" pada logo, indikator menu aktif
Teks |	Putih dan abu terang |	Judul dan teks sekunder
Tipografi |	Sans-serif modern (tampak seperti Inter) |	Seluruh UI
Bentuk |	Sudut membulat, border tipis |	Kartu, input, tombol
Mode |	Dark mode (pada prototype) |	Seluruh aplikasi



---

## 5. Tech Stack (sebagaimana diimplementasikan)

| Lapisan | Pilihan | Catatan |
|---|---|---|
| Backend | PHP 8 native (butuh ≥ 8.0 karena `match`; diuji di PHP 8.3), tanpa framework | Sesi lewat `$_SESSION`; pesan sukses lewat flash session atau parameter URL |
| Database | MySQL 8.0 lewat PDO (`ERRMODE_EXCEPTION`, emulate prepares nonaktif) | Konfigurasi di `konfigurasi/koneksi.php`: localhost, root, tanpa kata sandi |
| Frontend | HTML, CSS kustom (`style.css` + blok `<style>` per halaman), JavaScript vanilla | **Tidak memakai Tailwind**; JS untuk sidebar, salin kode, dropdown anggota dinamis, dan dialog konfirmasi |
| Server | Apache (mis. XAMPP) | `.htaccess` di folder unggahan menolak eksekusi skrip |
| Versi kode | Git + GitHub, branch per fitur, merge lewat Pull Request | Sesuai SOP |


## 7. Rencana Lanjutan

- implementasi halaman dari desain Figma sesuai tabel bagian 3
- Pasca-MVP: pengingat tenggat, komentar tugas, kalender, login menggunakan email.
