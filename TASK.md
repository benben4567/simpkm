# TASK — Perbaikan & Pengembangan SIMPKM

Catatan progress hasil audit kode (Desember 2026). Centang `[x]` saat selesai, tulis tanggal + catatan singkat.
Rujukan baris kode bisa bergeser setelah perubahan; cari nama method-nya.

Aturan kerja:
- Test hanya di sqlite in-memory. Jalankan `php artisan config:clear` dulu; `tests/TestCase.php` menolak jalan kalau koneksi bukan sqlite.
- Setiap tahap: perbaikan + test fitur yang membuktikan celah/bug tertutup.

---

## Tahap 0 — Sudah selesai

- [x] Registrasi: masking email & no HP di cek NIM
- [x] Registrasi: akun pending + link aktivasi ke email Siakad, mahasiswa buat password sendiri (tidak ada lagi password default NIM untuk pendaftar baru)
- [x] Registrasi: daftar ulang mengirim ulang link ke email Siakad terbaru; throttle 10/menit; pesan throttle bahasa Indonesia
- [x] Mahasiswa: cek kepemilikan proposal (`ownProposal`) — lihat/unduh hanya anggota, ubah/hapus/anggota/upload revisi hanya ketua
- [x] Mahasiswa: folder revisi dari periode proposal (bug `period->first()`), cek `pendaftaran == 'tutup'` mengunci anggota/edit/hapus
- [x] Pengaman test: `tests/TestCase.php` hanya mengizinkan sqlite

---

## Tahap 1 — Celah akses dosen & API (prioritas tertinggi) ✅ 2026-12-17

Catatan: lihat/unduh proposal ACC = dosen terkait (pembimbing/reviewer); upload review, ACC, form penilaian, berita acara = hanya reviewer; ACC ulang ditolak (409). `API\UserController` dihapus (tidak dipakai). View `reviewer_detail` dibuat null-safe; JS dosen menampilkan pesan error dari server. Test: `tests/Feature/TeacherProposalAccessTest.php`.


- [x] Helper akses dosen (pola sama dengan `ownProposal`): proposal hanya bila dosen terhubung lewat pivot `proposal_teacher`
- [x] `Teacher\ProposalController@reviewerStore` / `@reviewerAcc`: hanya reviewer proposal itu; tolak ACC ulang; tambah `mimes:pdf` di `reviewerAcc`
- [x] `Teacher\ProposalController@show` / `@reviewer` / `@download` / `@download2` / `@downloadProposal`: hanya dosen terkait
- [x] `Teacher\ProposalController@reviewer`: ganti `$proposal->period->first()` → `$proposal->period`
- [x] `Teacher\ProfileController@update`: pakai `Auth::user()->teacher`, abaikan `id` dari form
- [x] `routes/api.php`: hapus route `/api/users/*` (tanpa auth, query rusak) atau pasang auth+admin
- [x] Middleware `Admin`/`Teacher`/`Student` + `HomeController`: user tanpa role → 403, bukan error `pluck('name')[0]`
- [x] Test fitur untuk semua poin di atas

## Tahap 2 — Penyimpanan file ✅ kode 2026-12-17 (sisa: keputusan data lama)

Temuan data (dicek read-only ke bucket production `data-simpkm` @ is3.cloudhost.id, 2026-12-17):
- 33 review dengan `file_path` S3: semua file ada (bug upload belum sempat merusak data).
- 4 review lama dengan key S3 di kolom `file`: file ada, tetap bisa diunduh.
- **427 review + 56 proposal** menunjuk ID Google Drive lama: tidak bisa dibaca dengan kredensial Drive di `.env` ("File not found") dan tidak ada di S3. Saat diunduh sekarang tampil pesan "File tidak tersedia", bukan error 500.

