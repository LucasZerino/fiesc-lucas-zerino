// RQF 2.3 - Consulta de horários disponíveis + agendamento (ocupa o horário).
(function () {
  if (!Session.requireAuth()) return;
  Session.renderNav('schedule.html');

  const atendenteSelect = document.getElementById('atendente');
  const dataInput = document.getElementById('data');
  const result = document.getElementById('result');
  const form = document.getElementById('schedule-form');

  // Contexto da última consulta (para reusar no agendamento).
  let contexto = { atendenteId: null, dataIso: null, atendenteNome: '' };

  async function fillAtendentes() {
    try {
      const data = await API.get('/api/atendentes');
      atendenteSelect.innerHTML = '<option value="">Selecione...</option>' +
        data.atendentes.map((a) => `<option value="${a.id}">${a.nome}</option>`).join('');
    } catch (err) {
      UI.error(err.message);
    }
  }

  function renderSlots(payload) {
    const slots = payload.horarios || [];
    if (!slots.length) {
      result.innerHTML = '<p class="empty">Nenhum horário cadastrado para esta data.</p>';
      return;
    }

    const livres = slots.filter((s) => !s.ocupado).length;
    const titulo = `<p class="muted" style="margin:0 0 10px">` +
      `${livres} livre(s) de ${slots.length} horário(s) para <strong>${contexto.atendenteNome}</strong> em ${payload.data}. ` +
      `Clique num horário <span class="slot slot-ocupado" style="padding:1px 8px">ocupado</span> para cancelar.</p>`;

    // Mapa id->info dos ocupados (evita injeção em atributos do HTML).
    const ocupados = {};
    slots.forEach((s) => {
      if (s.ocupado) ocupados[s.agendamento_id] = { hora: `${s.inicio} - ${s.fim}`, cliente: s.cliente_nome };
    });

    result.innerHTML = titulo +
      '<div class="slots">' +
      slots.map((s) => {
        if (s.ocupado) {
          return `<button type="button" class="slot slot-ocupado" data-cancel="${s.agendamento_id}" ` +
            `title="Cancelar agendamento">${s.inicio} - ${s.fim}</button>`;
        }
        return `<button type="button" class="slot slot-livre" data-ini="${s.inicio}" ` +
          `title="Agendar este horário">${s.inicio} - ${s.fim}</button>`;
      }).join('') +
      '</div>';

    result.querySelectorAll('[data-ini]').forEach((btn) => {
      btn.addEventListener('click', () => agendar(btn.dataset.ini));
    });
    result.querySelectorAll('[data-cancel]').forEach((btn) => {
      btn.addEventListener('click', () => cancelar(btn.dataset.cancel, ocupados[btn.dataset.cancel]));
    });
  }

  async function cancelar(id, info) {
    const quem = info && info.cliente ? `"${info.cliente}"` : 'este cliente';
    const quando = info ? ` (${info.hora})` : '';
    const ok = await UI.confirm(`Cancelar o agendamento de ${quem}${quando}?`, 'Cancelar agendamento');
    if (!ok) return;
    try {
      const res = await API.del('/api/appointments/' + id);
      UI.success(res.message || 'Agendamento cancelado.');
      await consultar();                          // recarrega: o horário deve voltar a livre
    } catch (err) {
      UI.error(err.message);
    }
  }

  async function agendar(horaInicial) {
    const cliente = await UI.prompt({
      title: 'Novo agendamento',
      message: `${contexto.atendenteNome} • ${horaInicial}`,
      label: 'Nome do cliente',
      placeholder: 'Ex.: Maria Souza',
      required: true,
      requiredMessage: 'Informe o nome do cliente.',
    });
    if (cliente === null) return;                 // cancelou

    try {
      const res = await API.post('/api/appointments', {
        atendente_id: contexto.atendenteId,
        data: contexto.dataIso,
        hora_inicial: horaInicial,
        cliente_nome: cliente,
      });
      UI.success(res.message || 'Agendamento criado.');
      await consultar();                          // recarrega: o horário deve sumir
    } catch (err) {
      UI.error(err.message);
    }
  }

  async function consultar() {
    result.textContent = 'Consultando...';
    try {
      const payload = await API.get(
        `/api/schedule/available?atendente=${encodeURIComponent(contexto.atendenteId)}&data=${encodeURIComponent(contexto.dataIso)}`
      );
      renderSlots(payload);
    } catch (err) {
      result.textContent = '';
      UI.error(err.message);
      UI.showFieldErrors(err.errors);
    }
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    UI.clearFieldErrors();

    const atendente = atendenteSelect.value;
    const data = dataInput.value;

    const errors = {};
    if (!atendente) errors.atendente = 'Selecione o atendente.';
    if (!data) errors.data = 'Selecione a data.';
    if (Object.keys(errors).length) {
      UI.showFieldErrors(errors);
      return;
    }

    contexto = {
      atendenteId: atendente,
      dataIso: data,
      atendenteNome: atendenteSelect.options[atendenteSelect.selectedIndex].text,
    };
    consultar();
  });

  // Data de hoje (fuso local) no formato ISO AAAA-MM-DD.
  function hojeIso() {
    const d = new Date();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${d.getFullYear()}-${mm}-${dd}`;
  }

  // Inicializa o campo de data já com HOJE e, se disponível, o picker flatpickr
  // (com fallback automático para o input nativo type="date").
  function initDataPicker() {
    const hoje = hojeIso();
    dataInput.value = hoje;
    if (window.flatpickr) {
      flatpickr(dataInput, {
        dateFormat: 'Y-m-d',          // valor enviado à API (ISO)
        altInput: true,
        altFormat: 'd/m/Y',           // exibição em padrão brasileiro
        defaultDate: hoje,
        locale: (flatpickr.l10ns && flatpickr.l10ns.pt) ? 'pt' : undefined,
        disableMobile: true,
      });
    }
  }

  fillAtendentes();
  initDataPicker();
})();
