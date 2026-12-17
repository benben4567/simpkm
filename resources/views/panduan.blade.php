<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Panduan | {{ config('app.name') }}</title>
    <meta content="Panduan penggunaan SIMPKM ITSK RS dr. Soepraoen" name="description">

    <link href="{{ asset('img/favicon.ico') }}" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">

    <link href="{{ asset('css/theme.css') . '?v=' . @filemtime(public_path('css/theme.css')) }}" rel="stylesheet">

    <style>
        /* Penyesuaian khusus halaman ini (tema dasar: public/css/theme.css) */
        :root { --header-h: 92px; }
        .bg-grid { -webkit-mask-image: radial-gradient(ellipse at 50% 0%, #000 30%, transparent 75%); mask-image: radial-gradient(ellipse at 50% 0%, #000 30%, transparent 75%); }
        .blob { opacity: .5; }
        .blob.b1 { top: -260px; left: -220px; }
        .blob.b2 { top: 40%; right: -260px; opacity: .3; }

        html { scroll-behavior: smooth; scroll-padding-top: calc(var(--header-h) + 16px); }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg); color: var(--text);
            overflow-x: hidden; -webkit-font-smoothing: antialiased;
        }
        .container { width: min(1180px, 92%); margin-inline: auto; }

        /* Background (sama dengan landing) */

        /* Header (sama dengan landing) */
        header { position: fixed; top: 16px; left: 0; right: 0; z-index: 50; }
        .nav {
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 14px 12px 22px; border-radius: 999px;
            background: rgba(13, 20, 51, .7); border: 1px solid var(--glass-border);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
        }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; letter-spacing: .5px; font-size: 1.15rem; }
        .brand img { width: 34px; height: 34px; object-fit: contain; }
        .brand b { color: var(--accent); }
        .nav-links { display: flex; align-items: center; gap: 6px; }
        .nav-links a.link { padding: 8px 16px; border-radius: 999px; color: var(--muted); font-weight: 500; font-size: .95rem; transition: color .2s, background .2s; }
        .nav-links a.link:hover, .nav-links a.link.active { color: #fff; background: var(--glass); }

        .btn {
            display: inline-flex; align-items: center; gap: 10px;
            padding: 9px 18px; border-radius: 999px; font-weight: 700; font-size: .9rem; color: #fff;
            background: linear-gradient(135deg, var(--primary), #7c5cff);
            box-shadow: 0 10px 30px -10px rgba(79, 124, 255, .8);
            transition: transform .2s, box-shadow .2s;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 16px 40px -10px rgba(79, 124, 255, .95); }

        /* Hero */
        .hero { padding: 150px 0 40px; }
        .eyebrow { color: var(--accent); font-weight: 700; font-size: .8rem; letter-spacing: 2px; text-transform: uppercase; }
        .hero h1 { font-size: clamp(2.2rem, 4.6vw, 3.6rem); font-weight: 800; letter-spacing: -1.5px; line-height: 1.1; margin-top: 12px; }
        .hero p { color: var(--muted); margin-top: 16px; max-width: 640px; line-height: 1.7; font-size: 1.05rem; }

        .notice {
            margin-top: 30px; display: flex; gap: 14px; align-items: flex-start;
            padding: 18px 20px; border-radius: 18px; max-width: 820px;
            background: rgba(34, 211, 238, .08); border: 1px solid rgba(34, 211, 238, .3);
        }
        .notice > i { color: var(--accent); font-size: 1.3rem; }
        .notice b { display: block; margin-bottom: 4px; }
        .notice span { color: #c5cde8; line-height: 1.65; font-size: .95rem; }

        /* Layout dokumen */
        .doc { display: grid; grid-template-columns: 260px 1fr; gap: 40px; padding: 30px 0 60px; align-items: start; }
        .doc > * { min-width: 0; }

        .toc { position: sticky; top: calc(var(--header-h) + 16px); }
        .toc-card { padding: 14px; border-radius: 20px; background: var(--glass); border: 1px solid var(--glass-border); }
        .toc-title { font-size: .75rem; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); padding: 6px 10px 10px; }
        .toc ol { list-style: none; display: grid; gap: 2px; }
        .toc a {
            display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 12px;
            color: var(--muted); font-weight: 500; font-size: .93rem; transition: all .2s;
        }
        .toc a .n {
            width: 26px; height: 26px; border-radius: 8px; flex-shrink: 0; display: grid; place-items: center;
            font-size: .78rem; font-weight: 700; background: rgba(7,11,31,.55); border: 1px solid var(--glass-border); transition: all .2s;
        }
        .toc a:hover { color: #fff; background: var(--glass); }
        .toc a.active { color: #fff; background: rgba(79,124,255,.15); }
        .toc a.active .n { background: linear-gradient(135deg, var(--primary), #7c5cff); border-color: transparent; }
        .progress { height: 3px; border-radius: 3px; background: var(--glass-border); margin: 12px 10px 4px; overflow: hidden; }
        .progress span { display: block; height: 100%; width: 0; background: linear-gradient(90deg, var(--primary), var(--accent)); transition: width .15s; }

        /* Timeline section */
        .steps { position: relative; display: grid; gap: 22px; }
        .steps::before {
            content: ""; position: absolute; left: 23px; top: 30px; bottom: 30px; width: 2px;
            background: linear-gradient(var(--primary), var(--accent), var(--pink)); opacity: .35;
        }
        .sec { position: relative; padding-left: 68px; }
        .sec .marker {
            position: absolute; left: 0; top: 22px; width: 48px; height: 48px; border-radius: 14px;
            display: grid; place-items: center; font-size: 1.2rem; font-weight: 800;
            background: #0d1433; border: 1px solid var(--glass-border);
            box-shadow: 0 0 0 6px var(--bg);
            transition: all .3s;
        }
        .sec.in-view .marker { background: linear-gradient(135deg, var(--primary), #7c5cff); border-color: transparent; box-shadow: 0 0 0 6px var(--bg), 0 0 30px rgba(79,124,255,.5); }
        .panel {
            padding: 28px 30px; border-radius: 22px;
            background: linear-gradient(160deg, rgba(255,255,255,.07), rgba(255,255,255,.025));
            border: 1px solid var(--glass-border);
        }
        .panel h2 { font-size: 1.4rem; font-weight: 800; letter-spacing: -.4px; margin-bottom: 4px; }
        .panel .sub { color: var(--muted); font-size: .9rem; margin-bottom: 18px; }
        .panel p, .panel li, .panel dd { color: #c5cde8; line-height: 1.75; font-size: .97rem; }
        .panel p + p { margin-top: 14px; }
        .panel strong { color: #fff; }
        .panel a.inline { color: var(--accent); font-weight: 600; border-bottom: 1px dashed rgba(34,211,238,.5); }
        .panel a.inline:hover { border-bottom-style: solid; }

        /* Representasi tombol di aplikasi */
        .ui {
            display: inline-flex; align-items: center; gap: 6px; vertical-align: middle;
            padding: 3px 10px; border-radius: 8px; font-size: .8rem; font-weight: 700; color: #fff; line-height: 1.6;
        }
        .ui.primary { background: #6777ef; }
        .ui.warning { background: #ffa426; }
        .ui.danger { background: #fc544b; }
        .ui.icon { padding: 3px 8px; }

        .legend { display: grid; gap: 12px; margin: 16px 0; }
        .legend .item {
            display: grid; grid-template-columns: 110px 1fr; gap: 16px; align-items: center;
            padding: 14px 16px; border-radius: 14px; background: rgba(7,11,31,.45); border: 1px solid var(--glass-border);
        }
        .legend .item > :first-child { justify-self: start; }
        .legend dd { margin: 0; }

        .badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: .78rem; font-weight: 700; }
        .badge.kompilasi { background: rgba(79,124,255,.18); color: #a5b8ff; border: 1px solid rgba(79,124,255,.4); }
        .badge.proses { background: rgba(251,191,36,.14); color: #fcd34d; border: 1px solid rgba(251,191,36,.4); }
        .badge.selesai { background: rgba(74,222,128,.14); color: #86efac; border: 1px solid rgba(74,222,128,.4); }

        .callout {
            display: flex; gap: 12px; margin-top: 18px; padding: 14px 16px; border-radius: 14px;
            background: rgba(251,191,36,.08); border: 1px solid rgba(251,191,36,.3);
        }
        .callout i { color: var(--warning); font-size: 1.1rem; }
        .callout p { margin: 0 !important; }

        ol.numbered { list-style: none; counter-reset: s; display: grid; gap: 10px; margin-top: 14px; }
        ol.numbered li { counter-increment: s; position: relative; padding-left: 42px; }
        ol.numbered li::before {
            content: counter(s); position: absolute; left: 0; top: 2px; width: 28px; height: 28px; border-radius: 9px;
            display: grid; place-items: center; font-size: .8rem; font-weight: 700; color: #fff;
            background: rgba(79,124,255,.2); border: 1px solid rgba(79,124,255,.45);
        }

        /* Gambar alur */
        .figure {
            position: relative; margin-top: 6px; padding: 14px; border-radius: 18px; background: #f4f7ff;
            cursor: zoom-in; overflow: hidden;
        }
        .figure img { width: 100%; max-height: 720px; object-fit: contain; display: block; border-radius: 10px; }
        .figure .zoom-hint {
            position: absolute; right: 14px; bottom: 14px; display: inline-flex; gap: 8px; align-items: center;
            padding: 8px 14px; border-radius: 999px; font-size: .82rem; font-weight: 600;
            background: rgba(7,11,31,.85); color: #fff; transition: transform .2s;
        }
        .figure:hover .zoom-hint { transform: translateY(-3px); }

        .lightbox {
            position: fixed; inset: 0; z-index: 100; display: none; place-items: center; padding: 24px;
            background: rgba(4,7,20,.9); backdrop-filter: blur(6px); cursor: zoom-out;
        }
        .lightbox.open { display: grid; animation: fade .25s; }
        .lightbox img { max-width: 100%; max-height: 100%; border-radius: 12px; background: #fff; }
        .lightbox button {
            position: absolute; top: 18px; right: 18px; width: 44px; height: 44px; border-radius: 50%; border: 1px solid var(--glass-border);
            background: var(--glass); color: #fff; font-size: 1.2rem; cursor: pointer;
        }
        @keyframes fade { from { opacity: 0; } to { opacity: 1; } }

        /* CTA & footer */
        .cta {
            margin-top: 40px; padding: 30px; border-radius: 22px; display: flex; gap: 20px; align-items: center; justify-content: space-between; flex-wrap: wrap;
            background: linear-gradient(135deg, rgba(79,124,255,.25), rgba(124,92,255,.2) 50%, rgba(34,211,238,.15));
            border: 1px solid rgba(79,124,255,.35);
        }
        .cta h3 { font-size: 1.2rem; font-weight: 800; }
        .cta p { color: #c5cde8; margin-top: 4px; font-size: .95rem; }
        footer { padding: 30px 0; border-top: 1px solid var(--glass-border); }
        footer .row { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; color: var(--muted); font-size: .88rem; }

        .to-top {
            position: fixed; right: 22px; bottom: 22px; z-index: 40; width: 46px; height: 46px; border-radius: 50%;
            display: grid; place-items: center; border: 1px solid var(--glass-border); color: #fff; cursor: pointer;
            background: rgba(13,20,51,.85); backdrop-filter: blur(10px);
            opacity: 0; transform: translateY(10px); pointer-events: none; transition: all .25s;
        }
        .to-top.show { opacity: 1; transform: none; pointer-events: auto; }

        /* Responsive */
        @media (max-width: 960px) {
            :root { --header-h: 150px; }
            .doc { grid-template-columns: 1fr; gap: 20px; }
            .toc { top: 86px; z-index: 30; margin-inline: -4%; padding: 8px 4%; background: rgba(7,11,31,.85); backdrop-filter: blur(12px); }
            .toc-card { padding: 0; background: none; border: 0; }
            .toc-title, .progress { display: none; }
            .toc ol { display: flex; gap: 8px; overflow-x: auto; scrollbar-width: none; padding-bottom: 2px; }
            .toc ol::-webkit-scrollbar { display: none; }
            .toc a { white-space: nowrap; border: 1px solid var(--glass-border); padding: 7px 12px 7px 7px; font-size: .85rem; }
        }
        @media (max-width: 640px) {
            .nav-links a.link { display: none; }
            .hero { padding-top: 120px; }
            .sec { padding-left: 0; }
            .sec .marker { position: static; margin-bottom: 12px; width: 40px; height: 40px; font-size: 1rem; box-shadow: none; }
            .steps::before { display: none; }
            .panel { padding: 22px 18px; }
            .legend .item { grid-template-columns: 1fr; gap: 8px; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>

<body class="theme-dark">
    <div class="bg-grid"></div>
    <div class="blob b1"></div>
    <div class="blob b2"></div>

    <header>
        <div class="container">
            <nav class="nav">
                <a href="{{ url('/') }}" class="brand">
                    <img src="{{ asset('img/logo.png') }}" alt="Logo">
                    <span>SIM<b>PKM</b></span>
                </a>
                <div class="nav-links">
                    <a class="link" href="{{ url('/') }}">Beranda</a>
                    <a class="link active" href="{{ route('panduan') }}">Panduan</a>
                    @auth
                        <a href="{{ route('home') }}" class="btn">Dashboard <i class="bi bi-arrow-right"></i></a>
                    @else
                        <a href="{{ route('login') }}" class="btn">Masuk <i class="bi bi-arrow-right"></i></a>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <div class="eyebrow">Panduan Pengguna</div>
            <h1>Cara menggunakan <span class="gradient-text">SIMPKM</span></h1>
            <p>Ikuti alur dan enam tahapan berikut untuk mengusulkan Program Kreativitas Mahasiswa di ITSK RS dr. Soepraoen, mulai dari registrasi hingga proposal di-ACC.</p>
            <div class="notice">
                <i class="bi bi-lightbulb"></i>
                <div>
                    <b>Perhatian</b>
                    <span>Di bawah ini merupakan panduan dalam menggunakan SIM PKM di ITSK RS dr. Soepraoen. Harap baca secara saksama seluruh bagian panduan ini, yaitu Alur Pengusulan serta tahapan-tahapan pengusulan PKM.</span>
                </div>
            </div>
        </section>

        <div class="doc">
            <!-- Daftar isi -->
            <aside class="toc">
                <div class="toc-card">
                    <div class="toc-title">Daftar Isi</div>
                    <ol>
                        <li><a href="#alur"><span class="n"><i class="bi bi-diagram-3"></i></span> Alur Pengusulan</a></li>
                        <li><a href="#registrasi"><span class="n">1</span> Registrasi</a></li>
                        <li><a href="#usulan"><span class="n">2</span> Usulan</a></li>
                        <li><a href="#anggota"><span class="n">3</span> Tambah Anggota</a></li>
                        <li><a href="#status"><span class="n">4</span> Status Usulan</a></li>
                        <li><a href="#review"><span class="n">5</span> Review</a></li>
                        <li><a href="#selesai"><span class="n">6</span> Selesai</a></li>
                    </ol>
                    <div class="progress"><span id="progress"></span></div>
                </div>
            </aside>

            <!-- Isi -->
            <div>
                <div class="steps">
                    <section class="sec" id="alur">
                        <div class="marker"><i class="bi bi-diagram-3"></i></div>
                        <div class="panel">
                            <h2>Alur Pengusulan</h2>
                            <p class="sub">Gambaran umum tahapan pengusulan PKM di SIM PKM.</p>
                            <div class="figure" id="figure" role="button" tabindex="0" aria-label="Perbesar gambar alur">
                                <img src="{{ asset('img/Alur.png') }}" alt="Diagram alur pengusulan proposal PKM" loading="lazy">
                                <span class="zoom-hint"><i class="bi bi-zoom-in"></i> Klik untuk memperbesar</span>
                            </div>
                        </div>
                    </section>

                    <section class="sec" id="registrasi">
                        <div class="marker">1</div>
                        <div class="panel">
                            <h2>Registrasi</h2>
                            <p class="sub">Membuat akun SIMPKM.</p>
                            <p>
                                Jika belum mempunyai akun, silakan melakukan <a class="inline" href="{{ route('register') }}">Registrasi</a> terlebih dahulu. Saat registrasi cukup
                                mengisi <strong>Tahun Angkatan</strong> dan <strong>NIM</strong> saja, data akan sama dengan di SIAKAD. Setelah registrasi dan login, akan muncul
                                halaman <a class="inline" href="{{ route('home') }}">Dashboard</a> sebagai halaman utama. Jika ada data diri kalian yang salah, bisa diperbaiki di
                                halaman <a class="inline" href="{{ route('profile.index') }}">Data Diri</a>.
                            </p>
                        </div>
                    </section>

                    <section class="sec" id="usulan">
                        <div class="marker">2</div>
                        <div class="panel">
                            <h2>Usulan Proposal</h2>
                            <p class="sub">Dilakukan oleh Ketua Kelompok.</p>
                            <p>
                                Setelah melengkapi data diri, kalian bisa mengusulkan proposal PKM. Perlu diingat, pengusulan PKM <strong>HANYA</strong> dilakukan oleh Ketua
                                Kelompok; anggota PKM tidak perlu membuat usulan PKM. Jadi misalkan kalian tergabung di dua (atau lebih) kelompok PKM, kemudian di salah
                                satunya kalian menjadi Ketua Kelompok, maka hanya usulkan PKM tersebut.
                            </p>
                            <p>
                                Cara pengusulan PKM adalah dengan membuka halaman <a class="inline" href="{{ route('proposal.create') }}">Usulan PKM</a> yang ada di menu sebelah kiri.
                                Kemudian klik tombol <span class="ui primary"><i class="bi bi-plus-lg"></i> Usulan PKM</span> dan isi dengan lengkap formulir yang telah disediakan.
                                Setelah selesai, kalian sebagai Ketua Kelompok bisa menambahkan anggota di PKM kalian; caranya bisa dilihat di langkah
                                <a class="inline" href="#anggota">3. Tambah Anggota</a>.
                            </p>
                        </div>
                    </section>

                    <section class="sec" id="anggota">
                        <div class="marker">3</div>
                        <div class="panel">
                            <h2>Anggota Kelompok</h2>
                            <p class="sub">Fitur ini hanya bisa diakses oleh Ketua Kelompok.</p>
                            <p>
                                Sudah selesai membuat usulan PKM? Selanjutnya adalah menambahkan anggota ke dalam usulan PKM yang sudah kamu buat barusan.
                            </p>
                            <p>
                                Pada halaman <a class="inline" href="{{ route('proposal.create') }}">Usulan PKM</a> kalian akan melihat sebuah tabel yang menampilkan PKM yang
                                pernah kalian kerjakan/usulkan. Di sana terdapat beberapa tombol, di antaranya:
                            </p>
                            <dl class="legend">
                                <div class="item">
                                    <dt><span class="ui warning icon"><i class="bi bi-pencil"></i></span></dt>
                                    <dd>Mengubah data usulan PKM (hanya bisa diakses oleh Ketua).</dd>
                                </div>
                                <div class="item">
                                    <dt><span class="ui primary icon"><i class="bi bi-people-fill"></i></span></dt>
                                    <dd>Menambahkan anggota ke dalam Kelompok PKM (hanya bisa diakses oleh Ketua).</dd>
                                </div>
                            </dl>
                            <p>
                                Klik tombol tambah anggota, kemudian akan muncul halaman baru di mana kamu sudah menjadi ketuanya. Untuk menambah anggota, klik tombol
                                <span class="ui primary"><i class="bi bi-plus-lg"></i> Anggota</span>, nanti akan muncul <i>pop-up</i> tabel yang berisikan nama mahasiswa. Kamu bisa
                                menggunakan fitur <i>search</i> dengan mengetikkan NIM atau nama anggotamu. Untuk memilihnya cukup klik tombol
                                <span class="ui primary icon"><i class="bi bi-plus-square"></i></span>. Jika di dalam tabel tidak ada nama yang kamu inginkan, pastikan lagi temanmu
                                sudah mendaftar dan mengisi data diri di SIM PKM ini ya.
                            </p>
                            <p>
                                Jika kamu ingin menghapus temanmu dari daftar anggota kelompok, cukup klik tombol <span class="ui danger"><i class="bi bi-trash"></i> Hapus</span>
                                yang ada di bawah namanya.
                            </p>
                        </div>
                    </section>

                    <section class="sec" id="status">
                        <div class="marker">4</div>
                        <div class="panel">
                            <h2>Status Usulan</h2>
                            <p class="sub">Setiap usulan PKM memiliki salah satu dari tiga status berikut.</p>
                            <dl class="legend">
                                <div class="item">
                                    <dt><span class="badge kompilasi">Kompilasi</span></dt>
                                    <dd>Usulan PKM kalian masih dalam proses kompilasi dan belum mendapat <i>Dosen Reviewer</i>, jadi tetap cek secara berkala ya.</dd>
                                </div>
                                <div class="item">
                                    <dt><span class="badge proses">Proses</span></dt>
                                    <dd>Usulan PKM kalian sudah mendapat <i>Dosen Reviewer</i> dan proposal sedang di-review. Untuk melihatnya, buka menu Review pada masing-masing
                                        usulan PKM. Kalian juga bisa melakukan revisi ketika proposal hasil review sudah di-upload ulang oleh Dosen Reviewer.</dd>
                                </div>
                                <div class="item">
                                    <dt><span class="badge selesai">Selesai</span></dt>
                                    <dd>Proposal kalian sudah selesai di-review dan bisa dicetak. Kemudian kumpulkan ke Kemahasiswaan agar kalian bisa mendapat akun SIMBELMAWA
                                        untuk meng-upload Proposal PKM yang sudah ACC.</dd>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <section class="sec" id="review">
                        <div class="marker">5</div>
                        <div class="panel">
                            <h2>Review</h2>
                            <p class="sub">Proses pemeriksaan dan revisi proposal.</p>
                            <dl class="legend">
                                <div class="item">
                                    <dt><strong>Review</strong></dt>
                                    <dd>Kegiatan yang dilakukan oleh Dosen Reviewer untuk memeriksa hasil pekerjaan Kelompok Pengusul PKM.</dd>
                                </div>
                                <div class="item">
                                    <dt><strong>Revisi</strong></dt>
                                    <dd>Kegiatan yang dilakukan oleh Kelompok Pengusul untuk memperbaiki proposal yang telah di-review oleh Dosen Reviewer.</dd>
                                </div>
                            </dl>
                            <p>Untuk mahasiswa yang akan melakukan revisi, caranya sebagai berikut:</p>
                            <ol class="numbered">
                                <li>Klik tombol Review sesuai judul Usulan PKM (ada di tabel Usulan PKM).</li>
                                <li>Akan muncul <i>timeline</i> Riwayat Review Proposal. Proposal yang pertama kali kalian upload akan otomatis muncul pada halaman ini dan akan langsung di-review.</li>
                                <li><strong>Cek secara berkala.</strong> Selalu cek review PKM kalian, karena Dosen Reviewer sewaktu-waktu dapat meng-upload kembali hasil review PKM kalian.</li>
                                <li>Jika Dosen Reviewer sudah meng-upload kembali, kalian dapat men-download-nya dan melihat apa saja yang perlu direvisi di dalam proposal tersebut. Lakukan revisi sesuai petunjuk Dosen Reviewer.</li>
                                <li>Jika sudah melakukan revisi, upload kembali di halaman ini dengan klik tombol <strong>Hasil Revisi</strong>. Akan muncul pop-up untuk memilih file hasil revisi dan mengisi keterangan (opsional). Kemudian klik <strong>Simpan</strong>.</li>
                                <li>Tunggu dan ulangi lagi langkah ke-3 sampai proposal kalian di-ACC oleh Dosen Reviewer.</li>
                                <li>Jika sudah ACC, kalian bisa men-download file tersebut dengan klik tombol <strong>Proposal ACC</strong> lalu mencetaknya.</li>
                                <li>Selesai.</li>
                            </ol>
                            <div class="callout">
                                <i class="bi bi-exclamation-triangle"></i>
                                <p><strong>Catatan:</strong> Menu Revisi di atas hanya bisa diakses oleh mahasiswa yang menjadi <strong>Ketua</strong> di dalam Proposal PKM tersebut.</p>
                            </div>
                        </div>
                    </section>

                    <section class="sec" id="selesai">
                        <div class="marker"><i class="bi bi-flag-fill"></i></div>
                        <div class="panel">
                            <h2>Selesai</h2>
                            <p class="sub">Langkah terakhir setelah proposal di-ACC.</p>
                            <p>
                                Jika kalian sudah mencetak Proposal ACC, tahap selanjutnya adalah mengumpulkan proposal tersebut ke Bidang Kemahasiswaan. Setelah itu kalian
                                akan mendapatkan Username dan Password yang nantinya digunakan untuk login ke Web SIMBELMAWA KEMDIKBUD (untuk meng-upload Proposal ACC PKM kalian).
                            </p>
                            <p>Untuk tata cara upload Proposal PKM di Web SIMBELMAWA akan dibuatkan panduan khusus (terpisah dari panduan ini).</p>
                        </div>
                    </section>
                </div>

                <div class="cta">
                    <div>
                        <h3>Siap mengusulkan PKM?</h3>
                        <p>Masuk atau daftar sekarang untuk memulai.</p>
                    </div>
                    @auth
                        <a href="{{ route('home') }}" class="btn">Buka Dashboard <i class="bi bi-arrow-right"></i></a>
                    @else
                        <a href="{{ route('login') }}" class="btn">Masuk Sekarang <i class="bi bi-arrow-right"></i></a>
                    @endauth
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container row">
            <span>&copy; {{ date('Y') }} UPTI ITSK RS dr. Soepraoen</span>
            <span>SIMPKM v2.0.0</span>
        </div>
    </footer>

    <button class="to-top" id="to-top" aria-label="Kembali ke atas"><i class="bi bi-arrow-up"></i></button>

    <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Gambar alur pengusulan">
        <button type="button" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
        <img src="{{ asset('img/Alur.png') }}" alt="Diagram alur pengusulan proposal PKM">
    </div>

    <script>
        (function () {
            const sections = [...document.querySelectorAll('.sec')];
            const links = [...document.querySelectorAll('.toc a')];
            const progress = document.getElementById('progress');
            const toTop = document.getElementById('to-top');

            // Scrollspy: tandai section yang sedang dibaca
            function onScroll() {
                const headerH = window.innerWidth <= 960 ? 160 : 110;
                const y = window.scrollY + headerH + 60;
                const atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
                let current = sections[0];
                sections.forEach(s => { if (s.offsetTop <= y) current = s; });
                if (atBottom) current = sections[sections.length - 1];
                links.forEach(a => {
                    const active = a.getAttribute('href') === '#' + current.id;
                    a.classList.toggle('active', active);
                    if (active && window.innerWidth <= 960) a.scrollIntoView({ block: 'nearest', inline: 'center' });
                });
                const idx = sections.indexOf(current);
                sections.forEach((s, i) => s.classList.toggle('in-view', i <= idx));

                const max = document.documentElement.scrollHeight - window.innerHeight;
                progress.style.width = (max > 0 ? Math.min(100, window.scrollY / max * 100) : 0) + '%';
                toTop.classList.toggle('show', window.scrollY > 600);
            }
            let ticking = false;
            window.addEventListener('scroll', () => {
                if (!ticking) { requestAnimationFrame(() => { onScroll(); ticking = false; }); ticking = true; }
            }, { passive: true });
            window.addEventListener('resize', onScroll);
            onScroll();

            toTop.addEventListener('click', () => window.scrollTo({ top: 0 }));

            // Lightbox gambar alur
            const lb = document.getElementById('lightbox');
            const fig = document.getElementById('figure');
            const open = () => { lb.classList.add('open'); document.body.style.overflow = 'hidden'; };
            const close = () => { lb.classList.remove('open'); document.body.style.overflow = ''; };
            fig.addEventListener('click', open);
            fig.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } });
            lb.addEventListener('click', close);
            document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
        })();
    </script>
</body>

</html>
