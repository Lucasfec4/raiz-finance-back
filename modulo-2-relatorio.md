# Relatório de Conclusão — Módulo 2: Fundação, Especificação & Arquitetura

**Projeto**: RaizFinance  
**Data**: 2026-12-16  
**Autor**: Piloto (IA) sob a navegação do Desenvolvedor  
**Objetivo do Módulo**: Alinhar a documentação viva (`CLAUDE.md`) com a infraestrutura real do Módulo 1, definir a modelagem do banco de dados, formalizar as regras de negócio e especificar a arquitetura em camadas (**Repository Pattern**) e os endpoints da API RESTful antes da escrita dos testes (Módulo 3).

---

## 1. Alinhamento da Documentação e Infraestrutura (Módulo 1 → Módulo 2)

1. **Fonte Única de Verdade (`CLAUDE.md`)**:
   - O arquivo `CLAUDE.md` na raiz foi consolidado como especificação principal do projeto, eliminando contradições com `finance-back/CLAUDE.md`, `finance-back/AGENTS.md`, `finance-back/README.md` e `Raiz-finance/README.md`.
   - Registradas as variáveis de ambiente por serviço (`db`, `app`, `web`) e a seção de **Common Hurdles** (`WATCHPACK_POLLING=true`, pacotes `libfreetype6-dev` / `libjpeg62-turbo-dev` para extensão `gd`, `LF` vs `CRLF` no WSL 2 e `git rm --cached`).
2. **Ajustes Finais no Docker Compose (`docker-compose.yml`)**:
   - Adicionado **`healthcheck`** (`mysqladmin ping`) no serviço `db` (MySQL 8.0) e **`condition: service_healthy`** no `depends_on` do serviço `app`, garantindo que o Laravel só inicialize após o MySQL estar pronto para conexões.
   - Padronizados os arquivos para **`Dockerfile`** (com `D` maiúsculo) em `finance-back/` e `Raiz-finance/` para compatibilidade *case-sensitive* no Linux.
   - Alinhado o mapeamento de portas do backend `app` para **`8000:8000`** (compatível com `EXPOSE 8000` e `APP_URL`).

---

## 2. Modelagem do Banco de Dados (6 Entidades)

1. **`users` (`User`)**:
   - `id`, `name` (nome completo), `nickname` (como o usuário é chamado no sistema/notificações), `email` (`UNIQUE`, usado no login), `password` (hash Bcrypt/Argon2id), `created_at`, `updated_at`.
2. **`password_reset_tokens`**:
   - Tabela separada para recuperação de senha (`email`, `token` em hash com expiração, `created_at`).
3. **`debts` (`Debt`)**:
   - Tabela única para dívidas e empréstimos com terceiros: `id`, `user_id` (FK → `users.id`), `type` (Enum: `payable` | `receivable`), `person_name`, `description` (nullable), `amount` (`DECIMAL(10,2)`), `status` (Enum: `pending` | `paid`), `due_date` (nullable), `paid_at` (nullable), `created_at`, `updated_at`.
4. **`categories` (`Category`)**:
   - `id`, `user_id` (FK → `users.id`, nullable para categorias padrão do sistema), `name`, `color` (nullable), `created_at`, `updated_at`.
5. **`transactions` (`Transaction`)**:
   - `id`, `user_id` (FK → `users.id`), `category_id` (FK → `categories.id`, nullable), `type` (Enum: `expense` | `income`), `description`, `amount` (`DECIMAL(10,2)`), `occurred_at` (`DATE`, base para os ciclos temporais), `created_at`, `updated_at`.
6. **`receipts` (`Receipt`)**:
   - Central de comprovantes: `id`, `user_id` (FK → `users.id`), `transaction_id` (FK → `transactions.id`, nullable), `title` (nullable), `file_path`, `original_name`, `file_type`, `size_bytes`, `issued_at` (`DATE`, nullable), `created_at`, `updated_at`.

---

## 3. Regras de Negócio Definidas

