// Tela de login: autentica e guarda o token JWT.
(function () {
  // Se já está logado, vai direto para a listagem.
  if (API.getToken()) {
    window.location.href = 'index.html';
    return;
  }

  const form = document.getElementById('login-form');
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    UI.clearFieldErrors();

    const email = document.getElementById('email').value.trim();
    const senha = document.getElementById('senha').value;

    // Validação básica no front (RQNF4)
    const errors = {};
    if (!email) errors.email = 'Informe o e-mail.';
    if (!senha) errors.senha = 'Informe a senha.';
    if (!Validacao.isEmpty(errors)) {
      UI.showFieldErrors(errors);
      return;
    }

    try {
      const data = await API.post('/api/login', { email, senha });
      API.setToken(data.token);
      Session.setUser(data.user);
      window.location.href = 'index.html';
    } catch (err) {
      // RQNF3: mensagem amigável vinda do backend
      UI.error(err.message);
      UI.showFieldErrors(err.errors);
    }
  });
})();
