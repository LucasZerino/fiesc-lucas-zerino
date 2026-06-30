# Postman — API Agenda FIESC

Coleção com **todas as rotas** da API.

## Como usar

1. No Postman: **Import** → selecione `FIESC-Agenda.postman_collection.json`.
2. Suba a aplicação (`docker compose up -d --build` na raiz do projeto).
3. Rode **Auth → Login** (admin@empresa.com / `senha123`).
   - O token JWT é salvo automaticamente na variável de coleção `{{token}}` e
     aplicado (Bearer) em todas as outras requisições.
4. Explore as pastas **Usuários**, **Agenda** e **Catálogo de horários (admin)**.

## Variáveis da coleção

| Variável       | Padrão                  | Uso                                  |
|----------------|-------------------------|--------------------------------------|
| `baseUrl`      | `http://localhost:8000` | URL da API ( Ao rodar local)         |
| `token`        | _(preenchido no login)_ | JWT enviado como `Bearer`            |
| `atendenteId`  | `2`                     | Atendente usado nas rotas de agenda  |
| `userId`       | `2`                     | Usuário usado em detalhe/edição      |
| `horarioId`    | _(preenchido ao criar)_ | Slot do catálogo (PUT/DELETE)        |
| `appointmentId`| _(preenchido ao agendar)_ | Agendamento a cancelar (DELETE)    |

## Rotas incluídas

| Método | Rota                          | Descrição                          |
|--------|-------------------------------|------------------------------------|
| POST   | `/api/login`                  | Autentica e retorna o token        |
| GET    | `/api/me`                     | Usuário autenticado                |
| GET    | `/api/users`                  | Lista usuários                     |
| GET    | `/api/users/{id}`             | Detalhe do usuário                 |
| POST   | `/api/users`                  | Cria usuário (admin)               |
| PUT    | `/api/users/{id}`             | Edita usuário                      |
| DELETE | `/api/users/{id}`             | Exclui usuário (admin)             |
| GET    | `/api/atendentes`             | Lista atendentes                   |
| GET    | `/api/availability`           | Janelas de um atendente (admin)    |
| POST   | `/api/availability`           | Cadastra disponibilidade (admin)   |
| GET    | `/api/schedule/available`     | Horários livres                    |
| POST   | `/api/appointments`           | Agenda e ocupa um horário          |
| DELETE | `/api/appointments/{id}`      | Cancela e libera o horário         |
| GET    | `/api/horarios`               | Lista o catálogo de slots          |
| POST   | `/api/horarios`               | Cria slot (admin) — só `hora_inicial`, fim +1h |
| PUT    | `/api/horarios/{id}`          | Edita slot (admin) — só `hora_inicial`/`ativo` |
| DELETE | `/api/horarios/{id}`          | Remove slot do catálogo (admin)    |