- [x] `CloudStorage::upload`: objek `UploadedFile` dikirim sebagai isi (sebelumnya tersimpan dengan nama acak, `file_url` mati)
- [x] `CloudStorage::deleteFile`: tidak menambah prefix `simpkm/` dua kali
- [x] Upload baru **private**; semua unduhan lewat signed URL 10 menit (`CloudStorage::downloadResponse`), dites live: 206
- [x] Job `UploadProposal` / `UploadReview`: error diteruskan (pengajuan gagal = rollback + pesan gagal), `$tries = 3`, temp dihapus di `failed()`
- [x] `Student@update`: upload sekali, hanya review awal yang diganti (sebelumnya menimpa file SEMUA review termasuk review dosen), file lama dihapus setelah sukses; usulan non-`kompilasi` ditolak
- [x] Upload revisi mahasiswa & review/ACC admin lewat job `UploadReview` yang sama (S3 + `file_path`), bukan lagi `putFileAs` ke ID folder Drive
- [x] Admin `review`: `period->first()` → `period`; review/ACC admin sebelumnya selalu gagal (`type='admin'` tidak ada di enum) → dicatat sebagai `teacher`; ACC ulang → 409
- [x] "Download Proposal ACC": pilih review ACC terbaru (`Review::forDownload`), sebelumnya mengambil file pengajuan awal
- [x] Hapus proposal (mahasiswa & admin) menghapus file proposal + SEMUA file review
- [x] Hapus method tak terpakai `dirExist`/`makeDirectory`/`deleteDirectory`
- [x] JS admin & mahasiswa menampilkan pesan error dari server
- [x] Test: `tests/Feature/ProposalStorageTest.php` (Storage fake, tidak menyentuh bucket)
- [x] Keputusan 2026-12-17: file Drive masih ada semua → migrasi ke S3. Penyebab tidak terbaca: **OAuth client Google di `.env` sudah dihapus** (`deleted_client`)
- [x] Perintah `php artisan simpkm:migrate-drive [--dry-run] [--limit=N]` (aman diulang, kolom `file` asal tidak diubah) + test
- [ ] **Anda:** buat OAuth client baru (Google Cloud Console → Drive API) dengan akses ke folder Drive lama, isi `GOOGLE_DRIVE_CLIENT_ID/SECRET/REFRESH_TOKEN` di `.env` production
- [ ] Production: `simpkm:migrate-drive --dry-run` → semua bisa diakses → `simpkm:migrate-drive`
- [x] Keputusan 2026-12-17: file lama boleh private asal tetap bisa diakses (signed URL) → perintah `php artisan simpkm:privatize-files [--dry-run]` + test
- [ ] Production, SETELAH deploy kode signed URL: `simpkm:privatize-files` (kode lama memakai URL publik, jadi jangan sebelum deploy)
- [ ] Hapus provider Google Drive (`config/app.php`, `nao-pon/flysystem-google-drive`) setelah migrasi selesai
- [~] Queue tetap `sync` (sengaja): upload ≤5 MB, dan dengan sync mahasiswa langsung tahu kalau upload gagal. Pindah ke `database` + worker hanya kalau upload terasa lambat; job sudah siap (`$tries`, `failed()`)

## Tahap 3 — Password & akun dari admin ✅ 2026-12-17

Keputusan: akun dari admin (form/import/reset) memakai link email, tanpa password default.
Data lokal (salinan production): **381 dari 510 akun** masih berpassword = username.

- [x] Akun baru dari admin (mahasiswa/dosen) dibuat pending + link aktivasi ke email (berlaku 3 hari); admin melihat ke email mana link dikirim, atau pesan bila email gagal
- [x] Reset password admin = kirim link atur password; password lama langsung tidak berlaku (dikembalikan bila email gagal); akun yang dinonaktifkan admin tetap nonaktif
- [x] Link aktivasi/reset sekali pakai: HMAC(email + password, APP_KEY), otomatis tidak berlaku setelah password dibuat atau email diganti
- [x] `StudentController@store`: password Siakad tidak lagi dikirim ke browser / disimpan tanpa hash; field password dihapus dari form
- [x] Email unik di create/update mahasiswa & dosen
- [x] `toggle` / `resetPassword` / `update` mahasiswa & dosen hanya untuk user dengan role itu (tidak bisa menyentuh akun admin)
- [x] `UserService`: guard "minimal 1 admin aktif" diperbaiki (`hasRole`), `store()` mati dihapus, `update()` tidak error tanpa field password
- [x] `RefRoleController@update`: role `admin`/`student`/`teacher` tidak bisa diganti nama
- [x] Import Excel (sebelumnya selalu gagal): isi `username`, role, akun pending + link aktivasi, baris duplikat/tidak lengkap dilewati dengan alasan, file Excel disimpan di disk privat lalu dihapus
- [x] `password_sim`: terenkripsi di database (cast `encrypted` + migrasi `2026_12_17_000000_encrypt_password_sim_on_students`), disembunyikan dari JSON daftar user, validasi di `updateSim`
- [x] Akun berpassword = username: setelah login wajib ganti password (semua halaman dialihkan, modal tidak bisa ditutup); password baru tidak boleh = username
- [x] Test: `tests/Feature/AdminAccountTest.php`
- [ ] Production: `php artisan migrate` (enkripsi password_sim) — **belum dijalankan di database lokal**

