// Sessão do frontend: guarda o usuário logado, protege páginas e monta a navbar.
const Session = (() => {
  const USER_KEY = 'fiesc_user';

  function setUser(user) {
    localStorage.setItem(USER_KEY, JSON.stringify(user));
  }
  function getUser() {
    try { return JSON.parse(localStorage.getItem(USER_KEY)); }
    catch (e) { return null; }
  }
  function isAdmin() {
    const u = getUser();
    return !!u && u.perfil === 'administrador';
  }
  function logout() {
    API.clearToken();
    localStorage.removeItem(USER_KEY);
    window.location.href = 'login.html';
  }

  // Protege páginas internas: sem token -> redireciona ao login.
  function requireAuth() {
    if (!API.getToken()) {
      window.location.href = 'login.html';
      return false;
    }
    return true;
  }

  // Monta a navbar com base no perfil. 'active' destaca o link atual.
  function renderNav(active) {
    const u = getUser();
    if (!u) return;
    const link = (href, label) => {
      const cls = active === href ? ' style="text-decoration:underline"' : '';
      return `<a href="${href}"${cls}>${label}</a>`;
    };

    const nav = document.createElement('nav');
    nav.className = 'navbar';
    nav.innerHTML = `
      <span class="brand">Agenda FIESC</span>
      ${link('index.html', 'Usuários')}
      ${isAdmin() ? link('availability.html', 'Disponibilidade') : ''}
      ${link('schedule.html', 'Horários')}
      <span class="spacer"></span>
      <span class="user-info">${u.nome} (${u.perfil})</span>
      <a href="#" id="nav-logout">Sair</a>`;
    document.body.prepend(nav);
    document.getElementById('nav-logout').addEventListener('click', (e) => {
      e.preventDefault();
      logout();
    });
  }

  return { setUser, getUser, isAdmin, logout, requireAuth, renderNav };
})();
