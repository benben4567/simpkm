# TASK — Perbaikan & Pengembangan SIMPKM

Catatan progress hasil audit kode (Desember 2026). Centang `[x]` saat selesai, tulis tanggal + catatan singkat.
Rujukan baris kode bisa bergeser setelah perubahan; cari nama method-nya.

Aturan kerja:
- Test hanya di sqlite in-memory. Jalankan `php artisan config:clear` dulu; `tests/TestCase.php` menolak jalan kalau koneksi bukan sqlite.
- Setiap tahap: perbaikan + test fitur yang membuktikan celah/bug tertutup.

## Status saat ini (2026-12-17)

- Semua perbaikan Tahap 1–4 & 6, redesign tampilan, template email, dan konfigurasi SES sudah di `master` GitHub dan **sudah di-deploy ke production** (2026-12-17). Email SES terkirim; file Google Drive lama sudah dimigrasi ke S3.
- **Laravel 13.48 + PHP 8.3.37 sudah di production** (2026-12-17). 61 test lolos (sqlite), `composer audit` 0 advisory.
- Server: PHP CLI default masih 8.2 → semua perintah pakai `/www/server/php/83/bin/php` (composer: `sudo -u www /www/server/php/83/bin/php $(which composer) ...`).
- Hardening keamanan (cookie, CORS, sesi, backup S3) sudah di production; sisa konfigurasi server lihat "Hardening keamanan".
- Berikutnya: fitur baru (Tahap 8).
- Semua pekerjaan server (Tahap 5, cron PHP 8.3, Apache real IP & header, firewall Cloudflare, 2FA) selesai per 2026-12-17. Menunggu: template Form Penilaian untuk 5 skema baru.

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
- [x] **Anda:** buat OAuth client baru (Google Cloud Console → Drive API) dengan akses ke folder Drive lama, isi `GOOGLE_DRIVE_CLIENT_ID/SECRET/REFRESH_TOKEN` di `.env` production
- [x] Production 2026-12-17: dry-run 483 baris / 438 file Drive unik semua bisa diakses → `--limit=5` dicek unduh → migrasi penuh selesai (file hasil migrasi di `simpkm/<tahun>/<proposal|review>/legacy/`, private)
- [x] Keputusan 2026-12-17: file lama boleh private asal tetap bisa diakses (signed URL) → perintah `php artisan simpkm:privatize-files [--dry-run]` + test
- [x] Production, SETELAH deploy kode signed URL: `simpkm:privatize-files` (kode lama memakai URL publik, jadi jangan sebelum deploy)
- [x] 2026-12-17: provider Google Drive, disk `google`, `LegacyDriveFetcher`, `simpkm:migrate-drive` dan paket `nao-pon/flysystem-google-drive` + `google/apiclient` (11 paket) dihapus; `composer audit` 170 → 158 advisory. File di Google Drive tidak disentuh; kolom `file` tetap menyimpan ID Drive asal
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
- [x] Production: `php artisan migrate` (enkripsi password_sim)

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
- [x] Keputusan 2026-12-17: template hanya yang ada di `public/template`. Skema PKM-RE, PKM-GFT, PKM-RSH, PKM-KI, PKM-VGK belum punya template Form Penilaian → tampil pesan "Template … belum tersedia". Cukup tambahkan `public/template/<SKEMA>.rtf` bila template dibuat (placeholder: [KETUA] [NIM] [PRODI] [EMAIL] [PENDAMPING] [JUDUL] [REVIEWER])
- [ ] Sisa null-safety kecil di admin (`AdminProposalService@update/nilai` sudah terlindungi validasi; `checkNim` admin bila kode prodi Siakad tidak ada di tabel majors)

## Tahap 5 — Konfigurasi & deploy production (dicek manual, nilai production tidak terlihat dari repo)

Urutan deploy (kode di `master`):
1. Pastikan SMTP production jalan (`MAIL_FROM_ADDRESS` dll.) — aktivasi, reset, import bergantung pada email. `APP_URL` = alamat publik `https://…` (logo email & link aktivasi memakai APP_URL)
2. Deploy kode → `composer install --no-dev` → `php artisan migrate` → `php artisan config:cache && php artisan route:cache && php artisan view:clear`
3. `php artisan simpkm:privatize-files --dry-run` lalu tanpa `--dry-run`
4. ~~Setelah kredensial Google baru diisi: `simpkm:migrate-drive`~~ ✅ selesai 2026-12-17
5. File import lama di `storage/app/public/excel` (bisa diunduh publik, berisi data mahasiswa): periksa & hapus di server production
6. Umumkan ke pengguna: 381 akun berpassword = username akan diminta ganti password saat login berikutnya


