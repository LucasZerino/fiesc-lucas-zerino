// RQF 1.2 (inserção) e RQF 1.3 (edição) de usuários.
(function () {
  if (!Session.requireAuth()) return;
  Session.renderNav('index.html');

  const params = new URLSearchParams(window.location.search);
  const id = params.get('id');
  const isEdit = !!id;
  const current = Session.getUser();
  const admin = Session.isAdmin();

  const form = document.getElementById('user-form');
  const title = document.getElementById('form-title');
  const createOnly = document.getElementById('create-only');
  const perfilSelect = document.getElementById('perfil');

  // ----- Controle de acesso no front -----
  // Inserção: apenas admin (RQF 1.2)
  if (!isEdit && !admin) {
    UI.error('Apenas administradores podem incluir usuários.');
    window.location.href = 'index.html';
    return;
  }
  // Edição: atendente só pode editar o próprio usuário (RQF 1.3)
  if (isEdit && !admin && Number(id) !== current.id) {
    UI.error('Você só pode editar o seu próprio usuário.');
    window.location.href = 'index.html';
    return;
  }

  function setupMode() {
    if (isEdit) {
      title.textContent = 'Editar usuário';
      createOnly.classList.add('hidden'); // sem e-mail/senha na edição
      // Decisão #3: atendente não altera o próprio perfil
      if (!admin) {
        perfilSelect.disabled = true;
      }
      loadUser();
    } else {
      title.textContent = 'Novo usuário';
    }
  }

  async function loadUser() {
    try {
      const data = await API.get('/api/users/' + id);
      document.getElementById('nome').value = data.user.nome || '';
      perfilSelect.value = data.user.perfil || 'atendente';
    } catch (err) {
      UI.error(err.message);
      window.location.href = 'index.html';
    }
  }

  function collect() {
    return {
      nome: document.getElementById('nome').value,
      perfil: perfilSelect.value,
      email: isEdit ? undefined : document.getElementById('email').value,
      senha: isEdit ? undefined : document.getElementById('senha').value,
      confirma_senha: isEdit ? undefined : document.getElementById('confirma_senha').value,
    };
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    UI.clearFieldErrors();

    const data = collect();
    // Validação client-side (RQNF4)
    const errors = Validacao.usuario(data, isEdit ? 'edit' : 'create');
    if (!Validacao.isEmpty(errors)) {
      UI.showFieldErrors(errors);
      return;
    }

    try {
      if (isEdit) {
        const res = await API.put('/api/users/' + id, { nome: data.nome, perfil: data.perfil });
        UI.success(res.message || 'Usuário atualizado.');
      } else {
        const res = await API.post('/api/users', data);
        UI.success(res.message || 'Usuário criado.');
      }
      setTimeout(() => (window.location.href = 'index.html'), 600);
    } catch (err) {
      // RQNF3: erros do backend (ex.: e-mail duplicado) exibidos por campo + toast
      UI.error(err.message);
      UI.showFieldErrors(err.errors);
    }
  });

  setupMode();
})();
