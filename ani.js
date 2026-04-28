/**
 * script.js — Nilai Gizi Dashboard
 * Fitur: CRUD produk, pencarian live, pagination,
 *        filter, detail panel, sort kolom, toast
 */

'use strict';

// ─────────────────────────────────────────────
// CONFIG   
// ─────────────────────────────────────────────
const API = {
  base:          'http://web_mbd.test/api',
  products:      'http://web_mbd.test/api/products',
  manufacturers: 'http://web_mbd.test/api/manufacturers',
  stats:         'http://web_mbd.test/api/stats',
  search:        'http://web_mbd.test/api/search',
};

// ─────────────────────────────────────────────
// STATE
// ─────────────────────────────────────────────
const state = {
  page:           1,
  limit:          20,
  totalPages:     1,
  total:          0,
  sortCol:        null,
  sortDir:        'asc',
  filterManufId:  null,
  manufacturers:  [],
  searchTimer:    null,
  editingId:      null,
};

// ─────────────────────────────────────────────
// DOM SHORTCUTS
// ─────────────────────────────────────────────
const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

// ─────────────────────────────────────────────
// HTTP HELPERS
// ─────────────────────────────────────────────
async function request(url, options = {}) {
  try {
    const res = await fetch(url, {
      headers: { 'Content-Type': 'application/json' },
      ...options,
    });
    const json = await res.json();
    if (!res.ok || !json.success) throw new Error(json.error || `HTTP ${res.status}`);
    return json.data;
  } catch (err) {
    throw err;
  }
}

const get    = (url)           => request(url);
const post   = (url, body)     => request(url, { method: 'POST',   body: JSON.stringify(body) });
const put    = (url, body)     => request(url, { method: 'PUT',    body: JSON.stringify(body) });
const del    = (url)           => request(url, { method: 'DELETE' });

// ─────────────────────────────────────────────
// TOAST NOTIFICATIONS
// ─────────────────────────────────────────────
function toast(message, type = 'success', duration = 3500) {
  const container = document.getElementById('toast-container');
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  const icons = { success: '✓', error: '✕', warn: '!' };
  el.innerHTML = `<span>${icons[type] ?? '•'}</span> ${message}`;
  container.appendChild(el);

  setTimeout(() => {
    el.classList.add('hiding');
    el.addEventListener('animationend', () => el.remove(), { once: true });
  }, duration);
}

// ─────────────────────────────────────────────
// MODAL HELPERS
// ─────────────────────────────────────────────
function openModal(id) {
  const overlay = document.getElementById(id);
  overlay.classList.add('open');
  const firstInput = overlay.querySelector('input, select, textarea');
  if (firstInput) setTimeout(() => firstInput.focus(), 100);
}

function closeModal(id) {
  document.getElementById(id).classList.remove('open');
}

document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    $$('.modal-overlay.open').forEach(m => m.classList.remove('open'));
    closeDetailPanel();
  }
});

// ─────────────────────────────────────────────
// SIDEBAR NAVIGATION
// ─────────────────────────────────────────────
function initNav() {
  $$('.nav-item[data-page]').forEach(btn => {
    btn.addEventListener('click', () => {
      $$('.nav-item').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const page = btn.dataset.page;
      $$('.page-section').forEach(s => s.classList.remove('active'));
      const target = document.getElementById(`page-${page}`);
      if (target) target.classList.add('active');
      if (page === 'products')      loadProducts();
      if (page === 'manufacturers') loadManufacturers();
      if (page === 'dashboard')     loadStats();
    });
  });

  const hamburger = document.getElementById('hamburger');
  const sidebar   = document.getElementById('sidebar');
  if (hamburger) {
    hamburger.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && e.target !== hamburger) {
        sidebar.classList.remove('open');
      }
    });
  }
}

// ─────────────────────────────────────────────
// TABS
// ─────────────────────────────────────────────
function initTabs() {
  $$('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const container = btn.closest('[data-tabs]');
      $$('.tab-btn', container).forEach(b => b.classList.remove('active'));
      $$('.tab-panel', container).forEach(p => p.classList.remove('active'));
      btn.classList.add('active');
      const panel = document.getElementById(btn.dataset.tab);
      if (panel) panel.classList.add('active');
    });
  });
}

