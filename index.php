<?php
/**
 * index.php — Nilai Gizi Dashboard
 * Frontend utama yang menggunakan controller.php sebagai API backend
 * Struktur folder Laragon: WEB_MBD/
 *   ├── index.php
 *   ├── controller.php
 *   ├── ani.js
 *   ├── style.css
 *   └── .htaccess  (untuk rewrite /api/* → controller.php)
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Nilai Gizi · Dashboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />

  <style>
    /* ── PAGE-LOAD ANIMATION ───────────────────────────── */
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(16px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .sidebar       { animation: fadeUp .45s ease both; }
    .topbar        { animation: fadeUp .45s .08s ease both; }
    .page-body     { animation: fadeUp .45s .16s ease both; }

    /* ── HAMBURGER BUTTON (mobile) ─────────────────────── */
    .hamburger {
      display: none;
      background: none;
      border: none;
      cursor: pointer;
      padding: 6px;
      color: var(--text-primary);
      font-size: 22px;
      line-height: 1;
    }
    @media (max-width: 900px) {
      .hamburger { display: block; }
    }

    /* ── ACTIVE PAGE SECTION ───────────────────────────── */
    .page-section          { display: none; }
    .page-section.active   { display: block; }

    /* ── DASHBOARD GRID (top tables) ────────────────────── */
    .dash-tables {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
      margin-top: 24px;
    }
    @media (max-width: 900px) {
      .dash-tables { grid-template-columns: 1fr; }
    }

    /* ── MINI TABLE inside stat card ────────────────────── */
    .mini-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
    .mini-table thead th {
      background: var(--bg);
      padding: 8px 12px;
      text-align: left;
      font-size: 0.68rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .07em;
      color: var(--text-muted);
      border-bottom: 1px solid var(--border);
    }
    .mini-table tbody tr { border-bottom: 1px solid var(--border-light); transition: background var(--transition); }
    .mini-table tbody tr:last-child { border-bottom: none; }
    .mini-table tbody tr:hover { background: var(--bg); }
    .mini-table td { padding: 8px 12px; color: var(--text-primary); }
    .mini-table td.td-mono {
      font-family: var(--font-mono);
      color: var(--accent);
      font-weight: 600;
      font-size: 0.8rem;
    }

    /* ── PER PAGE SELECTOR ──────────────────────────────── */
    .per-page-wrap {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 0.8rem;
      color: var(--text-muted);
    }

    /* ── FORM TAB (product modal) ───────────────────────── */
    .modal-tabs {
      display: flex;
      border-bottom: 1px solid var(--border-light);
      margin-bottom: 16px;
      gap: 2px;
    }
    .modal-tab-btn {
      padding: 8px 16px;
      font-size: 0.83rem;
      font-weight: 600;
      font-family: var(--font-body);
      background: none;
      border: none;
      cursor: pointer;
      color: var(--text-muted);
      border-bottom: 2px solid transparent;
      margin-bottom: -1px;
      transition: all var(--transition);
    }
    .modal-tab-btn:hover { color: var(--text-primary); }
    .modal-tab-btn.active { color: var(--accent); border-bottom-color: var(--accent); }
    .modal-tab-panel { display: none; }
    .modal-tab-panel.active { display: block; }

    /* ── DETAIL PANEL close btn ─────────────────────────── */
    #btn-close-detail {
      position: absolute;
      top: 18px; right: 18px;
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
      padding: 5px 10px;
      font-size: 0.78rem;
      cursor: pointer;
      color: var(--text-muted);
      transition: all var(--transition);
    }
    #btn-close-detail:hover { background: var(--border-light); color: var(--text-primary); }
    .detail-header { position: relative; }

    /* ── BADGE: Manufacturers count ─────────────────────── */
    .section-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: var(--accent-light);
      color: var(--accent);
      font-size: 0.75rem;
      font-weight: 700;
      padding: 4px 12px;
      border-radius: 99px;
    }

    /* ── EMPTY PLACEHOLDER for tables ───────────────────── */
    .placeholder-row td {
      text-align: center;
      padding: 48px 16px;
      color: var(--text-muted);
      font-size: 0.88rem;
    }
  </style>
</head>

