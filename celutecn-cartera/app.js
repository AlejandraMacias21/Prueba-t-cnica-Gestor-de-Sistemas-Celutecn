const API_BASE_URL = 'api.php';

let allCreditsCache = [];
let currentDetailId = null;

// ==================== UTILIDADES ====================
const formatCOP = (value) => '$' + Math.round(Number(value) || 0).toLocaleString('es-CO');

const getTodayISO = () => {
  const now = new Date();
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
};

const showToast = (msg, type = 'success') => {
  const container = document.getElementById('toast-container');
  const bg = type === 'error' ? 'bg-rose-700' : 'bg-emerald-700';
  const el = document.createElement('div');
  el.className = `pointer-events-auto px-4 py-3 rounded-xl shadow-lg text-white text-sm font-medium fade-in ${bg}`;
  el.textContent = msg;
  container.appendChild(el);
  setTimeout(() => el.remove(), 4000);
};

const getEstadoBadgeHTML = (estado) => {
  const map = {
    'Al día': 'bg-emerald-100 text-emerald-800',
    'En mora': 'bg-rose-100 text-rose-800',
    'Terminado': 'bg-slate-200 text-slate-700',
    'Pagada': 'bg-emerald-100 text-emerald-800',
    'Parcial': 'bg-amber-100 text-amber-800',
    'Vencida': 'bg-rose-100 text-rose-800',
  };
  const cls = map[estado] || 'bg-blue-100 text-blue-800';
  return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold ${cls}">${estado}</span>`;
};

