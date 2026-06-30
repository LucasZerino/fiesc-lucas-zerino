// RQF 2.2 - Cadastro de disponibilidade (apenas administrador).
(function () {
  if (!Session.requireAuth()) return;
  Session.renderNav('availability.html');

  // Acesso restrito a admin (RQF 2.2)
  if (!Session.isAdmin()) {
    UI.error('Apenas administradores podem cadastrar disponibilidade.');
    window.location.href = 'index.html';
    return;
  }

  const DIAS = {
    0: 'Domingo', 1: 'Segunda-feira', 2: 'Terça-feira', 3: 'Quarta-feira',
    4: 'Quinta-feira', 5: 'Sexta-feira', 6: 'Sábado',
  };

  const atendenteSelect = document.getElementById('atendente_id');
  const diaSelect = document.getElementById('dia_semana');
  const tbody = document.getElementById('disp-body');
  const form = document.getElementById('disp-form');

  function fillDias() {
    diaSelect.innerHTML = '<option value="">Selecione...</option>' +
      Object.entries(DIAS).map(([v, l]) => `<option value="${v}">${l}</option>`).join('');
  }

  async function fillAtendentes() {
    const data = await API.get('/api/atendentes');
    atendenteSelect.innerHTML = '<option value="">Selecione...</option>' +
      data.atendentes.map((a) => `<option value="${a.id}">${a.nome}</option>`).join('');
  }

  async function loadJanelas() {
    const id = atendenteSelect.value;
    if (!id) {
      tbody.innerHTML = '<tr><td colspan="4" class="empty">Selecione um atendente.</td></tr>';
      return;
    }
    try {
      const data = await API.get('/api/availability?atendente=' + encodeURIComponent(id));
      const lista = data.disponibilidades || [];
      if (!lista.length) {
        tbody.innerHTML = '<tr><td colspan="4" class="empty">Nenhuma janela cadastrada.</td></tr>';
        return;
      }
      tbody.innerHTML = lista.map((d) => `
        <tr>
          <td>${DIAS[d.dia_semana]}</td>
          <td>${d.hora_inicial.substring(0,5)}</td>
          <td>${d.hora_final.substring(0,5)}</td>
          <td>${d.ativo ? 'Sim' : 'Não'}</td>
        </tr>`).join('');
    } catch (err) {
      UI.error(err.message);
    }
  }

  atendenteSelect.addEventListener('change', loadJanelas);

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    UI.clearFieldErrors();

    const payload = {
      atendente_id: atendenteSelect.value,
      dia_semana: diaSelect.value,
      hora_inicial: document.getElementById('hora_inicial').value,
      hora_final: document.getElementById('hora_final').value,
      ativo: document.getElementById('ativo').checked,
    };

    // Validação client-side (RQNF4 + hora final > inicial)
    const errors = Validacao.disponibilidade(payload);
    if (!Validacao.isEmpty(errors)) {
      UI.showFieldErrors(errors);
      return;
    }

    try {
      const res = await API.post('/api/availability', payload);
      UI.success(res.message || 'Disponibilidade cadastrada.');
      loadJanelas();
    } catch (err) {
      UI.error(err.message);
      UI.showFieldErrors(err.errors);
    }
  });

  fillDias();
  fillAtendentes().catch((err) => UI.error(err.message));
})();