<body>
<div class="app-layout">

  <!-- ════════════════════════════════════════════════════
       SIDEBAR
       ════════════════════════════════════════════════════ -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <div class="logo-icon">🥗</div>
      <div>
        <div class="logo-text">NilaiGizi</div>
        <div class="logo-sub">Food Nutrition DB</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-label">Menu Utama</div>

      <button class="nav-item active" data-page="dashboard">
        <span class="nav-icon">📊</span> Dashboard
      </button>
      <button class="nav-item" data-page="products">
        <span class="nav-icon">🏷️</span> Produk
        <span class="nav-badge" id="sidebar-product-count">…</span>
      </button>
      <button class="nav-item" data-page="manufacturers">
        <span class="nav-icon">🏭</span> Produsen
      </button>

      <div class="nav-label" style="margin-top:12px">Aksi Cepat</div>
      <button class="nav-item" onclick="openAddModal()">
        <span class="nav-icon">➕</span> Tambah Produk
      </button>
      <button class="nav-item" onclick="exportCSV()">
        <span class="nav-icon">⬇️</span> Ekspor CSV
      </button>
    </nav>

    <div class="sidebar-footer">
      Dataset · 1.651 produk makanan Indonesia
    </div>
  </aside>

  <!-- ════════════════════════════════════════════════════
       MAIN CONTENT
       ════════════════════════════════════════════════════ -->
  <div class="main-content">

    <!-- ── TOPBAR ──────────────────────────────────────── -->
    <header class="topbar">
      <button class="hamburger" id="hamburger" aria-label="Menu">☰</button>

      <div>
        <div class="topbar-title">Nilai Gizi Dashboard</div>
        <div class="topbar-breadcrumb">Data Nutrisi Produk Makanan Indonesia</div>
      </div>

      <div class="topbar-spacer"></div>

      <div class="topbar-actions">
        <!-- Live Search -->
        <div class="search-bar">
          <span class="search-icon">🔍</span>
          <input
            type="text"
            id="search-input"
            placeholder="Cari produk atau produsen…"
            autocomplete="off"
          />
          <div class="search-results" id="search-results"></div>
        </div>

        <button class="btn btn-primary" onclick="openAddModal()">
          + Tambah Produk
        </button>
      </div>
    </header>

    <!-- ── PAGE BODY ────────────────────────────────────── -->
    <div class="page-body">

      <!-- ══════════════════════════════════════
           HALAMAN: DASHBOARD
           ══════════════════════════════════════ -->
      <section class="page-section active" id="page-dashboard">
        <div class="page-header">
          <div>
            <h1>📊 Dashboard</h1>
            <p>Ringkasan statistik data nilai gizi produk makanan.</p>
          </div>
        </div>

        <!-- Stat Cards -->
        <div class="stats-grid">
          <div class="stat-card green">
            <div class="sc-label">Total Produk</div>
            <div class="sc-value" id="stat-total-products">—</div>
            <div class="sc-unit">item dalam database</div>
            <span class="sc-icon">🏷️</span>
          </div>
          <div class="stat-card blue">
            <div class="sc-label">Total Produsen</div>
            <div class="sc-value" id="stat-total-manufacturers">—</div>
            <div class="sc-unit">perusahaan</div>
            <span class="sc-icon">🏭</span>
          </div>
          <div class="stat-card orange">
            <div class="sc-label">Rata-rata Kalori</div>
            <div class="sc-value" id="stat-avg-kcal">—</div>
            <div class="sc-unit">kcal per produk</div>
            <span class="sc-icon">⚡</span>
          </div>
          <div class="stat-card red">
            <div class="sc-label">Rata-rata Protein</div>
            <div class="sc-value" id="stat-avg-protein">—</div>
            <div class="sc-unit">gram per produk</div>
            <span class="sc-icon">💪</span>
          </div>
        </div>

        <!-- Top Tables -->
        <div class="dash-tables">
          <div class="table-card">
            <div class="table-toolbar">
              <span class="tt-title">⚡ Top 5 Kalori Tertinggi</span>
            </div>
            <div class="table-wrap">
              <table class="mini-table" id="top-calories-table">
                <thead><tr></tr></thead>
                <tbody><tr class="placeholder-row"><td colspan="3">Memuat…</td></tr></tbody>
              </table>
            </div>
          </div>

          <div class="table-card">
            <div class="table-toolbar">
              <span class="tt-title">💪 Top 5 Protein Tertinggi</span>
            </div>
            <div class="table-wrap">
              <table class="mini-table" id="top-protein-table">
                <thead><tr></tr></thead>
                <tbody><tr class="placeholder-row"><td colspan="3">Memuat…</td></tr></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

      <!-- ══════════════════════════════════════
           HALAMAN: PRODUK
           ══════════════════════════════════════ -->
      <section class="page-section" id="page-products">
        <div class="page-header">
          <div>
            <h1>🏷️ Daftar Produk</h1>
            <p>Kelola data produk, nilai gizi, dan % AKG.</p>
          </div>
          <div style="display:flex;gap:10px;flex-wrap:wrap">
            <button class="btn btn-secondary" onclick="exportCSV()">⬇️ Ekspor CSV</button>
            <button class="btn btn-primary" id="btn-add-product">+ Tambah Produk</button>
          </div>
        </div>

        <div class="table-card">
          <div class="table-toolbar">
            <span class="tt-title">Produk</span>
            <span class="tt-count" id="products-count">—</span>

            <!-- Filter Produsen -->
            <select class="filter-select" id="filter-manufacturer">
              <option value="">Semua Produsen</option>
            </select>

            <div class="tt-spacer"></div>

            <!-- Per page -->
            <div class="per-page-wrap">
              Tampilkan
              <select class="filter-select" id="per-page-select" style="width:auto">
                <option value="20" selected>20</option>
                <option value="50">50</option>
                <option value="100">100</option>
              </select>
              baris
            </div>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th data-sort="product_id">#</th>
                  <th data-sort="product_name">Nama Produk</th>
                  <th>Produsen</th>
                  <th data-sort="energy_kcal">Kalori</th>
                  <th data-sort="protein_g">Protein</th>
                  <th data-sort="fat_g">Lemak</th>
                  <th data-sort="carbohydrate_g">Karbohidrat</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="products-tbody">
                <tr class="placeholder-row">
                  <td colspan="8">Memuat data…</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div class="pagination" id="pagination-wrap">
            <span class="pagination-info"></span>
            <div class="pagination-btns"></div>
          </div>
        </div>
      </section>

      <!-- ══════════════════════════════════════
           HALAMAN: PRODUSEN
           ══════════════════════════════════════ -->
      <section class="page-section" id="page-manufacturers">
        <div class="page-header">
          <div>
            <h1>🏭 Daftar Produsen</h1>
            <p>Kelola data produsen / perusahaan makanan.</p>
          </div>
          <button class="btn btn-primary" id="btn-add-manufacturer">+ Tambah Produsen</button>
        </div>

        <div class="table-card">
          <div class="table-toolbar">
            <span class="tt-title">Produsen</span>
            <span class="tt-count" id="manufacturers-count">—</span>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Nama Produsen</th>
                  <th>Jumlah Produk</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="manufacturers-tbody">
                <tr class="placeholder-row">
                  <td colspan="4">Pilih menu Produsen untuk memuat data.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

    </div><!-- /page-body -->
  </div><!-- /main-content -->

  <!-- ════════════════════════════════════════════════════
       DETAIL PANEL (slide dari kanan)
       ════════════════════════════════════════════════════ -->
  <aside class="detail-panel" id="detail-panel">
    <div class="detail-header">
      <button id="btn-close-detail">✕ Tutup</button>
      <h3 id="detail-product-name">—</h3>
      <div class="detail-sub" id="detail-manufacturer">—</div>
    </div>
    <div class="detail-body" id="detail-body">
      Pilih produk untuk melihat detail.
    </div>
  </aside>

