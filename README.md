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

| No | Nama | Universitas | Peran di Modul 6 |
|----|------|-------------|------------------|
| 1 | Moch Iqbal Dwi Ardiansyah | Politeknik Elektronika Negeri Surabaya | _(isi: mis. Repo Maintainer)_ |
| 2 | Zaky Daffa Fiddien | Universitas Bina Sarana Informatika | _(isi: mis. PRD: Scope & User Flow)_ |
| 3 | Muhamad Adlis Fachril Husaini | Universitas Buana Perjuangan Karawang | _(isi: mis. PRD: Tech & Components)_ |
| 4 | Muhamad Andriyansa Ihram | Universitas Bina Sarana Informatika | _(isi: mis. README & PR Reviewer)_ |
| 5 | Muhamad Arifin | Universitas Bina Sarana Informatika | _(isi: mis. PR Reviewer / PRD pendukung)_ |

## Desain (Figma)

- Wireframe : https://www.figma.com/design/YZMXUzNk1WMfDcqVzlE9ly/Untitled?node-id=0-1&t=qyOm7PGouIDLaUoN-1
- Prototype: [_(tempel tautan Figma high-fidelity di sini)_](https://www.figma.com/proto/YZMXUzNk1WMfDcqVzlE9ly/vinix7?node-id=79-2&p=f&t=01sVM04yFvemuquH-1&scaling=min-zoom&content-scaling=fixed&page-id=76%3A2&starting-point-node-id=79%3A2)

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



## Teknologi

| Lapisan | Yang dipakai |
|---|---|
| Backend | PHP 8 native (memakai `match`, jadi minimal PHP 8.0), PDO dengan prepared statements |
| Database | MySQL 8 (utf8mb4), nama database `taskmate_db` |
| Frontend | HTML, CSS buatan sendiri (`assets/css/style.css` dan CSS per halaman), JavaScript vanilla |
| Server lokal | Apache + MySQL (mis. XAMPP), ekstensi PHP `pdo_mysql` dan `fileinfo` aktif |


# Cara Berkontribusi
1.git clone repositori ini.
2.Buat branch dari main, contoh docs/prd-scope atau feat/login-page.
3.Commit dengan pesan yang jelas (lihat panduan Git).
4.Push branch, buka Pull Request, minta review minimal 1 rekan.
5.Merge ke main setelah disetujui. Jangan push langsung ke main.