const escapeHTML = (str) =>
  String(str ?? '').replace(/[&<>"']/g, (ch) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[ch]));

// ==================== SERVICIO QUE CONSUME EL API ====================
const apiService = {
  async listarCreditos(cedula = '') {
    const qs = cedula ? `?cedula=${encodeURIComponent(cedula)}` : '';
    const res = await fetch(`${API_BASE_URL}/creditos${qs}`);
    if (!res.ok) throw new Error('No se pudieron cargar los créditos del API.');
    return res.json();
  },

  async obtenerCredito(id) {
    const res = await fetch(`${API_BASE_URL}/creditos/${id}`);
    if (!res.ok) throw new Error('Crédito no encontrado.');
    return res.json();
  },

  async crearCredito(payload) {
    const res = await fetch(`${API_BASE_URL}/creditos`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Error al crear crédito.');
    return data;
  },

  async registrarPago(creditoId, payload) {
    const res = await fetch(`${API_BASE_URL}/creditos/${creditoId}/pagos`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Error al registrar el pago.');
    return data;
  },
};

// ==================== RENDERIZADO DE INTERFAZ ====================
const renderKPIs = (credits) => {
  document.getElementById('kpi-total-count').textContent = credits.length;
  document.getElementById('kpi-total-saldo').textContent = formatCOP(
    credits.reduce((sum, c) => sum + Number(c.saldo_pendiente || 0), 0)
  );
  document.getElementById('kpi-aldia-count').textContent = credits.filter((c) => c.estado === 'Al día').length;
  document.getElementById('kpi-mora-count').textContent = credits.filter((c) => c.estado === 'En mora').length;
};

const renderTable = (credits) => {
  const tbody = document.getElementById('credits-table-body');
  const empty = document.getElementById('table-empty-state');
  const estado = document.getElementById('filter-estado').value;
  const filtered = estado === 'TODOS' ? credits : credits.filter((c) => c.estado === estado);

  if (!filtered.length) {
    tbody.innerHTML = '';
    empty.classList.remove('hidden');
    return;
  }

  empty.classList.add('hidden');
  tbody.innerHTML = filtered.map((c) => `
    <tr class="hover:bg-slate-50 transition">
      <td class="py-3.5 px-5 font-mono text-slate-700">${escapeHTML(c.cedula)}</td>
      <td class="py-3.5 px-5 font-semibold text-slate-900">${escapeHTML(c.nombre_cliente)}</td>
      <td class="py-3.5 px-5 text-right font-bold text-slate-900">${formatCOP(c.saldo_pendiente)}</td>
      <td class="py-3.5 px-5 text-center">${getEstadoBadgeHTML(c.estado)}</td>
      <td class="py-3.5 px-5 text-right">
        <button onclick="openDetailModal(${c.id})" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold">
          Ver detalle / Pagar
        </button>
      </td>
    </tr>
  `).join('');
};

const cargarCreditos = async () => {
  try {
    const cedula = document.getElementById('search-cedula').value.trim();
    allCreditsCache = await apiService.listarCreditos(cedula);
    renderKPIs(allCreditsCache);
    renderTable(allCreditsCache);
  } catch (err) {
    showToast(err.message, 'error');
  }
};

// ==================== MODALES Y EVENTOS ====================
const openModal = (id) => {
  const m = document.getElementById(id);
  m.classList.remove('hidden');
  m.classList.add('flex');
};
const closeModal = (id) => {
  const m = document.getElementById(id);
  m.classList.add('hidden');
  m.classList.remove('flex');
};

document.querySelectorAll('[data-close-modal]').forEach((btn) => {
  btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
});

// Previsualización en vivo (2% interés simple mensual + ajuste última cuota)
const updateCreatePreview = () => {
  const equipo = Number(document.getElementById('input-valor-equipo').value) || 0;
  const inicial = Number(document.getElementById('input-cuota-inicial').value) || 0;
  const cuotas = Number(document.getElementById('input-cuotas').value) || 1;
  const financiado = Math.max(0, equipo - inicial);
  const total = Math.round(financiado * (1 + 0.02 * cuotas));
  const cuotaBase = cuotas > 0 ? Math.floor(total / cuotas) : 0;
  const cuotaUltima = cuotas > 0 ? total - cuotaBase * (cuotas - 1) : 0;

  document.getElementById('prev-financiado').textContent = formatCOP(financiado);
  document.getElementById('prev-total').textContent = formatCOP(total);
  document.getElementById('prev-cuota').textContent =
    cuotaUltima !== cuotaBase
      ? `${formatCOP(cuotaBase)} (última: ${formatCOP(cuotaUltima)})`
      : formatCOP(cuotaBase);
};

['input-valor-equipo', 'input-cuota-inicial', 'input-cuotas'].forEach((id) => {
  document.getElementById(id).addEventListener('input', updateCreatePreview);
});

// Abrir modal crear crédito
document.getElementById('btn-new-credit').addEventListener('click', () => {
  document.getElementById('form-create-credit').reset();
  document.getElementById('input-fecha-inicio').value = getTodayISO();
  document.getElementById('create-error-box').classList.add('hidden');
  updateCreatePreview();
  openModal('modal-create');
});

// Guardar crédito (POST /creditos) y abrir su detalle
document.getElementById('form-create-credit').addEventListener('submit', async (e) => {
  e.preventDefault();
  const errBox = document.getElementById('create-error-box');
  errBox.classList.add('hidden');

  try {
    const payload = {
      cedula: document.getElementById('input-cedula').value.trim(),
      nombre_cliente: document.getElementById('input-nombre').value.trim(),
      valor_equipo: Number(document.getElementById('input-valor-equipo').value),
      cuota_inicial: Number(document.getElementById('input-cuota-inicial').value),
      numero_cuotas: Number(document.getElementById('input-cuotas').value),
      fecha_inicio: document.getElementById('input-fecha-inicio').value,
    };
    const created = await apiService.crearCredito(payload);
    closeModal('modal-create');
    showToast('Crédito creado correctamente.');
    await cargarCreditos();
    if (created?.id) {
      await openDetailModal(created.id);
    }
  } catch (err) {
    errBox.textContent = err.message;
    errBox.classList.remove('hidden');
  }
});

// ==================== DETALLE, CUOTAS Y PAGOS ====================
const renderPagosTable = (pagos = []) => {
  const tbody = document.getElementById('detail-pagos-body');
  if (!tbody) return;

  const lista = Array.isArray(pagos) ? pagos : [];
  tbody.innerHTML = lista.length
    ? lista.map((p) => {
        const fecha = p.fecha ?? p.fecha_pago ?? '-';
        const ref = p.referencia ?? p.ref ?? '-';
        const monto = p.monto ?? p.valor ?? 0;
        return `
          <tr>
            <td class="py-2.5 px-4">${escapeHTML(fecha)}</td>
            <td class="py-2.5 px-4 font-mono text-slate-700">${escapeHTML(ref)}</td>
            <td class="py-2.5 px-4 text-right font-semibold text-emerald-700">${formatCOP(monto)}</td>
          </tr>
        `;
      }).join('')
    : `<tr><td colspan="3" class="py-3 px-4 text-center text-slate-500">Sin pagos registrados.</td></tr>`;
};

window.openDetailModal = async (creditoId) => {
  try {
    const c = await apiService.obtenerCredito(creditoId);
    currentDetailId = c.id;
    document.getElementById('detail-cliente').textContent = c.nombre_cliente;
    document.getElementById('detail-subtitulo').textContent =
      `Cédula: ${c.cedula} • Saldo pendiente: ${formatCOP(c.saldo_pendiente)}`;
    document.getElementById('pay-fecha').value = getTodayISO();

    document.getElementById('detail-cuotas-body').innerHTML = (c.cuotas || []).map((q) => `
      <tr>
        <td class="py-2.5 px-4 text-center font-semibold">${q.numero}</td>
        <td class="py-2.5 px-4">${escapeHTML(q.fecha_vencimiento)}</td>
        <td class="py-2.5 px-4 text-right">${formatCOP(q.valor)}</td>
        <td class="py-2.5 px-4 text-right text-emerald-700">${formatCOP(q.valor_pagado)}</td>
        <td class="py-2.5 px-4 text-right">${formatCOP(q.pendiente)}</td>
        <td class="py-2.5 px-4 text-center">${getEstadoBadgeHTML(q.estado)}</td>
      </tr>
    `).join('');

    renderPagosTable(c.pagos);

    openModal('modal-detail');
  } catch (err) {
    showToast(err.message, 'error');
  }
};

document.getElementById('form-register-payment').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fb = document.getElementById('payment-feedback-box');
  fb.classList.add('hidden');

  const payload = {
    monto: Number(document.getElementById('pay-monto').value),
    fecha: document.getElementById('pay-fecha').value,
    referencia: document.getElementById('pay-referencia').value.trim(),
  };

  try {
    const res = await apiService.registrarPago(currentDetailId, payload);
    document.getElementById('form-register-payment').reset();
    document.getElementById('pay-fecha').value = getTodayISO();

    const detalle = (res.aplicado_a_cuotas || [])
      .map((a) => `Cuota #${a.numero}: ${formatCOP(a.aplicado)} (${a.estado_cuota})`)
      .join(' • ');
    showToast(
      res.idempotent
        ? 'Pago ya registrado (idempotente).'
        : `Pago aplicado.${detalle ? ' ' + detalle : ''}`
    );

    await openDetailModal(currentDetailId);
    await cargarCreditos();
  } catch (err) {
    fb.className = 'mb-3 p-3 rounded-xl text-sm border bg-rose-50 border-rose-200 text-rose-800';
    fb.textContent = err.message;
    fb.classList.remove('hidden');
  }
});

// Búsqueda y filtro
document.getElementById('search-cedula').addEventListener('input', cargarCreditos);
document.getElementById('filter-estado').addEventListener('change', () => renderTable(allCreditsCache));

// Arranque
window.addEventListener('DOMContentLoaded', () => {
  cargarCreditos();
});