</div><!-- /app-layout -->


<!-- ══════════════════════════════════════════════════════════
     MODAL: TAMBAH / EDIT PRODUK
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="product-modal">
  <div class="modal">
    <div class="modal-header">
      <h2 id="modal-title">Tambah Produk Baru</h2>
      <button class="btn btn-icon" data-close-modal="product-modal">✕</button>
    </div>
    <div class="modal-body">

      <!-- Tab navigasi di dalam modal -->
      <div class="modal-tabs" data-tabs="product-form-tabs">
        <button class="modal-tab-btn active" data-tab="tab-basic">📝 Info Dasar</button>
        <button class="modal-tab-btn" data-tab="tab-nutrition">🧪 Nilai Gizi</button>
        <button class="modal-tab-btn" data-tab="tab-dv">📏 % AKG</button>
      </div>

      <!-- Tab: Info Dasar -->
      <div class="modal-tab-panel active" id="tab-basic">
        <div class="form-section">
          <div class="form-grid one-col">
            <div class="field">
              <label for="form-name">Nama Produk <span style="color:var(--danger)">*</span></label>
              <input type="text" id="form-name" placeholder="cth. Indomie Goreng Rendang" />
            </div>
          </div>
          <div class="form-grid" style="margin-top:12px">
            <div class="field">
              <label for="form-manufacturer">Produsen</label>
              <select id="form-manufacturer">
                <option value="">— Pilih Produsen —</option>
              </select>
            </div>
            <div class="field">
              <label for="form-serving">Ukuran Sajian</label>
              <input type="text" id="form-serving" placeholder="cth. 85 g" />
            </div>
          </div>
        </div>
      </div>

      <!-- Tab: Nilai Gizi -->
      <div class="modal-tab-panel" id="tab-nutrition">
        <div class="form-section">
          <div class="form-section-title">Nilai Gizi per Sajian</div>
          <div class="form-grid">
            <div class="field field-unit">
              <label for="form-kcal">Energi</label>
              <input type="number" id="form-kcal" placeholder="0" step="any" min="0" />
              <span class="unit-label">kcal</span>
            </div>
            <div class="field field-unit">
              <label for="form-prot">Protein</label>
              <input type="number" id="form-prot" placeholder="0" step="any" min="0" />
              <span class="unit-label">g</span>
            </div>
            <div class="field field-unit">
              <label for="form-carb">Karbohidrat</label>
              <input type="number" id="form-carb" placeholder="0" step="any" min="0" />
              <span class="unit-label">g</span>
            </div>
            <div class="field field-unit">
              <label for="form-fat">Lemak Total</label>
              <input type="number" id="form-fat" placeholder="0" step="any" min="0" />
              <span class="unit-label">g</span>
            </div>
            <div class="field field-unit">
              <label for="form-sugar">Gula</label>
              <input type="number" id="form-sugar" placeholder="0" step="any" min="0" />
              <span class="unit-label">g</span>
            </div>
            <div class="field field-unit">
              <label for="form-sodium">Natrium</label>
              <input type="number" id="form-sodium" placeholder="0" step="any" min="0" />
              <span class="unit-label">mg</span>
            </div>
            <div class="field field-unit">
              <label for="form-fiber">Serat Pangan</label>
              <input type="number" id="form-fiber" placeholder="0" step="any" min="0" />
              <span class="unit-label">g</span>
            </div>
            <div class="field field-unit">
              <label for="form-lj">Lemak Jenuh</label>
              <input type="number" id="form-lj" placeholder="0" step="any" min="0" />
              <span class="unit-label">g</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab: % AKG -->
      <div class="modal-tab-panel" id="tab-dv">
        <div class="form-section">
          <div class="form-section-title">% Angka Kecukupan Gizi (AKG)</div>
          <div class="form-grid">
            <div class="field field-unit">
              <label for="form-dv-energy">% Energi</label>
              <input type="number" id="form-dv-energy" placeholder="0" step="any" min="0" />
              <span class="unit-label">%</span>
            </div>
            <div class="field field-unit">
              <label for="form-dv-prot">% Protein</label>
              <input type="number" id="form-dv-prot" placeholder="0" step="any" min="0" />
              <span class="unit-label">%</span>
            </div>
            <div class="field field-unit">
              <label for="form-dv-carb">% Karbohidrat</label>
              <input type="number" id="form-dv-carb" placeholder="0" step="any" min="0" />
              <span class="unit-label">%</span>
            </div>
            <div class="field field-unit">
              <label for="form-dv-fat">% Lemak</label>
              <input type="number" id="form-dv-fat" placeholder="0" step="any" min="0" />
              <span class="unit-label">%</span>
            </div>
            <div class="field field-unit">
              <label for="form-dv-sodium">% Natrium</label>
              <input type="number" id="form-dv-sodium" placeholder="0" step="any" min="0" />
              <span class="unit-label">%</span>
            </div>
          </div>
        </div>
      </div>

    </div><!-- /modal-body -->
    <div class="modal-footer">
      <button class="btn btn-secondary" data-close-modal="product-modal">Batal</button>
      <button class="btn btn-primary" id="btn-save-product">Simpan</button>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     MODAL: TAMBAH / EDIT PRODUSEN
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="manufacturer-modal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header">
      <h2 id="manuf-modal-title">Tambah Produsen</h2>
      <button class="btn btn-icon" data-close-modal="manufacturer-modal">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="form-manuf-id" />
      <div class="field">
        <label for="form-manuf-name">Nama Produsen <span style="color:var(--danger)">*</span></label>
        <input type="text" id="form-manuf-name" placeholder="cth. PT. Indofood CBP Sukses Makmur" />
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" data-close-modal="manufacturer-modal">Batal</button>
      <button class="btn btn-primary" id="btn-save-manufacturer">Simpan</button>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     MODAL: KONFIRMASI HAPUS
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="delete-modal">
  <div class="modal" style="max-width:420px">
    <div class="modal-header">
      <h2 style="color:var(--danger)">🗑 Konfirmasi Hapus</h2>
      <button class="btn btn-icon" data-close-modal="delete-modal">✕</button>
    </div>
    <div class="modal-body">
      <p style="color:var(--text-secondary);line-height:1.6">
        Apakah Anda yakin ingin menghapus produk:
      </p>
      <p style="font-weight:700;margin-top:8px;font-size:0.95rem" id="delete-product-name">—</p>
      <p style="color:var(--text-muted);font-size:0.83rem;margin-top:6px">
        Aksi ini tidak dapat dibatalkan. Data nilai gizi dan % AKG juga akan dihapus.
      </p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" data-close-modal="delete-modal">Batal</button>
      <button class="btn btn-danger" id="btn-confirm-delete">Hapus</button>
    </div>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════
     TOAST CONTAINER
     ══════════════════════════════════════════════════════════ -->
