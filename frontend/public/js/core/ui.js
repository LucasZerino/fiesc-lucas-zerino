// Utilitários de interface: toasts (feedback) e modal de confirmação.
const UI = (() => {

  function toast(message, type = 'info', timeout = 3500) {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      document.body.appendChild(container);
    }
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.textContent = message;
    container.appendChild(el);
    setTimeout(() => el.remove(), timeout);
  }

  const success = (m) => toast(m, 'success');
  const error = (m) => toast(m, 'error');

  // Modal de confirmação (usado na exclusão de usuário - RQF 1.1).
  // Retorna uma Promise<boolean>.
  function confirm(message, title = 'Confirmar') {
    return new Promise((resolve) => {
      const backdrop = document.createElement('div');
      backdrop.className = 'modal-backdrop';
      backdrop.innerHTML = `
        <div class="modal" role="dialog" aria-modal="true">
          <h3></h3>
          <p class="muted"></p>
          <div class="modal-actions">
            <button class="btn btn-secondary" data-act="cancel">Cancelar</button>
            <button class="btn btn-danger" data-act="ok">Confirmar</button>
          </div>
        </div>`;
      backdrop.querySelector('h3').textContent = title;
      backdrop.querySelector('p').textContent = message;

      function close(result) {
        backdrop.remove();
        resolve(result);
      }
      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) close(false);
        const act = e.target.getAttribute('data-act');
        if (act === 'ok') close(true);
        if (act === 'cancel') close(false);
      });
      document.body.appendChild(backdrop);
    });
  }

  // Modal simples com um campo de texto (ex.: agendar -> nome do cliente).
  // Retorna Promise<string> com o valor, ou null se cancelar.
  function prompt(opts = {}) {
    return new Promise((resolve) => {
      const backdrop = document.createElement('div');
      backdrop.className = 'modal-backdrop';
      backdrop.innerHTML = `
        <div class="modal" role="dialog" aria-modal="true">
          <h3></h3>
          <p class="muted modal-msg"></p>
          <div class="form-group">
            <label></label>
            <input type="text" class="modal-input" />
            <div class="field-error modal-error"></div>
          </div>
          <div class="modal-actions">
            <button class="btn btn-secondary" data-act="cancel">Cancelar</button>
            <button class="btn" data-act="ok">Confirmar</button>
          </div>
        </div>`;

      backdrop.querySelector('h3').textContent = opts.title || 'Confirmar';
      const msg = backdrop.querySelector('.modal-msg');
      if (opts.message) { msg.textContent = opts.message; } else { msg.style.display = 'none'; }
      backdrop.querySelector('label').textContent = opts.label || '';
      const input = backdrop.querySelector('.modal-input');
      input.value = opts.defaultValue || '';
      if (opts.placeholder) input.placeholder = opts.placeholder;
      const errEl = backdrop.querySelector('.modal-error');

      function close(result) {
        document.removeEventListener('keydown', onKey);
        backdrop.remove();
        resolve(result);
      }
      function submit() {
        const v = input.value.trim();
        if (opts.required && !v) {
          errEl.textContent = opts.requiredMessage || 'Campo obrigatório.';
          input.focus();
          return;
        }
        close(v);
      }
      function onKey(e) {
        if (e.key === 'Escape') close(null);
        if (e.key === 'Enter') { e.preventDefault(); submit(); }
      }

      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) return close(null);
        const act = e.target.getAttribute('data-act');
        if (act === 'ok') submit();
        if (act === 'cancel') close(null);
      });
      document.addEventListener('keydown', onKey);
      document.body.appendChild(backdrop);
      input.focus();
    });
  }

  // Exibe os erros de validação (RQNF3/RQNF4) ao lado de cada campo.
  // Espera um objeto { campo: mensagem } e elementos com id="error-<campo>".
  function showFieldErrors(errors) {
    document.querySelectorAll('.field-error').forEach((el) => (el.textContent = ''));
    Object.entries(errors || {}).forEach(([field, message]) => {
      const el = document.getElementById('error-' + field);
      if (el) el.textContent = message;
    });
  }

  function clearFieldErrors() {
    document.querySelectorAll('.field-error').forEach((el) => (el.textContent = ''));
  }

  // Lista de páginas com reticências: 1 … 4 5 6 … 20 (janela de ±1 ao redor da atual).
  function pageList(current, total) {
    const range = [];
    const left = Math.max(2, current - 1);
    const right = Math.min(total - 1, current + 1);
    range.push(1);
    if (left > 2) range.push('...');
    for (let i = left; i <= right; i++) range.push(i);
    if (right < total - 1) range.push('...');
    if (total > 1) range.push(total);
    return range;
  }

  // Componente de paginação reutilizável (centralizado, com setas e atalhos
  // de primeira/última página). Chama onGo(n) ao clicar em uma página.
  function pagination(container, info, onGo) {
    if (!container) return;
    const total = info ? info.total_pages : 1;
    const page = info ? info.page : 1;
    if (!info || total <= 1) {
      container.classList.add('hidden');
      container.innerHTML = '';
      return;
    }
    container.classList.remove('hidden');

    const btn = (label, target, o = {}) => {
      if (o.ellipsis) return '<span class="page-ellipsis">…</span>';
      const cls = 'page-btn' + (o.active ? ' active' : '');
      const dis = o.disabled ? 'disabled' : '';
      const aria = o.aria ? `aria-label="${o.aria}"` : '';
      return `<button type="button" class="${cls}" data-page="${target}" ${dis} ${aria}>${label}</button>`;
    };

    const items = [];
    items.push(btn('«', 1, { disabled: page <= 1, aria: 'Primeira página' }));
    items.push(btn('‹', page - 1, { disabled: page <= 1, aria: 'Página anterior' }));
    pageList(page, total).forEach((p) => {
      items.push(p === '...' ? btn('', 0, { ellipsis: true }) : btn(p, p, { active: p === page }));
    });
    items.push(btn('›', page + 1, { disabled: page >= total, aria: 'Próxima página' }));
    items.push(btn('»', total, { disabled: page >= total, aria: 'Última página' }));

    container.innerHTML = items.join('');
    container.querySelectorAll('button[data-page]:not([disabled])').forEach((b) => {
      b.addEventListener('click', () => onGo(parseInt(b.dataset.page, 10)));
    });
  }

  return { toast, success, error, confirm, prompt, showFieldErrors, clearFieldErrors, pagination };
})();
