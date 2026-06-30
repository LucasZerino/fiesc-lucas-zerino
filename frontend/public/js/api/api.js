// Wrapper de acesso à API. Centraliza a URL base, o token JWT e o
// tratamento de erros (RQNF3): toda resposta de erro vira uma exceção
// com mensagem amigável vinda do backend.

const API = (() => {
  const baseUrl = (window.APP_CONFIG && window.APP_CONFIG.API_BASE_URL) || 'http://localhost:8000';
  const TOKEN_KEY = 'fiesc_token';

  function getToken() {
    return localStorage.getItem(TOKEN_KEY);
  }
  function setToken(token) {
    localStorage.setItem(TOKEN_KEY, token);
  }
  function clearToken() {
    localStorage.removeItem(TOKEN_KEY);
  }

  async function request(method, path, body) {
    const headers = { 'Accept': 'application/json' };
    const token = getToken();
    if (token) headers['Authorization'] = 'Bearer ' + token;

    const options = { method, headers };
    if (body !== undefined) {
      headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }

    let response;
    try {
      response = await fetch(baseUrl + path, options);
    } catch (e) {
      throw new ApiError('Não foi possível conectar ao servidor.', 0, {});
    }

    // 204 sem corpo
    if (response.status === 204) return null;

    let data = {};
    try { data = await response.json(); } catch (e) { data = {}; }

    if (!response.ok) {
      // Sessão expirada / token inválido -> volta ao login
      if (response.status === 401 && getToken()) {
        clearToken();
      }
      throw new ApiError(
        data.message || 'Ocorreu um erro inesperado.',
        response.status,
        data.errors || {}
      );
    }

    return data;
  }

  class ApiError extends Error {
    constructor(message, status, errors) {
      super(message);
      this.status = status;
      this.errors = errors || {};
    }
  }

  return {
    ApiError,
    getToken, setToken, clearToken,
    get:  (p)    => request('GET', p),
    post: (p, b) => request('POST', p, b),
    put:  (p, b) => request('PUT', p, b),
    del:  (p)    => request('DELETE', p),
  };
})();