<div class="toast-container" id="toast-container"></div>


<!-- ══════════════════════════════════════════════════════════
     SCRIPTS
     ══════════════════════════════════════════════════════════ -->
<script>
/* ── MODAL TAB INIT (inside product form) ─────────────────── */
document.querySelectorAll('.modal-tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const container = btn.closest('[data-tabs]') || btn.parentElement;
    container.querySelectorAll('.modal-tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const targetId = btn.dataset.tab;
    document.querySelectorAll('.modal-tab-panel').forEach(p => p.classList.remove('active'));
    document.getElementById(targetId)?.classList.add('active');
  });
});

/* ── UPDATE SIDEBAR BADGE ──────────────────────────────────── */
function updateSidebarBadge(total) {
  const el = document.getElementById('sidebar-product-count');
  if (el && total !== undefined) el.textContent = total.toLocaleString('id');
}

/* Override loadProducts to also update badge */
const _origLoadStats = typeof loadStats === 'function' ? loadStats : null;
</script>

<script src="ani.js"></script>

<script>
/* ── POST-SCRIPT: hook badge update ──────────────────────── */
const _origRenderPagination = renderPagination;
window.renderPagination = function(data) {
  _origRenderPagination(data);
  if (data && data.total !== undefined) updateSidebarBadge(data.total);
};

