<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>OfficeSpace — Ruang kerja Anda</title>
<style>
*{box-sizing:border-box}body{margin:0;font:16px/1.6 system-ui,sans-serif;background:#f8fafc;color:#142238}main,header,footer{max-width:1100px;margin:auto;padding:24px}header{display:flex;justify-content:space-between;align-items:center;gap:16px}.brand{font-weight:800;font-size:1.3rem}a{color:inherit}.hero{background:#142238;color:#fff;border-radius:24px;padding:clamp(28px,7vw,80px);margin-top:20px}h1{font-size:clamp(2rem,5vw,3.8rem);line-height:1.1;margin:16px 0;max-width:700px}p{max-width:620px}.tag{color:#fbbf24;font-weight:700;letter-spacing:.1em}.button{display:inline-block;background:#fbbf24;color:#142238;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:700}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-top:24px}.item{background:white;border:1px solid #e2e8f0;border-radius:16px;padding:22px}.item h2{font-size:1.1rem;margin:0}footer{color:#64748b;font-size:.9rem}a:focus-visible{outline:3px solid #d97706;outline-offset:4px}
</style>
</head>
<body>
<header><span class="brand">OfficeSpace.</span><a href="{{ url('/admin/login') }}">Login admin</a></header>
<main>
<section class="hero"><span class="tag">RUANG KERJA FLEKSIBEL</span><h1>Temukan ruang untuk bekerja lebih baik.</h1><p>Jelajahi informasi ruang kantor dan lokasi yang tersedia melalui layanan OfficeSpace.</p><a class="button" href="{{ url('/api/offices?per_page=12') }}">Lihat data ruang kantor</a></section>
<section class="grid" aria-label="Layanan"><article class="item"><h2>Lokasi</h2><p>Informasi kota dan pilihan ruang kantor.</p><a href="{{ url('/api/cities?per_page=12') }}">Lihat data kota</a></article><article class="item"><h2>Pengelolaan</h2><p>Kelola ruang kantor dan transaksi melalui panel admin.</p><a href="{{ url('/admin') }}">Panel admin</a></article></section>
</main><footer>OfficeSpace &middot; Ruang kerja fleksibel</footer>
</body></html>