* **Segurança & Isolamento**: Todos os recursos financeiros (`transactions`, `categories` personalizadas, `receipts`, `debts`) pertencem a um `user_id`; um usuário nunca acessa ou altera dados de outro.
* **Lançamentos & Ciclos Temporais**: `amount > 0`; `occurred_at` é obrigatório e alimenta os filtros **semanal, mensal e anual**; o resumo calcula `total_entradas - total_gastos` no período.
* **Central de Comprovantes**: Aceita apenas `PDF`, `JPG`, `JPEG` e `PNG` (limite sugerido de 5 MB); vinculação opcional a uma transação do mesmo usuário; exclusão do registro remove também o arquivo físico no Storage.
* **Dívidas & Empréstimos (`debts`)**: `amount > 0`; toda dívida nasce com `status = 'pending'` e **permanece pendente enquanto não for marcada explicitamente como concluída (`paid`)** (sem alteração automática de estado). Ao marcar como `paid`, preenche `paid_at`; ao reabrir para `pending`, limpa `paid_at = null`.

---

## 4. Arquitetura em Camadas (Repository Pattern) & Endpoints RESTful

* **Fluxo Oficial da Aplicação**:
  `Route (api.php)` → `FormRequest` → `Controller` → `Service` → `Repository Interface (Contracts/)` → `Eloquent Repository` → `Model` → `MySQL` → `API Resource`
* **Domínios Estruturados**:
  - **Auth**: `AuthController` → `AuthService` → `UserRepositoryInterface` / `EloquentUserRepository`
  - **Categories**: `CategoryController` → `CategoryService` → `CategoryRepositoryInterface` / `EloquentCategoryRepository`
  - **Transactions**: `TransactionController` → `TransactionService` → `TransactionRepositoryInterface` / `EloquentTransactionRepository`
  - **Receipts**: `ReceiptController` → `ReceiptService` → `ReceiptRepositoryInterface` / `EloquentReceiptRepository`
  - **Debts**: `DebtController` → `DebtService` → `DebtRepositoryInterface` / `EloquentDebtRepository`
* **Endpoints Mapeados (`routes/api.php`)**:
  - **Públicos**: `POST /api/auth/register`, `POST /api/auth/login`, `POST /api/auth/forgot-password`, `POST /api/auth/reset-password`.
  - **Protegidos (`auth:sanctum`)**: `/api/auth/me`, `/api/auth/logout`, CRUD de `/api/categories`, CRUD + `/summary` de `/api/transactions` (com filtros `cycle`, `date`, `type`, `category_id`), CRUD + `/download` de `/api/receipts`, e CRUD + `PATCH /api/debts/{debt}/status` de `/api/debts` (com filtros `type`, `status`).

---

## 5. Conceitos Fundamentais Aprendidos (Foco para Avaliação / NotebookLM)

* **Entidades vs. Ações na Modelagem**: Por que tabelas representam entidades no plural (`users`, `debts`, `transactions`) e não ações (`login`) ou telas/modais.
* **Dados Temporários e Segurança**: Por que `password_reset_tokens` fica separada de `users` (validade curta + hash), e por que senhas usam **hash unidirecional com salt** (`Hash::check()`), nunca texto puro ou criptografia reversível.
* **Princípio YAGNI & Modelagem Enxuta**: Como evitar tabelas duplicadas usando **Enums** (`payable` | `receivable` em `debts`, `expense` | `income` em `transactions`) e como **ciclos temporais** são filtros calculados sobre `occurred_at`, sem tabelas por período.
* **Tipos Monetários**: Por que usar `DECIMAL(10,2)` (ou inteiros em centavos) e nunca `FLOAT`/`DOUBLE` para dinheiro.
* **Storage vs. BLOB**: Por que salvar arquivos no Storage e guardar apenas `file_path` e metadados (`original_name`, `file_type`, `size_bytes`) no MySQL.
* **Repository Pattern & Inversão de Dependência (SOLID)**: Como separar regras de negócio (*Services*) de queries (*Repositories* atrás de *Interfaces*) desacopla o código e viabiliza testes unitários com **mocks** no Módulo 3 (TDD).
* **Autenticação SPA ↔ API**: Uso do **Laravel Sanctum** para validar credenciais no backend sem expor hashes ao frontend React.

---
*Relatório gerado para documentação de aprendizado e validação no NotebookLM. Pronto para a prova do Módulo 2!*
