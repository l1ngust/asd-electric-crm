/**
 * assets/js/main.js
 * ─────────────────────────────────────────────────────────────
 * ASD-Electric CRM — Client-side JavaScript
 * Uses the native Fetch API for all AJAX calls.
 * No jQuery dependency.
 * ─────────────────────────────────────────────────────────────
 */

'use strict';

/* ================================================================
   HELPERS
   ================================================================ */

/**
 * Format a number as Russian Rubles.
 * @param {number} amount
 * @returns {string}
 */
function formatRub(amount) {
  return new Intl.NumberFormat('ru-RU', {
    style: 'currency',
    currency: 'RUB',
    minimumFractionDigits: 2,
  }).format(amount);
}

/**
 * Show a transient toast notification.
 * @param {string} message
 * @param {'success'|'danger'|'warning'|'info'} type
 */
function showToast(message, type = 'success') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText =
      'position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.style.cssText = `
    background: var(--clr-bg-card);
    border: 1px solid var(--clr-border);
    border-left: 4px solid var(--clr-${type === 'success' ? 'success' : type === 'danger' ? 'danger' : type === 'warning' ? 'warning' : 'info'});
    color: var(--clr-text-primary);
    padding: 12px 18px;
    border-radius: var(--radius-sm);
    font-size: 0.85rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    max-width: 320px;
    opacity: 0;
    transform: translateX(20px);
    transition: all 0.25s ease;
  `;
  toast.textContent = message;
  container.appendChild(toast);

  // Animate in
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      toast.style.opacity = '1';
      toast.style.transform = 'translateX(0)';
    });
  });

  // Auto-remove after 3.5 s
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(20px)';
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

/**
 * Generic fetch wrapper with JSON body and error handling.
 * @param {string} url
 * @param {object} options  Fetch init options
 * @returns {Promise<object>}
 */
async function apiFetch(url, options = {}) {
  const defaults = {
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
  };
  const merged = { ...defaults, ...options };

  const res = await fetch(url, merged);
  if (!res.ok) {
    throw new Error(`HTTP ${res.status}: ${res.statusText}`);
  }
  return res.json();
}

/* ================================================================
   CLIENT MANAGEMENT
   ================================================================ */

/**
 * Open the Add/Edit Client modal and populate fields for editing.
 * @param {object|null} client  Pass null for new client
 */
function openClientModal(client = null) {
  const modal    = document.getElementById('clientModal');
  const form     = document.getElementById('clientForm');
  const title    = document.getElementById('clientModalTitle');
  const idField  = document.getElementById('client_id');

  if (!modal) return;

  if (client) {
    title.textContent            = 'Редактировать клиента';
    idField.value                = client.id;
    form.company_name.value      = client.company_name;
    form.inn.value               = client.inn;
    form.phone.value             = client.phone;
    form.email.value             = client.email;
  } else {
    title.textContent = 'Добавить клиента';
    form.reset();
    idField.value = '';
  }

  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
}

/**
 * Submit the client form via Fetch API.
 */
async function submitClientForm(event) {
  event.preventDefault();
  const form = event.target;
  const data = Object.fromEntries(new FormData(form));

  try {
    // ИСПРАВЛЕНИЕ: Отправляем запрос на clients.php
    const res = await apiFetch('clients.php', {
      method: 'POST',
      body: JSON.stringify(data),
    });

    if (res.success) {
      showToast(res.message || 'Клиент сохранён', 'success');
      bootstrap.Modal.getInstance(document.getElementById('clientModal'))?.hide();
      setTimeout(() => location.reload(), 800);
    } else {
      showToast(res.message || 'Ошибка сохранения', 'danger');
    }
  } catch (err) {
    showToast('Ошибка соединения с сервером', 'danger');
    console.error(err);
  }
}

/**
 * Delete a client after confirmation.
 * @param {number} id
 * @param {string} name
 */
async function deleteClient(id, name) {
  if (!confirm(`Удалить клиента «${name}»?`)) return;

  try {
    // ИСПРАВЛЕНИЕ: Отправляем запрос на clients.php
    const res = await apiFetch(`clients.php?id=${id}`, { method: 'DELETE' });
    if (res.success) {
      showToast('Клиент удалён', 'success');
      document.getElementById(`client-row-${id}`)?.remove();
    } else {
      showToast(res.message || 'Ошибка удаления', 'danger');
    }
  } catch (err) {
    showToast('Ошибка соединения', 'danger');
  }
}

/* ================================================================
   PRODUCT / WAREHOUSE
   ================================================================ */

/**
 * Open the Add/Edit Product modal.
 */
function openProductModal(product = null) {
  const modal   = document.getElementById('productModal');
  const form    = document.getElementById('productForm');
  const title   = document.getElementById('productModalTitle');
  const idField = document.getElementById('product_id');

  if (!modal) return;

  if (product) {
    title.textContent         = 'Редактировать товар';
    idField.value             = product.id;
    form.article.value        = product.article;
    form.name.value           = product.name;
    form.category.value       = product.category;
    form.quantity.value       = product.quantity;
    form.price.value          = product.price;
    form.thickness.value      = product.thickness ?? '';
    form.width.value          = product.width ?? '';
  } else {
    title.textContent = 'Добавить позицию';
    form.reset();
    idField.value = '';
  }

  new bootstrap.Modal(modal).show();
}

/**
 * Adjust stock level for a product (warehouse quick-edit).
 * @param {number} productId
 * @param {number} delta      Positive = restock, Negative = write-off
 */
async function adjustStock(productId, delta) {
  try {
    const res = await apiFetch('products.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'adjust_stock', product_id: productId, delta }),
    });

    if (res.success) {
      showToast(`Остаток обновлён: ${res.new_quantity} шт.`, 'success');
      // Update the quantity cell in the table
      const cell = document.getElementById(`qty-${productId}`);
      if (cell) {
        cell.textContent = res.new_quantity;
        // Re-colour the badge
        cell.className = cell.className.replace(/badge-\w+/, `badge-${res.badge_class}`);
      }
    } else {
      showToast(res.message || 'Ошибка обновления', 'danger');
    }
  } catch (err) {
    showToast('Ошибка соединения', 'danger');
  }
}

/* ================================================================
   ORDER STATUS
   ================================================================ */

/**
 * Change the status of an order via AJAX.
 * @param {number} orderId
 * @param {string} newStatus
 */
async function updateOrderStatus(orderId, newStatus) {
  try {
    const res = await apiFetch('orders.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'update_status', order_id: orderId, status: newStatus }),
    });

    if (res.success) {
      showToast('Статус заказа обновлён', 'success');
      location.reload();
    } else {
      showToast(res.message || 'Ошибка', 'danger');
    }
  } catch (err) {
    showToast('Ошибка соединения', 'danger');
  }
}

/* ================================================================
   LIVE SEARCH
   ================================================================ */

/**
 * Filter a table by showing/hiding rows based on a search term.
 * @param {string} inputId   ID of the search <input>
 * @param {string} tableId   ID of the <tbody> to filter
 */
function initLiveSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const tbody = document.getElementById(tableId);
  if (!input || !tbody) return;

  input.addEventListener('input', () => {
    const term = input.value.toLowerCase().trim();
    const rows = tbody.querySelectorAll('tr');

    rows.forEach(row => {
      const text = row.textContent.toLowerCase();
      row.style.display = term === '' || text.includes(term) ? '' : 'none';
    });
  });
}

/* ================================================================
   asd NAMESPACE — used by orders.php inline scripts
   ================================================================ */

const asd = {
  /**
   * Show a toast notification.
   * @param {string} message
   * @param {'success'|'danger'|'warning'|'info'} type
   */
  toast(message, type = 'success') {
    showToast(message, type);
  },

  /**
   * Format a number as "1 234,56 ₽"
   * @param {number|string} value
   * @returns {string}
   */
  fmt(value) {
    return new Intl.NumberFormat('ru-RU', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(parseFloat(value) || 0) + ' ₽';
  },

  /**
   * HTML-escape a string to prevent XSS.
   * @param {string} str
   * @returns {string}
   */
  escape(str) {
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(String(str ?? '')));
    return d.innerHTML;
  },
};

/* ================================================================
   INIT ON DOM READY
   ================================================================ */

document.addEventListener('DOMContentLoaded', () => {
  // Highlight the current nav item
  const currentPath = window.location.pathname.split('/').pop();
  document.querySelectorAll('.nav-item[href]').forEach(link => {
    if (link.getAttribute('href') === currentPath) {
      link.classList.add('active');
    }
  });

  // Wire up live search if the elements exist
  initLiveSearch('searchClients',  'clientsTableBody');
  initLiveSearch('searchProducts', 'productsTableBody');
  initLiveSearch('searchOrders',   'ordersTableBody');

  // Client form submit
  const clientForm = document.getElementById('clientForm');
  if (clientForm) clientForm.addEventListener('submit', submitClientForm);
});