/* ── INITIAL PAGE LOAD ───────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  // Show dashboard on load (nav init is in script.js)
  loadStats();
  loadProducts(1);
});
</script>

</body>
</html>

<?php
/*
 * ─────────────────────────────────────────────────────────────
 * CATATAN SETUP — LARAGON
 * ─────────────────────────────────────────────────────────────
 *
 * Struktur folder (Laragon → www/WEB_MBD/):
 *
 *   WEB_MBD/
 *   ├── index.php         ← file ini
 *   ├── controller.php    ← REST API handler
 *   ├── ani.js            ← logika frontend
 *   ├── style.css         ← styling
 *   └── .htaccess         ← route /api/* ke controller.php
 *
 * ── .htaccess (buat file ini di WEB_MBD/) ─────────────────
 *
 *   Options -Indexes
 *   RewriteEngine On
 *   RewriteCond %{REQUEST_FILENAME} !-f
 *   RewriteCond %{REQUEST_FILENAME} !-d
 *   RewriteRule ^api/(.*)$ controller.php [QSA,L]
 *
 * ── Aktifkan mod_rewrite di Laragon ───────────────────────
 *   1. Buka Laragon → Menu → Apache → httpd.conf
 *   2. Pastikan baris ini TIDAK dikomentari:
 *      LoadModule rewrite_module modules/mod_rewrite.so
 *   3. Restart Apache via Laragon
 *
 * ── Akses aplikasi ────────────────────────────────────────
 *   http://localhost/WEB_MBD/
 *   (atau domain virtual host Laragon jika sudah dikonfigurasi)
 *
 * ── Pastikan DB credentials benar di controller.php ───────
 *   define('DB_HOST', 'localhost');
 *   define('DB_PORT', '5432');
 *   define('DB_NAME', 'nilai_gizi_db');
 *   define('DB_USER', 'postgres');
 *   define('DB_PASS', 'password');
 *
 * ── Import database ───────────────────────────────────────
 *   psql -U postgres -d nilai_gizi_db -f semik.sql
 *   (atau gunakan pgAdmin / DBeaver untuk import semik.sql)
 * ─────────────────────────────────────────────────────────────
 */
?>