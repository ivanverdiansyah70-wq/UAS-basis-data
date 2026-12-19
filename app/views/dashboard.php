<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f8f9fd">
  <title>Dashboard Penyewaan · Roda</title>
  <meta name="csrf-token" content="<?=h(csrfToken())?>"><meta name="demo-mode" content="<?=config('APP_DEMO')==='1'?'1':'0'?>"><link rel="stylesheet" href="<?=asset('tailwind.css')?>">
  <link rel="stylesheet" href="<?=asset('dashboard.css')?>">
  <link rel="stylesheet" href="<?=asset('app.css')?>"><script src="<?=asset('dashboard.js')?>" defer></script>
</head>
<body>
  <svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="i-wheel" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.3"/><path d="M3.5 9.5l6.3 1.7M20.5 9.5l-6.3 1.7M12 14.3V21"/></symbol>
    <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.3"/><rect x="14" y="3" width="7" height="7" rx="1.3"/><rect x="3" y="14" width="7" height="7" rx="1.3"/><rect x="14" y="14" width="7" height="7" rx="1.3"/></symbol>
    <symbol id="i-line" viewBox="0 0 24 24"><path d="M3 4v16h18M7 15l4-5 4 2 5-6"/></symbol>
    <symbol id="i-db" viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v7c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12v7c0 1.7 3.6 3 8 3s8-1.3 8-3v-7"/></symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></symbol>
    <symbol id="i-download" viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></symbol>
    <symbol id="i-wallet" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 8h16m2 4h-5a2 2 0 0 0 0 4h5"/></symbol>
    <symbol id="i-car" viewBox="0 0 24 24"><path d="M5 17H4a1 1 0 0 1-1-1v-3l2-2 2-5h10l2 5 2 2v3a1 1 0 0 1-1 1h-1M7 17h10M5 11h14m-12 3h2m6 0h2M5 17v2m14-2v2"/></symbol>
    <symbol id="i-list" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1m-5 6h5m-5 4h5m-5 4h5"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="4"/><path d="M12 8v8m-4-4h8"/></symbol>
    <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 5 5"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
  </svg>

  <a class="skip-link" href="#main">Lewati navigasi</a>
  <div class="layout">
    <aside class="sidebar" id="sidebar" aria-label="Navigasi dashboard">
      <a class="brand" href="#ringkasan">
        <span class="brand-mark"><svg class="icon"><use href="#i-wheel"/></svg></span>
        <span>Roda<span class="brand-caption">Analitik penyewaan</span></span>
      </a>
      <nav class="navigation" aria-label="Bagian dashboard">
        <span class="nav-label">Dashboard</span>
        <a class="nav-link" href="#ringkasan" aria-current="location"><svg class="icon"><use href="#i-grid"/></svg>Ringkasan</a>
        <a class="nav-link" href="#simulasi"><svg class="icon"><use href="#i-plus"/></svg>Simulasi sewa</a>
        <a class="nav-link" href="#grafik"><svg class="icon"><use href="#i-line"/></svg>Visualisasi</a>
        <a class="nav-link" href="#data-mentah"><svg class="icon"><use href="#i-db"/></svg>Data mentah</a>
        <span class="nav-label">Operasional</span>
        <a class="nav-link" href="index.php?page=fleet">Armada &amp; kategori</a>
        <a class="nav-link" href="index.php?page=applications">Pengajuan &amp; sewa</a>
        <a class="nav-link" href="index.php?page=catalog">Buat pengajuan</a>
        <a class="nav-link" href="index.php?page=track">Lacak &amp; konfirmasi</a>
        <a class="nav-link" href="index.php?page=settings">Pengaturan</a>
        <button class="button" id="logout" type="button">Keluar</button>
      </nav>
      <div class="sidebar-source">
        <span class="source-icon"><svg class="icon"><use href="#i-db"/></svg></span>
        <div><strong>MySQL · Dataset rental</strong><span id="dataset-size">Data penyewaan mobil</span></div>
      </div>
    </aside>

    <div class="workspace">
      <header class="topbar">
        <div class="breadcrumb">
          <button type="button" class="icon-button mobile-menu" id="nav-toggle" aria-label="Buka navigasi" aria-controls="sidebar" aria-expanded="false"><svg class="icon"><use href="#i-menu"/></svg></button>
          <span>Analitik</span><svg class="icon breadcrumb-icon"><use href="#i-chevron"/></svg><strong id="breadcrumb-section">Ringkasan</strong>
        </div>
        <a href="#" download="penyewaan.json" class="button download" id="download-data"><svg class="icon"><use href="#i-download"/></svg><span>Unduh data</span><span class="sr-only"> JSON</span></a>
      </header>

      <main id="main" class="main-content">
        <section id="ringkasan" aria-labelledby="page-title">
          <div class="page-heading">
            <div>
              <h1 id="page-title">Dashboard Penyewaan</h1>
              <p>Analisis pendapatan, aktivitas sewa, dan performa armada.</p>
            </div>
            <span class="period-note" id="period-label" aria-live="polite"></span>
          </div>

          <form id="filters" class="filter-bar">
            <div class="filter-field">
              <label for="period">Periode</label>
              <div class="select-wrap"><svg class="icon"><use href="#i-calendar"/></svg><select id="period">
                <option value="all">Seluruh periode</option><option value="12">12 bulan terakhir</option><option value="6">6 bulan terakhir</option><option value="3">3 bulan terakhir</option><option value="1">Bulan terakhir</option><option value="custom">Pilih tanggal</option>
              </select></div>
            </div>
            <div class="custom-dates" id="custom-dates" hidden>
              <div class="filter-field"><label for="start-date">Mulai</label><input id="start-date" type="date"></div>
              <div class="filter-field"><label for="end-date">Sampai</label><input id="end-date" type="date"></div>
            </div>
            <div class="filter-field">
              <label for="category">Kategori mobil</label>
              <select id="category" aria-describedby="category-scope"><option value="">Semua kategori</option></select>
            </div>
            <p id="category-scope" class="filter-note">Kategori berlaku untuk jumlah sewa dan mobil terlaris.</p>
          </form>
          <p class="error-message" id="filter-error" role="alert" hidden></p>

          <div class="metric-grid">
            <article class="card metric">
              <div class="metric-heading"><h2>Pendapatan Kas</h2><span class="metric-symbol violet"><svg class="icon"><use href="#i-wallet"/></svg></span></div>
              <strong id="metric-revenue" class="metric-value">—</strong>
              <p>DP dan pelunasan dikurangi refund</p>
            </article>
            <article class="card metric">
              <div class="metric-heading"><h2>Jumlah Sewa</h2><span class="metric-symbol teal"><svg class="icon"><use href="#i-list"/></svg></span></div>
              <strong id="metric-rentals" class="metric-value">—</strong>
              <p>Pengajuan yang sudah serah terima</p>
            </article>
            <article class="card metric">
              <div class="metric-heading"><h2>Mobil Terlaris</h2><span class="metric-symbol amber"><svg class="icon"><use href="#i-car"/></svg></span></div>
              <strong id="metric-top" class="metric-value">—</strong>
              <p id="metric-top-caption">Unit dengan pemakaian terbanyak</p>
            </article>
          </div>
        </section>

        <section <?=config('APP_DEMO')==='1'?'':'hidden'?> id="simulasi" class="card simulation-card" aria-labelledby="simulation-title">
          <header class="chart-heading">
            <div><h2 id="simulation-title">Simulasi Penyewaan</h2><p>Tambahkan penyewaan yang disimulasikan selesai hari ini (WIB).</p></div>
          </header>
          <form id="simulation-form" class="simulation-form">
            <div class="filter-field">
              <label for="simulation-vehicle">Jenis mobil</label>
              <select id="simulation-vehicle" required><option value="">Pilih mobil</option></select>
            </div>
            <div class="filter-field">
              <label for="simulation-days">Lama penyewaan (hari)</label>
              <input id="simulation-days" type="number" min="1" step="1" value="1" required>
            </div>
            <div class="simulation-price" aria-live="polite">
              <span>Tarif per hari</span>
              <strong id="simulation-rate">—</strong>
            </div>
            <div class="simulation-price total-price" aria-live="polite">
              <span>Total harga sewa</span>
              <output id="simulation-total" for="simulation-vehicle simulation-days">—</output>
            </div>
            <button type="submit" id="simulation-submit" class="button button-primary" disabled><svg class="icon"><use href="#i-plus"/></svg>Tambah data</button>
          </form>
          <p class="simulation-note" id="simulation-dates"></p>
          <p class="simulation-status" id="simulation-status" role="status" hidden></p>
        </section>

        <section id="grafik" class="chart-section" aria-label="Grafik penyewaan">
          <article class="card chart-card revenue-card">
            <header class="chart-heading">
              <div><h2>Tren Pendapatan Kas</h2><p>Arus kas bersih berdasarkan bulan pencatatan.</p></div>
              <span class="legend"><span class="legend-dot"></span>Pendapatan kas</span>
            </header>
            <div id="chart-revenue" class="chart-plot chart-plot-wide" aria-label="Grafik garis pendapatan kas"></div>
            <table class="sr-only" id="accessible-revenue"><caption>Pendapatan kas per bulan</caption><thead><tr><th>Bulan</th><th>Pendapatan</th></tr></thead><tbody></tbody></table>
          </article>
          <div class="split-charts">
            <article class="card chart-card">
              <header class="chart-heading"><div><h2>Jumlah Sewa</h2><p>Pengajuan yang sudah serah terima per bulan.</p></div></header>
              <div id="chart-rentals" class="chart-plot chart-plot-small" aria-label="Grafik batang jumlah sewa"></div>
              <table class="sr-only" id="accessible-rentals"><caption>Jumlah sewa per bulan</caption><thead><tr><th>Bulan</th><th>Jumlah</th></tr></thead><tbody></tbody></table>
            </article>
            <article class="card chart-card">
              <header class="chart-heading"><div><h2>Mobil Terlaris</h2><p>Lima unit dengan jumlah pemakaian tertinggi.</p></div></header>
              <div id="chart-ranking" class="chart-plot chart-plot-small" aria-label="Grafik batang horizontal mobil terlaris"></div>
              <table class="sr-only" id="accessible-ranking"><caption>Pemakaian per unit</caption><thead><tr><th>Mobil</th><th>Pemakaian</th></tr></thead><tbody></tbody></table>
            </article>
          </div>
        </section>

        <section class="card raw-card" id="operasional"><div class="raw-heading"><div><h2>Ketersediaan hari ini</h2><p>Kondisi operasional saat ini (WIB).</p></div></div><div id="availability" class="operation-area">Memuat…</div></section>
        <section class="card raw-card"><div class="raw-heading"><div><h2>Unit terlambat</h2><p>Tenggat efektif dan estimasi denda.</p></div></div><div id="late-vehicles" class="operation-area">Memuat…</div></section>
        <section class="card raw-card" id="data-mentah" aria-labelledby="raw-title">
          <div class="raw-heading"><div><h2 id="raw-title">Data Mentah</h2><p>Telusuri pengajuan dan pembayaran sumber grafik pada periode pilihan. Kas bersih pengajuan meliputi seluruh riwayat pembayaran pengajuan.</p></div></div>
          <div class="raw-toolbar">
            <div class="view-switch" aria-label="Jenis data">
              <button type="button" class="active" data-view="applications" aria-pressed="true">Pengajuan</button>
              <button type="button" data-view="payments" aria-pressed="false">Pembayaran</button>
            </div>
            <div class="search-field"><svg class="icon"><use href="#i-search"/></svg><input id="raw-search" type="search" placeholder="Cari kode atau mobil…" aria-label="Cari di data mentah"></div>
          </div>
          <div class="table-wrap" tabindex="0" aria-label="Tabel data mentah"><table><thead id="raw-table-head"></thead><tbody id="raw-table-body"></tbody></table></div>
          <div class="raw-pagination">
            <span id="raw-count" aria-live="polite"></span>
            <div><button type="button" class="button" id="raw-prev">Sebelumnya</button><button type="button" class="button" id="raw-next">Berikutnya</button></div>
          </div>
        </section>
        <footer class="page-footer">Sistem Basis Data dan Web <span>·</span> Data simulasi penyewaan</footer>
      </main>
    </div>
  </div>
</body>
</html>