- [x] Email via Amazon SES. `MAIL_MAILER=ses` memakai `MAIL_AWS_ACCESS_KEY_ID`, `MAIL_AWS_SECRET_ACCESS_KEY`, `MAIL_AWS_DEFAULT_REGION` (secret key apa adanya; `MAIL_HOST/PORT/USERNAME/PASSWORD` tidak dipakai). Bila `MAIL_MAILER=smtp` ke `email-smtp.<region>.amazonaws.com`: `MAIL_PASSWORD` = hasil `php artisan simpkm:ses-smtp-password` (bukan secret key mentah)
- [x] `MAIL_FROM_ADDRESS` = alamat/domain terverifikasi di SES; akun SES sudah keluar dari **sandbox** (di sandbox hanya bisa kirim ke alamat terverifikasi → email aktivasi mahasiswa gagal)
- [x] `php artisan simpkm:mail-check email@tujuan` → email uji sampai (2026-12-17)
- [x] `APP_URL` = alamat publik https (logo email, link aktivasi)
- [x] `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`
- [x] CORS bukan `*`; `TrustProxies` sesuai server
- [x] `.env`: hapus key `AWS_*` ganda
- [x] Setelah deploy: `php artisan route:cache` ulang (route aktivasi baru)
- [x] `php artisan migrate` (enkripsi `password_sim`)

## Tahap 6 — Rapikan kode & test ✅ 2026-12-17

- [x] Logika duplikat 3 `ProposalController` disatukan: dokumen (`ProposalDocument`), unduh file (`CloudStorage::downloadResponse`, `Review::forDownload`), nama file (`Proposal::fileName`)
- [x] `Student@update`: cabang if/else identik dihapus (Tahap 2)
- [x] Test fitur: upload & job (Storage fake), alur dosen, alur admin, pengajuan usulan baru — total 48 test
- [x] `laravel/dusk` dihapus (satu-satunya test browser tidak cocok dengan form login: field `email` vs `username`, tidak pernah bisa lolos); import tak terpakai dibersihkan
- [x] `scopeLolos` dihapus; kartu dashboard "Lolos" (selalu 0) diganti "Sudah ACC" (status `selesai`)

## Tambahan di luar rencana ✅ 2026-12-17

- [x] Redesign tampilan (landing, login, tema dashboard, halaman mahasiswa/dosen, halaman error, panduan) di-commit & push (`8b2064d`)
- [x] Template email bertema SIMPKM: header logo ITSK + nama sistem, kartu putih, tombol warna primer, footer UPTI ITSK, seluruh teks berbahasa Indonesia (`resources/lang/id.json`, `resources/views/vendor/mail`, tema `simpkm.css`); dicek tampilan desktop & HP
- [x] `graphify-out/` masuk `.gitignore`

## Tahap 7 — Upgrade Laravel ✅ 2026-12-17 (sudah di production)

Target diubah dari 11 ke **13**: Laravel 9–11 sudah habis masa dukungan keamanan dan Composer menolak memasangnya. PHP server 8.3.37 memenuhi syarat Laravel 13 (PHP ^8.3).

- [x] Paket tak terpakai dihapus: `codedge/laravel-fpdf`, `novay/laravel-word-template`, `laravel/legacy-factories`, `fzaninotto/faker`, `wulfheart/pretty_routes`; `haruncpi/laravel-maintenance` diganti bawaan `php artisan down --secret=...`
- [x] laravel/framework 8.83 → 13.48; laravel/ui 4.6, tinker 3, flysystem-aws-s3-v3 3, laravel-permission 8, maatwebsite/excel 4, laravel-backup 10, log-viewer 3.24, phpunit 12, collision 8, spatie/laravel-ignition
- [x] `fideloper/proxy` & `fruitcake/laravel-cors` → TrustProxies / HandleCors bawaan framework
- [x] Migration permission: kolom pivot dari config (properti statis dihapus di laravel-permission v6)
- [x] Excel 4: return type di import/export
- [x] `config/backup.php` format v10; notifikasi email backup dimatikan (tujuan default `your@example.com` akan bounce di SES)
- [x] `phpunit.xml` format PHPUnit 12; 56 test lolos; `composer audit`: **0 advisory** (sebelumnya 158)
- [x] Dicek di site lokal sebagai admin: semua halaman admin, log-viewer (admin saja), backup database, rekap Excel, Form Penilaian & Berita Acara, unduh file via signed URL, mode maintenance
- [x] Dicek di local oleh pengguna; merge ke `master` & push
- [x] Deploy production: `git pull` → `composer install --no-dev --optimize-autoloader` → `optimize:clear` → `config:cache`, `route:cache`, `view:cache` (tidak ada migration baru). `artisan about`: Laravel 13.48.0, PHP 8.3.37, production, debug OFF
- [x] Server: cron & queue worker (Supervisor) pakai `/www/server/php/83/bin/php`; atau jadikan 8.3 versi CLI default di aaPanel
- [x] Server: `extension=mbstring` dobel di `php-cli.ini` (warning saja)
- [ ] Opsional: pindah ke struktur folder Laravel 11+ (`bootstrap/app.php`); struktur lama tetap didukung