## Tahap 4 — Fitur rusak & data salah ✅ 2026-12-17

- [x] `/admin/usulan/print/{tahun}` (selalu 500, tidak dipakai di UI): route & method dihapus
- [x] Form Penilaian & Berita Acara: satu `App\Services\ProposalDocument` untuk admin/dosen/mahasiswa (sebelumnya 3 salinan berbeda; versi mahasiswa SELALU 500 karena relasi `reviewer1/reviewer2` tidak ada). Template dibaca dari disk (bukan fetch HTTP tanpa SSL), nilai di-escape untuk RTF, data kosong jadi '-'
- [x] `ProposalsExport`: prodi dari `jenjang`/`nama`, tidak gagal bila ketua/pembimbing/reviewer kosong, eager-load `students.major`; rekap validasi periode
- [x] Import user — sudah di Tahap 3
- [x] `PeriodService`: gagal aktivasi (periode lain aktif) tidak lagi mengubah `pendaftaran`; validasi `status`/`pendaftaran`; JS periode menampilkan pesan error
- [x] Admin update usulan: validasi `status` (kompilasi/proses/selesai), pembimbing/reviewer harus dosen; nilai 0–100 & proposal harus ada; show 404 bila tidak ada
- [x] Daftar usulan mahasiswa & dosen: tidak 500 tanpa periode / `?periode=` tidak valid (index & review dosen disatukan); print dosen tanpa proposal tidak 500
- [x] Pesan exception tidak dikirim ke pengguna (`Student@store`, `HomeController@changePassword`); `changePassword` tidak mengembalikan model user
- [x] `HomeController`: `::count()` bukan `::all()->count()`
- [x] `BackupController@download`: `basename()`
- [x] Pesan error redirect tampil sebagai popup di semua halaman (sebelumnya pesan "file tidak tersedia" tidak pernah terlihat di halaman review)
- [x] Keamanan (review otomatis commit Tahap 1–3): hapus usulan dengan `id[]` array bisa menghapus proposal orang lain → helper akses menolak non-string & destroy memakai model terotorisasi; admin menonaktifkan akun pending tidak bisa dibatalkan lewat link aktivasi
- [x] Test: `tests/Feature/BrokenFeaturesTest.php` (+ tambahan di StudentProposalAccessTest, AdminAccountTest)
- [ ] **Keputusan:** (folder `~/Downloads/template` 3 Mar 2025 = isi `public/template` yang sama, tidak ada template skema baru) 5 skema tanpa template Form Penilaian — PKM-RE (40 proposal), PKM-GFT (8), PKM-RSH (7), PKM-KI (3), PKM-VGK (1). Sekarang tampil pesan "Template … belum tersedia". Sediakan `public/template/<SKEMA>.rtf`, atau tentukan pemetaan ke template lama (mis. RE/RSH → PKM-R?)
- [ ] Sisa null-safety kecil di admin (`AdminProposalService@update/nilai` sudah terlindungi validasi; `checkNim` admin bila kode prodi Siakad tidak ada di tabel majors)

## Tahap 5 — Konfigurasi & deploy production (dicek manual, nilai production tidak terlihat dari repo)