// ─────────────────────────────────────────────
// STATS / DASHBOARD
// ─────────────────────────────────────────────
async function loadStats() {
  try {
    const data = await get(API.stats);

    setText('stat-total-products',      data.total_products?.toLocaleString('id') ?? '-');
    setText('stat-total-manufacturers', data.total_manufacturers?.toLocaleString('id') ?? '-');
    setText('stat-avg-kcal',            data.averages?.avg_kcal ?? '-');
    setText('stat-avg-protein',         data.averages?.avg_protein ?? '-');

    renderTopTable('top-calories-table', data.top_calories ?? [], [
      { key: 'product_name',      label: 'Produk' },
      { key: 'manufacturer_name', label: 'Produsen' },
      { key: 'energy_kcal',       label: 'Kalori (kcal)', mono: true },
    ]);

    renderTopTable('top-protein-table', data.top_protein ?? [], [
      { key: 'product_name',      label: 'Produk' },
      { key: 'manufacturer_name', label: 'Produsen' },
      { key: 'protein_g',         label: 'Protein (g)', mono: true },
    ]);

  } catch (err) {
    toast('Gagal memuat statistik: ' + err.message, 'error');
  }
}

function renderTopTable(tableId, rows, cols) {
  const table = document.getElementById(tableId);
  if (!table) return;
  const thead = table.querySelector('thead tr');
  const tbody = table.querySelector('tbody');
  thead.innerHTML = cols.map(c => `<th>${c.label}</th>`).join('');
  tbody.innerHTML = rows.map(row =>
    `<tr>${cols.map(c =>
      `<td class="${c.mono ? 'td-mono' : ''}">${row[c.key] ?? '-'}</td>`
    ).join('')}</tr>`
  ).join('');
}

function setText(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}

// ─────────────────────────────────────────────
// PRODUCTS — LIST
// ─────────────────────────────────────────────
async function loadProducts(page = state.page) {
  state.page = page;
  const tbody = document.getElementById('products-tbody');
  if (!tbody) return;

  tbody.innerHTML = Array(8).fill('').map(() => `
    <tr class="skeleton-row">
      <td><div class="skeleton skeleton-cell" style="width:30px"></div></td>
      <td><div class="skeleton skeleton-cell" style="width:180px"></div></td>
      <td><div class="skeleton skeleton-cell" style="width:140px"></div></td>
      <td><div class="skeleton skeleton-cell" style="width:60px"></div></td>
      <td><div class="skeleton skeleton-cell" style="width:80px"></div></td>
      <td><div class="skeleton skeleton-cell" style="width:80px"></div></td>
      <td><div class="skeleton skeleton-cell" style="width:80px"></div></td>
      <td><div class="skeleton skeleton-cell" style="width:70px"></div></td>
    </tr>
  `).join('');

  try {
    let url = `${API.products}?page=${state.page}&limit=${state.limit}`;
    if (state.filterManufId) url += `&manufacturer_id=${state.filterManufId}`;

    const data = await get(url);
    state.total      = data.total;
    state.totalPages = data.total_pages;

    renderProductsTable(data.items);
    renderPagination(data);
    setText('products-count', `${data.total.toLocaleString('id')} produk`);

  } catch (err) {
    tbody.innerHTML = `<tr><td colspan="8">
      <div class="empty-state">
        <div class="es-icon">⚠️</div>
        <div class="es-title">Gagal memuat data</div>
        <div class="es-sub">${err.message}</div>
      </div></td></tr>`;
    toast('Gagal memuat produk: ' + err.message, 'error');
  }
}