## Hardening keamanan ✅ 2026-12-17

Hasil cek: tidak ada `{!! !!}`, raw SQL pakai binding, CSRF tanpa pengecualian, login 5x/menit, upload divalidasi, `/.env` & `/.git` 403.

- [x] Cookie sesi `secure` di production (default `SESSION_SECURE_COOKIE` ikut `APP_ENV=production`)
- [x] CORS dihapus (`HandleCors` + `config/cors.php`; API tidak dipakai, dulu `*`)
- [x] `AuthenticateSession`: ganti password → sesi di perangkat lain keluar; diarahkan ke login (bukan 401 kosong)
- [x] Backup DB harian 02:00 (bersih 01:30) ke local + S3 private (`backup-temp/`), zip terenkripsi `BACKUP_ARCHIVE_PASSWORD`; tanpa password → hanya local (temuan review keamanan)
- [x] Server (Apache): `RemoteIPHeader CF-Connecting-IP` + `RemoteIPTrustedProxy` IP Cloudflare dan security header (HSTS, X-Frame-Options, nosniff, Referrer-Policy) di `/www/server/panel/vhost/apache/extension/simpkm.itsk-soepraoen.ac.id/security.conf`; hapus `CustomLog` sementara setelah verifikasi
- [x] Firewall origin: port 80/443 hanya dari IP Cloudflare (cek dulu semua situs di server lewat Cloudflare); SSL Cloudflare **Full (strict)**
- [x] Cron `schedule:run` tiap menit pakai `/www/server/php/83/bin/php` (backup & queue bergantung padanya)
- [x] 2FA panel aaPanel; batasi jumlah akun admin
- [ ] Opsional: bucket/kredensial terpisah khusus backup

## Tahap 8 — Pengembangan fitur

- [ ] Seleksi internal ("Lolos") — ditunda; alur seleksi kampus belum ditentukan (kartu dashboard sudah diganti "Sudah ACC")
- [x] Notifikasi email: review/ACC dosen atau admin → semua anggota tim; revisi ketua → reviewer (queued, gagal kirim tidak membatalkan review) ✅ 2026-12-17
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
| 2026-12-17 | — | Template: hanya yang ada (folder Downloads/template identik) → 5 skema tanpa template tetap tampil pesan |
| 2026-12-17 | — | Merge `fix/audit-keamanan` → `master` (fast-forward), push; branch dihapus |
| 2026-12-17 | — | Redesign tampilan di-commit & push; `graphify-out/` di-gitignore |
| 2026-12-17 | — | Email: teks Indonesia + tema SIMPKM; 49 test lolos; push `1273abf` |
| 2026-12-17 | — | Amazon SES: kredensial `MAIL_AWS_*` (dulu tertukar dengan kunci S3), `simpkm:ses-smtp-password` (rumus resmi AWS, dites vs skrip Python AWS), `simpkm:mail-check`; 54 test lolos |
| 2026-12-17 | 5 | Deploy production. `composer install --no-dev` gagal karena pemilik file campur (`upti`/`www`) → `chown -R www:www` + jalankan semua perintah dengan `sudo -u www`. Email SES OK, migrasi Drive → S3 selesai |
| 2026-12-17 | 2 | Kode & paket Google Drive dihapus setelah migrasi; 55 test lolos; advisory 158 |
| 2026-12-17 | — | Hotfix: log-viewer bisa dibuka tanpa login → gate `viewLogViewer` (admin aktif) |
| 2026-12-17 | 7 | Upgrade Laravel 8 → 13 di branch `upgrade/laravel-13`: 56 test lolos, audit 0 advisory, cek manual admin OK |
| 2026-12-17 | 7 | Merge ke `master` & deploy production. `artisan down` versi lama gagal (paket haruncpi) & CLI default PHP 8.2 → composer/artisan dijalankan dengan PHP 8.3 |
| 2026-12-17 | — | Hardening: cookie secure, CORS dihapus, `AuthenticateSession`, backup harian terenkripsi ke S3 (fail-closed tanpa password); 60 test lolos; deploy production |
| 2026-12-17 | 8 | Notifikasi email review/ACC/revisi (`ProposalReviewed` dari job `UploadReview`); 61 test lolos |
| 2026-12-17 | 5 | Dikonfirmasi pengguna: privatize-files, migrate password_sim, hapus excel lama, cron/queue PHP 8.3, Apache security.conf, firewall Cloudflare + Full (strict), 2FA aaPanel, `.env` production |
| 2026-12-17 | 8 | Kartu dashboard "Lolos" → "Sudah ACC"; `scopeLolos` dihapus |