Urutan deploy hasil Tahap 1–3:
1. Pastikan SMTP production jalan (`MAIL_FROM_ADDRESS` dll.) — aktivasi, reset, import bergantung pada email
2. Deploy kode → `php artisan migrate` → `php artisan config:cache && php artisan route:cache`
3. `php artisan simpkm:privatize-files --dry-run` lalu tanpa `--dry-run`
4. Setelah kredensial Google baru diisi: `simpkm:migrate-drive --dry-run` lalu tanpa `--dry-run`
5. File import lama di `storage/app/public/excel` (bisa diunduh publik, berisi data mahasiswa): periksa & hapus di server production


- [ ] `MAIL_FROM_ADDRESS` + SMTP aktif (email aktivasi gagal tanpa ini)
- [ ] `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`
- [ ] CORS bukan `*`; `TrustProxies` sesuai server
- [ ] `.env`: hapus key `AWS_*` ganda
- [ ] Setelah deploy: `php artisan route:cache` ulang (route aktivasi baru)

## Tahap 6 — Rapikan kode & test ✅ 2026-12-17

- [x] Logika duplikat 3 `ProposalController` disatukan: dokumen (`ProposalDocument`), unduh file (`CloudStorage::downloadResponse`, `Review::forDownload`), nama file (`Proposal::fileName`)
- [x] `Student@update`: cabang if/else identik dihapus (Tahap 2)
- [x] Test fitur: upload & job (Storage fake), alur dosen, alur admin, pengajuan usulan baru — total 48 test
- [x] `laravel/dusk` dihapus (satu-satunya test browser tidak cocok dengan form login: field `email` vs `username`, tidak pernah bisa lolos); import tak terpakai dibersihkan
- [ ] `scopeLolos` — tunggu Tahap 8 (fitur seleksi internal)

## Tahap 7 — Upgrade Laravel (proyek tersendiri)

- [ ] Laravel 8 (EOL, 169 advisory `composer audit`) → 9 → 10 → 11
- [ ] Ganti/hapus paket penghambat: `fideloper/proxy`, `fruitcake/laravel-cors`, `laravel/legacy-factories`, `facade/ignition`, `fzaninotto/faker`, `nao-pon/flysystem-google-drive`, `league/flysystem-aws-s3-v3 ^1`, `spatie/laravel-backup ^7`, `novay/laravel-word-template`, `laravel-mix 5`
- [ ] Naikkan constraint PHP (hapus `^7.3`)

## Tahap 8 — Pengembangan fitur

- [ ] Seleksi internal ("Lolos"): admin menandai hasil seleksi, kartu dashboard benar, mahasiswa melihat status
- [ ] Notifikasi email saat proposal di-review / di-ACC
- [ ] Riwayat versi file proposal & revisi

---

## Log

| Tanggal | Tahap | Catatan |
|---|---|---|
| 2026-12-16 | 0 | Registrasi aktivasi email, akses proposal mahasiswa, pengaman test |
| 2026-12-17 | — | Audit penuh; TASK.md dibuat |
| 2026-12-17 | 1 | Akses dosen, profil dosen, hapus API users, middleware role; 19 test lolos |
| 2026-12-17 | 2 | Storage: upload/delete/job/download diperbaiki, file private + signed URL; 28 test lolos; data Drive lama tidak terbaca |
| 2026-12-17 | 2 | OAuth client Drive terhapus → perintah migrate-drive & privatize-files siap, menunggu kredensial baru & deploy |
| 2026-12-17 | 3 | Akun admin via link email, reset aman, import diperbaiki, SIM terenkripsi, wajib ganti password default (381 akun); 39 test lolos |
| 2026-12-17 | 4 | Dokumen form/BA disatukan & diperbaiki, export/periode/validasi admin, halaman tanpa periode, 2 temuan review keamanan ditutup; 46 test lolos; 5 skema tanpa template |
| 2026-12-17 | 4 | Path template dibatasi nama skema sederhana + validasi skema/tahun/dosen saat pengajuan (temuan review) |
| 2026-12-17 | 6 | Nama file disatukan, Dusk dihapus, import dibersihkan, test pengajuan usulan; 48 test lolos |
