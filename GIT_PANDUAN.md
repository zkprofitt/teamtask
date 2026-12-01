# Panduan Git Tim — TEAMTASK (Modul 6)

Letakkan file ini di `docs/GIT_PANDUAN.md` pada repositori.

## Pembagian Tugas yang Disarankan

Setiap anggota **wajib punya minimal 1 branch, 1 commit, dan 1 Pull Request** agar nilai Git & PR Workflow (40%) aman.

| Anggota | Peran | Pekerjaan |
|---|---|---|---|
| Moch Iqbal Dwi Ardiansyah | README & PR Reviewer |  `README.md` (tim, peran, tautan Figma) |
| Muhamad Adlis Fachril Husaini | PRD: Scope & User Flow |  PRD bagian 1 dan 2 |
| Muhamad Andriyansa Ihram | PRD: Tech & Components | PRD bagian 3, 4, dan 5 |
| Zaky Daffa Fiddien | Repo Maintainer | Struktur folder, `.gitignore`, folder `docs/` |
| Muhamad Arifin | PRD pendukung / Reviewer |  PRD bagian rencana lanjutan |

Aturan review: setiap PR di-review **orang lain**, bukan pembuatnya sendiri.

---

## A. Setup Awal (Repo Maintainer saja)

1. Buat repositori kosong di GitHub, misalnya `teamtask`. Boleh tambahkan README kosong agar `main` langsung ada.
2. Undang semua anggota: **Settings → Collaborators → Add people**.
3. (Disarankan) Lindungi `main`: **Settings → Branches → Add rule** untuk `main`, centang *Require a pull request before merging* dan *Require approvals (1)*.
4. Di komputer sendiri:

```bash
git clone https://github.com/<username>/teamtask.git
cd teamtask
git checkout -b chore/repo-setup
mkdir docs docs/assets src
# salin README.md, PRD.md, .gitignore ke root; GIT_PANDUAN.md ke docs/
git add .
git commit -m "chore: setup struktur folder dan .gitignore"
git push -u origin chore/repo-setup
```

5. Buka Pull Request di GitHub, minta review, lalu merge.

## B. Setup Awal Anggota Lain

Setelah menerima undangan:

```bash
git config --global user.name "Nama Lengkap Anda"
git config --global user.email "email-github-anda@contoh.com"

git clone https://github.com/<username>/teamtask.git
cd teamtask
```

Pastikan email sama dengan email akun GitHub, supaya commit tercatat atas nama Anda.

## C. Alur Kerja Harian (semua anggota)

```bash
# 1. Selalu mulai dari main yang terbaru
git checkout main
git pull origin main

# 2. Buat branch sesuai tugas
git checkout -b docs/prd-scope

# 3. Edit file, lalu cek perubahan
git status
git diff

# 4. Simpan perubahan
git add PRD.md
git commit -m "docs: tambah product overview dan persona di PRD"

# 5. Kirim branch ke GitHub
git push -u origin docs/prd-scope
```

6. Di GitHub klik **Compare & pull request**, isi judul dan deskripsi, lalu pilih reviewer.

## D. Review Pull Request

Reviewer membuka tab **Files changed**, lalu:

- Klik `+` di samping baris untuk memberi komentar spesifik.
- Klik **Review changes**, pilih **Approve** atau **Request changes**, tulis komentar singkat.

Pembuat PR memperbaiki sesuai komentar:

```bash
# edit file, lalu
git add PRD.md
git commit -m "docs: perbaiki tabel feature breakdown sesuai review"
git push
```

Setelah di-approve, klik **Merge pull request**, lalu hapus branch-nya.

## E. Sinkronisasi Setelah Merge

```bash
git checkout main
git pull origin main
git branch -d docs/prd-scope
```

## F. Jika Terjadi Konflik

Konflik muncul bila dua orang mengedit baris yang sama (sering terjadi di `PRD.md`).

```bash
git checkout docs/prd-scope
git pull origin main        # git akan menandai file yang konflik
```

Buka file konflik, cari tanda `<<<<<<<`, `=======`, `>>>>>>>`, pilih isi yang benar, hapus semua tanda, lalu:

```bash
git add PRD.md
git commit -m "docs: selesaikan konflik merge dengan main"
git push
```

Tips: bagi PRD per bagian (satu orang satu bagian) supaya konflik minim.

---

## Konvensi Pesan Commit

Format: `tipe: deskripsi singkat dalam bahasa Indonesia`

| Tipe | Pakai untuk |
|---|---|
| `docs` | PRD, README, panduan |
| `chore` | Setup repo, `.gitignore`, struktur folder |
| `feat` | Fitur baru (mulai Modul 7) |
| `fix` | Perbaikan |

Contoh baik: `docs: tambah tabel feature breakdown 10 layar Figma`
Contoh buruk: `update`, `fix`, `asdf`

## Konvensi Nama Branch

`tipe/nama-singkat`, huruf kecil, pakai tanda hubung. Contoh: `docs/readme-setup`, `feat/login-page`.

