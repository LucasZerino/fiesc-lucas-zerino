// Validações client-side reutilizáveis (RQNF4 - campos obrigatórios e regras).
// Retorna um objeto { campo: mensagem } com os erros encontrados.
const Validacao = (() => {

  function emailValido(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
  }

  // Valida o formulário de usuário (inserção e edição).
  // mode = 'create' inclui senha/e-mail; mode = 'edit' valida só nome/perfil.
  function usuario(data, mode) {
    const errors = {};

    if (!data.nome || !data.nome.trim()) {
      errors.nome = 'O campo "Nome" é obrigatório.';
    }
    if (!data.perfil) {
      errors.perfil = 'Selecione o tipo de usuário.';
    }

    if (mode === 'create') {
      if (!data.email || !data.email.trim()) {
        errors.email = 'O campo "E-mail" é obrigatório.';
      } else if (!emailValido(data.email.trim())) {
        errors.email = 'Informe um e-mail válido.';
      }
      if (!data.senha) {
        errors.senha = 'O campo "Senha" é obrigatório.';
      } else if (data.senha.length < 8) {
        errors.senha = 'A senha deve ter no mínimo 8 caracteres.';
      }
      if (!data.confirma_senha) {
        errors.confirma_senha = 'Confirme a senha.';
      } else if (data.confirma_senha !== data.senha) {
        errors.confirma_senha = 'As senhas não conferem.';
      }
    }

    return errors;
  }

  // Valida o formulário de disponibilidade (RQF 2.2).
  function disponibilidade(data) {
    const errors = {};
    if (!data.atendente_id) errors.atendente_id = 'Selecione o atendente.';
    if (data.dia_semana === '' || data.dia_semana === undefined || data.dia_semana === null) {
      errors.dia_semana = 'Selecione o dia da semana.';
    }
    if (!data.hora_inicial) errors.hora_inicial = 'Informe a hora inicial.';
    if (!data.hora_final) errors.hora_final = 'Informe a hora final.';
    if (data.hora_inicial && data.hora_final && data.hora_final <= data.hora_inicial) {
      errors.hora_final = 'A hora final deve ser maior que a hora inicial.';
    }
    return errors;
  }

  function isEmpty(errors) {
    return Object.keys(errors).length === 0;
  }

  return { emailValido, usuario, disponibilidade, isEmpty };
})();
