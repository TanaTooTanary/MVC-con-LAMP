const API_URLS = '../api/urls.php';

const state = {
  urls: [],
  selectedId: null,
};

const els = {
  form: document.getElementById('create-form'),
  input: document.getElementById('originalUrl'),
  feedback: document.getElementById('feedback'),
  refreshBtn: document.getElementById('refresh-btn'),
  list: document.getElementById('url-list'),
  detailEmpty: document.getElementById('detail-empty'),
  detailContent: document.getElementById('detail-content'),
  dOriginal: document.getElementById('d-original'),
  dShort: document.getElementById('d-short'),
  dCreated: document.getElementById('d-created'),
  dTotal: document.getElementById('d-total'),
  countryList: document.getElementById('country-list'),
  chart: document.getElementById('chart'),
};

init();

function init() {
  els.form.addEventListener('submit', onCreate);
  els.refreshBtn.addEventListener('click', loadUrls);
  loadUrls();
}

async function onCreate(event) {
  event.preventDefault();

  const originalUrl = els.input.value.trim();
  if (!originalUrl) {
    showFeedback('Debe ingresar una URL.', true);
    return;
  }

  try {
    const res = await fetch(API_URLS, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ originalUrl }),
    });

    const payload = await res.json();
    if (!res.ok) {
      showFeedback(payload.error || 'No se pudo crear la URL corta.', true);
      return;
    }

    els.input.value = '';
    showFeedback(`URL corta creada: ${payload.shortUrl}`);

    await loadUrls();
    state.selectedId = payload.id;
    render();
  } catch (error) {
    showFeedback('Error de red al crear la URL.', true);
  }
}

async function loadUrls() {
  try {
    const res = await fetch(API_URLS, { headers: { Accept: 'application/json' } });
    const payload = await res.json();

    if (!res.ok || !Array.isArray(payload)) {
      throw new Error('Respuesta invalida');
    }

    state.urls = payload;

    if (state.selectedId !== null) {
      const exists = state.urls.some((url) => url.id === state.selectedId);
      if (!exists) {
        state.selectedId = null;
      }
    }

    render();
  } catch (error) {
    showFeedback('No se pudieron cargar las URLs.', true);
  }
}

function render() {
  renderList();
  renderDetail();
}

function renderList() {
  if (!state.urls.length) {
    els.list.innerHTML = '<div class="empty-state">No hay URLs registradas todavía.</div>';
    return;
  }

  els.list.innerHTML = '';

  state.urls.forEach((url) => {
    const card = document.createElement('article');
    card.className = 'url-item';
    if (url.id === state.selectedId) {
      card.classList.add('active');
    }

    card.innerHTML = `
      <div class="url-original">${escapeHtml(url.originalUrl)}</div>
      <div class="url-short">
        <a href="${escapeHtml(url.shortUrl)}" target="_blank" rel="noopener noreferrer">${escapeHtml(url.shortUrl)}</a>
      </div>
      <div class="url-meta">Creada: ${formatDate(url.createdAt)} | Clics: ${Number(url.clicks || 0)}</div>
    `;

    const link = card.querySelector('a');
    link.addEventListener('click', (event) => onShortLinkClick(event, url.id));

    card.addEventListener('click', () => {
      state.selectedId = url.id;
      render();
    });

    els.list.appendChild(card);
  });
}

async function onShortLinkClick(event, urlId) {
  event.stopPropagation();

  setTimeout(async () => {
    await loadUrls();
    state.selectedId = urlId;
    render();
  }, 1200);
}

function renderDetail() {
  const selected = state.urls.find((url) => url.id === state.selectedId);

  if (!selected) {
    els.detailEmpty.classList.remove('hidden');
    els.detailContent.classList.add('hidden');
    return;
  }

  els.detailEmpty.classList.add('hidden');
  els.detailContent.classList.remove('hidden');

  els.dOriginal.textContent = selected.originalUrl;
  els.dShort.textContent = selected.shortUrl;
  els.dShort.href = selected.shortUrl;
  els.dCreated.textContent = formatDate(selected.createdAt);
  els.dTotal.textContent = String((selected.accesses || []).length);

  renderCountries(selected.accesses || []);
  renderDailyChart(selected.accesses || []);
}

function renderCountries(accesses) {
  const map = new Map();

  accesses.forEach((item) => {
    const key = item.country || 'Unknown';
    map.set(key, (map.get(key) || 0) + 1);
  });

  const rows = Array.from(map.entries()).sort((a, b) => b[1] - a[1]);

  if (!rows.length) {
    els.countryList.innerHTML = '<li>Sin accesos registrados.</li>';
    return;
  }

  els.countryList.innerHTML = rows
    .map(([country, count]) => `<li>${escapeHtml(country)}: ${count} acceso${count === 1 ? '' : 's'}</li>`)
    .join('');
}

function renderDailyChart(accesses) {
  const dayMap = new Map();

  accesses.forEach((item) => {
    if (!item.accessedAt) return;

    const date = new Date(item.accessedAt);
    if (Number.isNaN(date.getTime())) return;

    const label = date.toISOString().slice(0, 10);
    dayMap.set(label, (dayMap.get(label) || 0) + 1);
  });

  const rows = Array.from(dayMap.entries()).sort((a, b) => a[0].localeCompare(b[0]));

  if (!rows.length) {
    els.chart.innerHTML = '<div class="chart-empty">No hay datos para mostrar.</div>';
    return;
  }

  const values = rows.map((r) => r[1]);
  const maxVal = Math.max(...values, 1);

  const width = 520;
  const height = 170;
  const padX = 30;
  const padY = 20;
  const usableW = width - padX * 2;
  const usableH = height - padY * 2;

  const points = rows.map((row, idx) => {
    const x = rows.length === 1
      ? width / 2
      : padX + (idx / (rows.length - 1)) * usableW;
    const y = padY + usableH - (row[1] / maxVal) * usableH;
    return `${x.toFixed(2)},${y.toFixed(2)}`;
  });

  const labels = rows
    .map((row, idx) => {
      const x = rows.length === 1 ? width / 2 : padX + (idx / (rows.length - 1)) * usableW;
      return `<text x="${x.toFixed(2)}" y="164" text-anchor="middle" font-size="10" fill="#4b5563">${row[0].slice(5)}</text>`;
    })
    .join('');

  els.chart.innerHTML = `
    <svg viewBox="0 0 ${width} ${height}" width="100%" height="170" role="img" aria-label="Accesos por dia">
      <line x1="${padX}" y1="${height - padY}" x2="${width - padX}" y2="${height - padY}" stroke="#d1d5db" />
      <line x1="${padX}" y1="${padY}" x2="${padX}" y2="${height - padY}" stroke="#d1d5db" />
      <polyline fill="none" stroke="#0f766e" stroke-width="3" points="${points.join(' ')}" />
      ${points
        .map((point) => {
          const [cx, cy] = point.split(',');
          return `<circle cx="${cx}" cy="${cy}" r="3.5" fill="#eab308" />`;
        })
        .join('')}
      ${labels}
    </svg>
  `;
}

function showFeedback(message, isError = false) {
  els.feedback.textContent = message;
  els.feedback.classList.toggle('error', Boolean(isError));
}

function formatDate(value) {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return value || 'N/A';
  }
  return date.toLocaleString('es-CR');
}

function escapeHtml(raw) {
  return String(raw)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}
