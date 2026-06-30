// RQF 1.1 - Listagem de usuários com permissões por perfil.
(function () {
  if (!Session.requireAuth()) return;
  Session.renderNav('index.html');

  const tbody = document.getElementById('users-body');
  const current = Session.getUser();
  const admin = Session.isAdmin();

  // Apenas admin vê o botão "Novo usuário" (RQF 1.1 / 1.2)
  if (admin) {
    document.getElementById('btn-novo').classList.remove('hidden');
  }

  function escape(s) {
    const div = document.createElement('div');
    div.textContent = s == null ? '' : s;
    return div.innerHTML;
  }

  function perfilBadge(perfil) {
    const cls = perfil === 'administrador' ? 'badge badge-admin' : 'badge';
    return `<span class="${cls}">${escape(perfil)}</span>`;
  }

  // Botões condicionados ao perfil:
  // - admin: editar qualquer um + excluir
  // - atendente: editar apenas o próprio usuário
  function actions(user) {
    const buttons = [];
    const podeEditar = admin || user.id === current.id;
    if (podeEditar) {
      buttons.push(`<a class="btn btn-sm btn-secondary" href="user-form.html?id=${user.id}">Editar</a>`);
    }
    if (admin) {
      buttons.push(`<button class="btn btn-sm btn-danger" data-del="${user.id}" data-nome="${escape(user.nome)}">Excluir</button>`);
    }
    return `<div class="actions">${buttons.join('') || '<span class="muted">—</span>'}</div>`;
  }

  function render(users) {
    if (!users.length) {
      tbody.innerHTML = '<tr><td colspan="4" class="empty">Nenhum usuário cadastrado.</td></tr>';
      return;
    }
    tbody.innerHTML = users.map((u) => `
      <tr>
        <td>${escape(u.nome)}</td>
        <td>${escape(u.email)}</td>
        <td>${perfilBadge(u.perfil)}</td>
        <td>${actions(u)}</td>
      </tr>`).join('');

    // RQF 1.1 - exclusão com modal de confirmação
    tbody.querySelectorAll('[data-del]').forEach((btn) => {
      btn.addEventListener('click', () => onDelete(btn.dataset.del, btn.dataset.nome));
    });
  }

  async function onDelete(id, nome) {
    const ok = await UI.confirm(`Deseja realmente excluir o usuário "${nome}"?`, 'Excluir usuário');
    if (!ok) return; // cancelou -> não faz nada
    try {
      const res = await API.del('/api/users/' + id);
      UI.success(res.message || 'Usuário removido.');
      load();
    } catch (err) {
      UI.error(err.message);
    }
  }

  // ----- Paginação (máximo 10 por página) -----
  const pager = document.getElementById('pagination');

  async function load(page = 1) {
    try {
      const data = await API.get('/api/users?page=' + page);
      render(data.users);
      UI.pagination(pager, data.pagination, (n) => load(n));
    } catch (err) {
      if (err.status === 401) { Session.logout(); return; }
      tbody.innerHTML = '<tr><td colspan="4" class="empty">Erro ao carregar usuários.</td></tr>';
      UI.error(err.message);
    }
  }

  load();
})();
