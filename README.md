# Agenda FIESC

O projeto é dividido em dois serviços, mais o banco, orquestrados via Docker Compose:

| Serviço    | Stack                          | Porta (host) |
|------------|--------------------------------|--------------|
| `frontend` | HTML/CSS/JS puro servido por Nginx | `8080`   |
| `backend`  | PHP 8.2 + Apache (API REST/JSON)   | `8000`   |
| `db`       | PostgreSQL 16                      | `5432`   |

## Pré-requisitos pra rodar o projeto

- [Docker](https://docs.docker.com/get-docker/) e Docker Compose.

## Como rodar

Na raiz do projeto:

```bash
# 1. Crie os arquivos de ambiente a partir dos exemplos
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env

# 2. Suba a stack completa (db + backend + frontend)
docker compose up -d --build
```

Na primeira subida, o PostgreSQL executa automaticamente o `schema.sql` e o
`seed.sql` (montados em `docker-entrypoint-initdb.d`), criando as tabelas e os
dados de exemplo.

Acessos:

- **Frontend:** http://localhost:8080
- **API:** http://localhost:8000

Para derrubar tudo (e apagar o volume do banco):

```bash
docker compose down -v
```

## Acesso de exemplo

O seed cria **15 usuários** (1 administrador + 14 atendentes). A senha de todos é
`senha123`.

| Perfil        | E-mail               | Senha      |
|---------------|----------------------|------------|
| Administrador | `admin@empresa.com`  | `senha123` |
| Atendente     | `ana@empresa.com`    | `senha123` |
| Atendente     | `bruno@empresa.com`  | `senha123` |

O administrador gerencia usuários e disponibilidades; os atendentes consultam a
agenda e reservam horários.

## Estrutura

```
.
├── docker-compose.yml      # Orquestra db + backend + frontend
├── backend/                # API em PHP puro
│   ├── public/             # Document root (index.php + .htaccess)
│   ├── src/
│   │   ├── Controllers/    # Entrada das rotas (auth, users, agenda...)
│   │   ├── Services/       # Regras de negócio
│   │   ├── Models/         # Acesso a dados (PDO)
│   │   ├── Requests/       # Validação de entrada
│   │   ├── Core/           # Router, Auth/JWT, Database, CORS, etc.
│   │   └── routes.php      # Definição das rotas da API
│   ├── database/           # schema.sql + seed.sql
│   ├── tests/              # Testes de integração da API
│   └── postman/            # Coleção Postman com todas as rotas
└── frontend/               # SPA estática (HTML/CSS/JS) servida por Nginx
    └── public/
        ├── *.html          # Páginas (login, agenda, usuários...)
        └── js/             # api/, core/, pages/, validators/
```

## API

Todas as rotas têm prefixo `/api` e retornam JSON. Após o login, envie o token
JWT no header `Authorization: Bearer <token>`.

| Método | Rota                       | Descrição                              |
|--------|----------------------------|----------------------------------------|
| POST   | `/api/login`               | Autentica e retorna o token JWT        |
| GET    | `/api/me`                  | Dados do usuário autenticado           |
| GET    | `/api/users`               | Lista usuários                         |
| GET    | `/api/users/{id}`          | Detalhe do usuário                     |
| POST   | `/api/users`               | Cria usuário (admin)                   |
| PUT    | `/api/users/{id}`          | Edita usuário                          |
| DELETE | `/api/users/{id}`          | Exclui usuário (admin)                 |
| GET    | `/api/atendentes`          | Lista atendentes (para selects)        |
| GET    | `/api/availability`        | Janelas de expediente de um atendente  |
| POST   | `/api/availability`        | Cadastra disponibilidade (admin)       |
| GET    | `/api/schedule/available`  | Horários livres de um atendente/data   |
| POST   | `/api/appointments`        | Agenda e ocupa um horário              |
| DELETE | `/api/appointments/{id}`   | Cancela e libera o horário             |
| GET    | `/api/horarios`            | Lista o catálogo de slots              |
| POST   | `/api/horarios`            | Cria slot (admin)                      |
| PUT    | `/api/horarios/{id}`       | Edita slot (admin)                     |
| DELETE | `/api/horarios/{id}`       | Remove slot do catálogo (admin)        |

Há uma coleção do Postman pronta em `backend/postman/` — veja
[`backend/postman/README.md`](backend/postman/README.md) para instruções.

## Testes

Testes de integração rodam contra a stack no ar (com o banco populado pelo seed):

```bash
# Todos os conjuntos
docker compose exec backend php tests/api_test.php

# Um conjunto específico (ex.: usuários)
docker compose exec backend php tests/cases/users.php
```

## Configuração

Variáveis de ambiente (veja os `*.env.example`):

**Backend** (`backend/.env`)

| Variável      | Padrão              | Descrição                                  |
|---------------|---------------------|--------------------------------------------|
| `DB_HOST`     | `db`                | Host do PostgreSQL                         |
| `DB_PORT`     | `5432`              | Porta do PostgreSQL                        |
| `DB_NAME`     | `fiesc`             | Nome do banco                              |
| `DB_USER`     | `fiesc`             | Usuário do banco                           |
| `DB_PASSWORD` | `fiesc`             | Senha do banco                             |
| `APP_ENV`     | `local`             | Ambiente da aplicação                      |
| `JWT_SECRET`  | —                   | Segredo para assinar os tokens JWT         |
| `CORS_ORIGIN` | `*`                 | Origem do frontend autorizada (CORS)       |

**Frontend** (`frontend/.env`)

| Variável       | Padrão                  | Descrição                                |
|----------------|-------------------------|------------------------------------------|
| `API_BASE_URL` | `http://localhost:8000` | URL da API acessível pelo navegador      |

