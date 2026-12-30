<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

# Contexto do Projeto RaizFinance (Backend)

> **Fonte Única de Verdade do Projeto**: Consulte [../CLAUDE.md](../CLAUDE.md) para a especificação completa do **RaizFinance** (visão de produto, infraestrutura Docker completa, regras de negócio, arquitetura de dados, *Common Hurdles* e roteiro dos 7 Módulos no Método Fábio Akita).

## Resumo Operacional para o Agente no Backend (`finance-back/`)
- **Ambiente Real (Docker Compose na raiz `../docker-compose.yml`)**:
  - Serviço `app`: PHP **8.4-FPM** (`Finance-Back/dockerfile`), rodando `php artisan serve --host=0.0.0.0 --port=8080`, com volume `vendor_data:/var/www/vendor` (Linux/WSL 2 nativo). *(Nota: prevalece o PHP 8.4 do contêiner `app`.)*
  - Serviço `db`: **MySQL 8.0** (`DB_HOST=db`, `DB_PORT=3306`, `DB_DATABASE=raiz_finance`, `DB_USERNAME=finance_user`), com volume `db_data` na rede `raiz_network` (exposto em `localhost:3011`).
  - Serviço `web`: Node **22-alpine** (`Raiz-finance/dockerfile`), porta `5173`, com proxy Vite `/api` → `http://app:8080` (sem preflight CORS no dev).
- **Metodologia & Regras Obrigatórias**:
  - **Pair Programming**: Desenvolvedor = Navegador; IA = Piloto.
  - **TDD Obliterante (Red → Green → Refactor)**: Nenhum código funcional ou regra de negócio pode ser escrito antes de um teste automatizado que falhe primeiro.
  - **Estado Atual (2026-12-23)**: **Módulos 1 a 6 concluídos** — Backend **85/85 PHPUnit Green** (`287 assertions`, `Pint` aprovado) cobrindo `Auth`, `Categories`, `Transactions`, `Receipts` e `Debts`; Frontend (`Raiz-finance/`) **23/23 Vitest Green** (`6 test files`, incluindo `useCurrentMonth.test.ts`). Migrations já executadas no MySQL.
- **Comandos via Docker**:
  ```bash
  docker compose exec app php artisan test --compact
  docker compose exec app php artisan migrate
  docker compose exec app vendor/bin/pint --dirty --format agent
  ```

## Estrutura de Pastas Oficial (`Finance-Back/`)
```text
Finance-Back/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/    # Controllers enxutos (delegam para Services)
│   │   ├── Requests/           # FormRequests de validação por domínio:
│   │   │   ├── Auth/
│   │   │   ├── Category/
│   │   │   ├── Transaction/
│   │   │   ├── Receipt/
│   │   │   └── Debt/
│   │   └── Resources/          # Eloquent API Resources (ocultam dados sensíveis)
│   ├── Models/                 # Models do Eloquent
│   ├── Providers/              # Bindings de interfaces (AppServiceProvider)
│   ├── Repositories/
│   │   ├── Contracts/          # Interfaces (ex.: UserRepositoryInterface)
│   │   └── Eloquent/           # Implementações Eloquent com queries
│   └── Services/
│       ├── Contracts/          # Interfaces de serviços externos (ex.: MailServiceInterface)
│       └── *Service.php        # Regras de negócio isoladas
├── database/
│   ├── factories/              # Factories para testes
│   └── migrations/             # Migrations MySQL / SQLite (:memory:)
├── routes/
│   └── api.php                 # Endpoints públicos e protegidos (auth:sanctum)
└── tests/
    ├── Feature/Api/            # Testes de integração HTTP
    └── Unit/Services/          # Testes unitários com Mockery
```

## Decisões Importantes & Estado dos Endpoints
- **Rate Limiting (`routes/api.php`):** `throttle:30,1` nas rotas de `/api/auth/*` e `throttle:120,1` nas rotas autenticadas (`auth:sanctum`).
- **Isolamento por `user_id`:** todas as rotas privadas retornam `403 Forbidden` ao tentar acessar/editar/excluir/baixar registros de outro usuário (ou alterar categoria padrão `user_id = null`).
- **Recuperação de senha:** token salvo em **hash** com expiração de **5 minutos** em `password_reset_tokens`; e-mail em HTML via **PHPMailer** (`PhpMailerService`, configurado por `MAIL_*` no `.env`; em `APP_ENV=testing` não abre socket SMTP). O campo `token` no JSON de `forgot-password` é retornado apenas em `APP_ENV=local|testing`.
- **Comprovantes (`Receipts`):** apenas `PDF`, `JPG`, `JPEG` e `PNG` até 5 MB; inclui `PUT /api/receipts/{receipt}` para edição de metadados; exclusão remove o arquivo físico do Storage e o registro no banco; `ReceiptService` recebe `Filesystem` via binding contextual no `AppServiceProvider`.
- **Dívidas (`Debts`):** sempre nascem `pending` com `paid_at = null` (sem mudança automática em vencidas); `paid` preenche `paid_at`, `pending` limpa `paid_at = null`.
- **Git / Segurança:** `/.agents/` está no `.gitignore` (removido do índice Git). Nenhum `.env`, `.sqlite` ou segredo está versionado.

## Próximos Passos (O que Falta Fazer)
1. **Componentização dos cards** no frontend (`Raiz-finance/`), feita manualmente pelo usuário.
2. **Login por `nickname` OU `email` no backend** (hoje aceita apenas `email`; implementar via TDD quando solicitado).
3. **2FA** (melhoria futura de Auth).
4. **Módulo 7 — CI/CD & Deploy** (planejado R$ 0/mês: Frontend na Vercel/Cloudflare Pages, Backend no Cloud Run com `min-instances=0` ou Render, MySQL no TiDB Cloud Serverless ou Aiven).
5. **Auditorias / limpeza menor:** revisar advisory de `composer audit`, `npm audit` e remover linha `version: '3.8'` obsoleta em `docker-compose.yml`.

</laravel-boost-guidelines>