function renderProductsTable(items) {
  const tbody = document.getElementById('products-tbody');
  if (!items || items.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8">
      <div class="empty-state">
        <div class="es-icon">🥗</div>
        <div class="es-title">Tidak ada produk ditemukan</div>
        <div class="es-sub">Coba ubah filter atau tambah produk baru.</div>
      </div></td></tr>`;
    return;
  }

  tbody.innerHTML = items.map(p => {
    const kcal = p.energy_kcal    ?? '-';
    const prot = p.protein_g      ?? '-';
    const fat  = p.fat_g          ?? '-';
    const carb = p.carbohydrate_g ?? '-';
    return `
    <tr data-id="${p.product_id}">
      <td class="td-mono" style="color:var(--text-muted);font-size:0.78rem">#${p.product_id}</td>
      <td class="td-name"><span title="${escHtml(p.product_name)}">${escHtml(p.product_name)}</span></td>
      <td style="font-size:0.82rem;color:var(--text-secondary)">${escHtml(p.manufacturer_name ?? 'Tidak Diketahui')}</td>
      <td><span class="nut-badge kcal">⚡ ${kcal}</span></td>
      <td><span class="nut-badge prot">💪 ${prot}g</span></td>
      <td><span class="nut-badge fat">🧈 ${fat}g</span></td>
      <td><span class="nut-badge carb">🌾 ${carb}g</span></td>
      <td>
        <div class="action-group">
          <button class="btn btn-icon btn-sm" title="Detail" onclick="openDetailPanel(${p.product_id})">👁</button>
          <button class="btn btn-icon btn-sm" title="Edit"   onclick="openEditModal(${p.product_id})">✏️</button>
          <button class="btn btn-icon btn-sm" title="Hapus"  onclick="confirmDelete(${p.product_id}, '${escAttr(p.product_name)}')">🗑</button>
        </div>
      </td>
    </tr>`;
  }).join('');
}

// ─────────────────────────────────────────────
// PRODUCTS — DETAIL PANEL
// ─────────────────────────────────────────────
async function openDetailPanel(id) {
  const panel = document.getElementById('detail-panel');
  panel.classList.add('open');

  const nameEl  = $('#detail-product-name', panel);
  const manufEl = $('#detail-manufacturer',  panel);
  const bodyEl  = $('#detail-body',          panel);

  nameEl.textContent  = 'Memuat…';
  manufEl.textContent = '';
  bodyEl.innerHTML    = '<div style="padding:20px;color:var(--text-muted)">Memuat data…</div>';

  try {
    const p = await get(`${API.products}/${id}`);
    nameEl.textContent  = p.product_name;
    manufEl.textContent = `${p.manufacturer_name ?? '-'} · ${p.serving_size ?? '-'} per sajian`;

    bodyEl.innerHTML = `
      <div class="detail-section">
        <div class="detail-section-title">Nilai Gizi Utama</div>
        ${nutrientRow('Energi',       p.energy_kcal,    'kcal')}
        ${nutrientRow('Protein',      p.protein_g,      'g')}
        ${nutrientRow('Lemak Total',  p.fat_g,          'g')}
        ${nutrientRow('Karbohidrat',  p.carbohydrate_g, 'g')}
        ${nutrientRow('Gula',         p.sugar_g,        'g')}
        ${nutrientRow('Serat',        p.fiber_g,        'g')}
        ${nutrientRow('Natrium',      p.sodium_mg,      'mg')}
        ${nutrientRow('Lemak Jenuh',  p.lemak_jenuh,    'g')}
      </div>
      <div class="detail-section">
        <div class="detail-section-title">% AKG (Angka Kecukupan Gizi)</div>
        ${dvRow('Energi',      p.energy_percentage_dv)}
        ${dvRow('Protein',     p.protein_percentage_dv)}
        ${dvRow('Karbohidrat', p.carbohydrate_percentage_dv)}
        ${dvRow('Lemak',       p.fat_percentage_dv)}
        ${dvRow('Natrium',     p.sodium_percentage_dv)}
      </div>
      <div style="padding-top:8px;display:flex;gap:8px">
        <button class="btn btn-secondary btn-sm" onclick="openEditModal(${p.product_id})">✏️ Edit</button>
        <button class="btn btn-danger btn-sm"    onclick="confirmDelete(${p.product_id}, '${escAttr(p.product_name)}')">🗑 Hapus</button>
      </div>
    `;
  } catch (err) {
    bodyEl.innerHTML = `<div style="padding:20px;color:var(--danger)">Gagal memuat: ${err.message}</div>`;
  }
}

function closeDetailPanel() {
  document.getElementById('detail-panel')?.classList.remove('open');
}

function nutrientRow(label, val, unit) {
  const display = val !== null && val !== undefined ? val : '—';
  return `<div class="nutrient-row">
    <span class="nr-name">${label}</span>
    <span class="nr-value">${display}</span>
    <span class="nr-unit">${val !== null && val !== undefined ? unit : ''}</span>
  </div>`;
}

function dvRow(label, val) {
  const pct   = parseFloat(val) || 0;
  const color = pct > 50 ? 'danger' : pct > 25 ? 'warn' : '';
  return `<div class="nutrient-row">
    <span class="nr-name">${label}</span>
    <div class="progress-wrap">
      <div class="progress-bar">
        <div class="progress-fill ${color}" style="width:${Math.min(pct, 100)}%"></div>
      </div>
      <span class="progress-label">${pct}%</span>
    </div>
  </div>`;
}

// ─────────────────────────────────────────────
// PRODUCTS — ADD / EDIT MODAL
// ─────────────────────────────────────────────
async function openAddModal() {
  state.editingId = null;
  document.getElementById('modal-title').textContent = 'Tambah Produk Baru';
  document.getElementById('product-form').reset();
  await fillManufacturerDropdown('form-manufacturer');
  openModal('product-modal');
}

async function openEditModal(id) {
  state.editingId = id;
  document.getElementById('modal-title').textContent = `Edit Produk #${id}`;
  await fillManufacturerDropdown('form-manufacturer');

  try {
    const p = await get(`${API.products}/${id}`);
    setValue('form-name',         p.product_name);
    setValue('form-manufacturer', p.manufacturer_id);
    setValue('form-serving',      p.serving_size);
    setValue('form-kcal',         p.energy_kcal);
    setValue('form-prot',         p.protein_g);
    setValue('form-carb',         p.carbohydrate_g);
    setValue('form-fat',          p.fat_g);
    setValue('form-sugar',        p.sugar_g);
    setValue('form-sodium',       p.sodium_mg);
    setValue('form-fiber',        p.fiber_g);
    setValue('form-lj',           p.lemak_jenuh);
    setValue('form-dv-energy',    p.energy_percentage_dv);
    setValue('form-dv-prot',      p.protein_percentage_dv);
    setValue('form-dv-carb',      p.carbohydrate_percentage_dv);
    setValue('form-dv-fat',       p.fat_percentage_dv);
    setValue('form-dv-sodium',    p.sodium_percentage_dv);
    openModal('product-modal');
  } catch (err) {
    toast('Gagal memuat produk: ' + err.message, 'error');
  }
}

async function saveProduct() {
  const name = getValue('form-name').trim();
  if (!name) { toast('Nama produk wajib diisi.', 'warn'); return; }

  const body = {
    product_name:    name,
    manufacturer_id: getValue('form-manufacturer') || null,
    serving_size:    getValue('form-serving') || null,
    nutrition: {
      energy_kcal:    num('form-kcal'),
      protein_g:      num('form-prot'),
      carbohydrate_g: num('form-carb'),
      fat_g:          num('form-fat'),
      sugar_g:        num('form-sugar'),
      sodium_mg:      num('form-sodium'),
      fiber_g:        num('form-fiber'),
      lemak_jenuh:    num('form-lj'),
    },
    daily_values: {
      energy_percentage_dv:       num('form-dv-energy'),
      protein_percentage_dv:      num('form-dv-prot'),
      carbohydrate_percentage_dv: num('form-dv-carb'),
      fat_percentage_dv:          num('form-dv-fat'),
      sodium_percentage_dv:       num('form-dv-sodium'),
    },
  };

  const btn = document.getElementById('btn-save-product');
  btn.disabled = true;
  btn.textContent = 'Menyimpan…';

  try {
    if (state.editingId) {
      await put(`${API.products}/${state.editingId}`, body);
      toast('Produk berhasil diperbarui.');
    } else {
      await post(API.products, body);
      toast('Produk berhasil ditambahkan.', 'success');
    }
    closeModal('product-modal');
    loadProducts(state.editingId ? state.page : 1);
  } catch (err) {
    toast('Gagal menyimpan: ' + err.message, 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Simpan';
  }
}

// ─────────────────────────────────────────────
// PRODUCTS — DELETE
// ─────────────────────────────────────────────
function confirmDelete(id, name) {
  document.getElementById('delete-product-name').textContent = name;
  document.getElementById('btn-confirm-delete').onclick = () => deleteProduct(id);
  openModal('delete-modal');
}

async function deleteProduct(id) {
  const btn = document.getElementById('btn-confirm-delete');
  btn.disabled = true;
  btn.textContent = 'Menghapus…';

  try {
    await del(`${API.products}/${id}`);
    toast('Produk berhasil dihapus.');
    closeModal('delete-modal');
    closeDetailPanel();
    loadProducts(state.page);
  } catch (err) {
    toast('Gagal menghapus: ' + err.message, 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Hapus';
  }
}

// ─────────────────────────────────────────────
// PAGINATION
// ─────────────────────────────────────────────
function renderPagination(data) {
  const wrap = document.getElementById('pagination-wrap');
  if (!wrap) return;

  const { page, total_pages, total, limit } = data;
  const from = ((page - 1) * limit) + 1;
  const to   = Math.min(page * limit, total);

  const infoEl = wrap.querySelector('.pagination-info');
  const btnsEl = wrap.querySelector('.pagination-btns');
  if (infoEl) infoEl.textContent = `${from}–${to} dari ${total.toLocaleString('id')} produk`;

  if (!btnsEl) return;
  const pages = [];

  pages.push({ label: '←', action: () => loadProducts(page - 1), disabled: page <= 1 });

  const range = paginationRange(page, total_pages);
  range.forEach(p => {
    if (p === '…') {
      pages.push({ label: '…', action: null, disabled: true });
    } else {
      pages.push({ label: p, action: () => loadProducts(p), active: p === page });
    }
  });

  pages.push({ label: '→', action: () => loadProducts(page + 1), disabled: page >= total_pages });

  btnsEl.innerHTML = pages.map((p, i) => `
    <button class="pg-btn ${p.active ? 'active' : ''}"
            ${p.disabled ? 'disabled' : ''}
            data-pg-idx="${i}">
      ${p.label}
    </button>
  `).join('');

  $$('.pg-btn', btnsEl).forEach((btn, i) => {
    if (pages[i].action) btn.addEventListener('click', pages[i].action);
  });
}

function paginationRange(current, total) {
  if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
  if (current <= 4)        return [1, 2, 3, 4, 5, '…', total];
  if (current >= total-3)  return [1, '…', total-4, total-3, total-2, total-1, total];
  return [1, '…', current-1, current, current+1, '…', total];
}

// ─────────────────────────────────────────────
// TABLE SORTING
// ─────────────────────────────────────────────
function initTableSort() {
  $$('th[data-sort]').forEach(th => {
    th.addEventListener('click', () => {
      const col = th.dataset.sort;
      if (state.sortCol === col) {
        state.sortDir = state.sortDir === 'asc' ? 'desc' : 'asc';
      } else {
        state.sortCol = col;
        state.sortDir = 'asc';
      }
      $$('th[data-sort]').forEach(t => t.classList.remove('sort-asc', 'sort-desc'));
      th.classList.add(`sort-${state.sortDir}`);
      loadProducts(1);
    });
  });
}

// ─────────────────────────────────────────────
// MANUFACTURER FILTER
// ─────────────────────────────────────────────
async function initManufacturerFilter() {
  const sel = document.getElementById('filter-manufacturer');
  if (!sel) return;

  try {
    const list = await get(API.manufacturers);
    state.manufacturers = list;
    sel.innerHTML = `<option value="">Semua Produsen</option>` +
      list.map(m => `<option value="${m.manufacturer_id}">${escHtml(m.manufacturer_name)} (${m.total_products})</option>`).join('');
  } catch (e) {/* silently fail */}

  sel.addEventListener('change', () => {
    state.filterManufId = sel.value || null;
    loadProducts(1);
  });
}

async function fillManufacturerDropdown(selectId) {
  const sel = document.getElementById(selectId);
  if (!sel) return;
  if (state.manufacturers.length === 0) {
    try {
      state.manufacturers = await get(API.manufacturers);
    } catch (e) {/* silently fail */}
  }
  sel.innerHTML = `<option value="">— Pilih Produsen —</option>` +
    state.manufacturers.map(m =>
      `<option value="${m.manufacturer_id}">${escHtml(m.manufacturer_name)}</option>`
    ).join('');
}

// ─────────────────────────────────────────────
// MANUFACTURERS — LIST
// ─────────────────────────────────────────────
async function loadManufacturers() {
  const tbody = document.getElementById('manufacturers-tbody');
  if (!tbody) return;
  tbody.innerHTML = '<tr><td colspan="3" style="padding:20px;text-align:center;color:var(--text-muted)">Memuat…</td></tr>';

  try {
    const list = await get(API.manufacturers);
    state.manufacturers = list;

    tbody.innerHTML = list.map(m => `
      <tr>
        <td class="td-mono" style="color:var(--text-muted);font-size:0.78rem">#${m.manufacturer_id}</td>
        <td style="font-weight:600">${escHtml(m.manufacturer_name)}</td>
        <td class="td-mono">${m.total_products ?? 0}</td>
        <td>
          <div class="action-group">
            <button class="btn btn-icon btn-sm" onclick="openEditManufacturer(${m.manufacturer_id}, '${escAttr(m.manufacturer_name)}')">✏️</button>
            <button class="btn btn-icon btn-sm" onclick="deleteManufacturer(${m.manufacturer_id})">🗑</button>
          </div>
        </td>
      </tr>
    `).join('');

    setText('manufacturers-count', `${list.length} produsen`);
  } catch (err) {
    toast('Gagal memuat produsen: ' + err.message, 'error');
  }
}

async function openAddManufacturer() {
  document.getElementById('manuf-modal-title').textContent = 'Tambah Produsen';
  document.getElementById('form-manuf-id').value   = '';
  document.getElementById('form-manuf-name').value = '';
  openModal('manufacturer-modal');
}

function openEditManufacturer(id, name) {
  document.getElementById('manuf-modal-title').textContent = 'Edit Produsen';
  document.getElementById('form-manuf-id').value   = id;
  document.getElementById('form-manuf-name').value = name;
  openModal('manufacturer-modal');
}

async function saveManufacturer() {
  const id   = document.getElementById('form-manuf-id').value;
  const name = document.getElementById('form-manuf-name').value.trim();
  if (!name) { toast('Nama produsen wajib diisi.', 'warn'); return; }

  const btn = document.getElementById('btn-save-manufacturer');
  btn.disabled = true;
  btn.textContent = 'Menyimpan…';

  try {
    if (id) {
      await put(`${API.manufacturers}/${id}`, { manufacturer_name: name });
      toast('Produsen berhasil diperbarui.');
    } else {
      await post(API.manufacturers, { manufacturer_name: name });
      toast('Produsen berhasil ditambahkan.');
    }
    closeModal('manufacturer-modal');
    loadManufacturers();
    state.manufacturers = [];
  } catch (err) {
    toast('Gagal menyimpan: ' + err.message, 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Simpan';
  }
}

async function deleteManufacturer(id) {
  if (!confirm('Hapus produsen ini? Aksi tidak bisa dibatalkan.')) return;
  try {
    await del(`${API.manufacturers}/${id}`);
    toast('Produsen berhasil dihapus.');
    loadManufacturers();
    state.manufacturers = [];
  } catch (err) {
    toast(err.message, 'error');
  }
}

// ─────────────────────────────────────────────
// LIVE SEARCH
// ─────────────────────────────────────────────
function initSearch() {
  const input   = document.getElementById('search-input');
  const results = document.getElementById('search-results');
  if (!input || !results) return;

  input.addEventListener('input', () => {
    clearTimeout(state.searchTimer);
    const q = input.value.trim();
    if (q.length < 2) { results.classList.remove('visible'); return; }
    state.searchTimer = setTimeout(() => runSearch(q), 350);
  });

  input.addEventListener('focus', () => {
    if (input.value.trim().length >= 2) results.classList.add('visible');
  });

  document.addEventListener('click', (e) => {
    if (!input.contains(e.target) && !results.contains(e.target)) {
      results.classList.remove('visible');
    }
  });
}

async function runSearch(q) {
  const results = document.getElementById('search-results');
  results.innerHTML = '<div style="padding:12px 16px;color:var(--text-muted);font-size:0.83rem">Mencari…</div>';
  results.classList.add('visible');

  try {
    const data = await get(`${API.search}?q=${encodeURIComponent(q)}&limit=8`);
    if (!data.items || data.items.length === 0) {
      results.innerHTML = '<div style="padding:16px;text-align:center;color:var(--text-muted);font-size:0.83rem">Tidak ada hasil untuk "<strong>' + escHtml(q) + '</strong>"</div>';
      return;
    }
    results.innerHTML = data.items.map(p => `
      <div class="search-result-item" onclick="openDetailPanel(${p.product_id}); document.getElementById('search-results').classList.remove('visible')">
        <div class="sri-name">${highlightMatch(escHtml(p.product_name), q)}</div>
        <div class="sri-meta">
          ${escHtml(p.manufacturer_name ?? '-')} · ${p.serving_size ?? '-'}
          <span class="sri-kcal">${p.energy_kcal ?? '-'} kcal</span>
        </div>
      </div>
    `).join('') +
    (data.total > 8 ? `<div style="padding:10px 16px;font-size:0.78rem;color:var(--text-muted);border-top:1px solid var(--border-light)">+${data.total - 8} hasil lainnya</div>` : '');

  } catch (err) {
    results.innerHTML = `<div style="padding:12px 16px;color:var(--danger);font-size:0.83rem">Error: ${err.message}</div>`;
  }
}

function highlightMatch(text, q) {
  const re = new RegExp(`(${q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
  return text.replace(re, '<mark style="background:var(--accent-light);color:var(--accent);border-radius:2px">$1</mark>');
}

// ─────────────────────────────────────────────
// UTILITY HELPERS
// ─────────────────────────────────────────────
function escHtml(str) {
  if (str == null) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function escAttr(str) {
  if (str == null) return '';
  return String(str).replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function getValue(id)      { return document.getElementById(id)?.value ?? ''; }
function setValue(id, val) { const el = document.getElementById(id); if (el) el.value = val ?? ''; }
function num(id)           { const v = parseFloat(getValue(id)); return isNaN(v) ? null : v; }

// ─────────────────────────────────────────────
// EXPORT CSV
// ─────────────────────────────────────────────
async function exportCSV() {
  toast('Mempersiapkan ekspor…', 'success');
  try {
    const data = await get(`${API.products}?page=1&limit=9999`);
    const cols = ['product_id','product_name','manufacturer_name','serving_size',
                  'energy_kcal','protein_g','fat_g','carbohydrate_g'];
    const header = cols.join(',');
    const rows   = data.items.map(r =>
      cols.map(c => `"${String(r[c] ?? '').replace(/"/g, '""')}"`).join(',')
    );
    const csv  = [header, ...rows].join('\n');
    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href = url; a.download = 'nilai-gizi.csv'; a.click();
    URL.revokeObjectURL(url);
    toast('Ekspor CSV berhasil.');
  } catch (err) {
    toast('Gagal ekspor: ' + err.message, 'error');
  }
}

// ─────────────────────────────────────────────
// PER PAGE SELECTOR
// ─────────────────────────────────────────────
function initPerPage() {
  const sel = document.getElementById('per-page-select');
  if (!sel) return;
  sel.addEventListener('change', () => {
    state.limit = parseInt(sel.value);
    loadProducts(1);
  });
}

// ─────────────────────────────────────────────
// INIT
// ─────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initNav();
  initTabs();
  initSearch();
  initTableSort();
  initManufacturerFilter();
  initPerPage();

  loadStats();
  loadProducts(1);

  document.getElementById('btn-add-product')?.addEventListener('click', openAddModal);
  document.getElementById('btn-save-product')?.addEventListener('click', saveProduct);
  document.getElementById('btn-add-manufacturer')?.addEventListener('click', openAddManufacturer);
  document.getElementById('btn-save-manufacturer')?.addEventListener('click', saveManufacturer);
  document.getElementById('btn-export-csv')?.addEventListener('click', exportCSV);
  document.getElementById('btn-close-detail')?.addEventListener('click', closeDetailPanel);

  $$('[data-close-modal]').forEach(btn => {
    btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
  });
});