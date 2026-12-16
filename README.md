<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Sobre o Projeto
Este é o repositório do **Backend** da aplicação de finanças desenvolvido em Laravel.

---

## 🚀 Como Executar o Projeto

### 🐳 Docker Compose (Recomendado — ambiente padrão do projeto)
Na raiz do repositório (`finance/`), suba os contêineres (`db` MySQL 8.0, `app` PHP 8.2 e `web` Vite):

```bash
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Para executar os testes:
```bash
docker compose exec app php artisan test --compact
```

---

### Execução Local Alternativa (sem Docker)

Escolha o tutorial correspondente ao seu sistema operacional abaixo:

---

### 🐧 Linux (Ubuntu / Debian / Fedora)

#### 1. Pré-requisitos
Certifique-se de ter instalado no seu sistema:
- PHP (>= 8.2)
- Composer
- Git
- Extensões do PHP comuns (como `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`)

#### 2. Passo a Passo
Abra o terminal na pasta do projeto e execute os comandos:

```bash
# 1. Copiar o arquivo de configuração de ambiente
cp .env.example .env

# 2. Instalar as dependências do PHP
composer install

# 3. Gerar a chave de segurança da aplicação
php artisan key:generate

# 4. Configurar o banco de dados no arquivo .env (caso use SQLite, você pode criar um arquivo vazio):
touch database/database.sqlite

# 5. Executar as migrações do banco de dados
php artisan migrate

# 6. Iniciar o servidor de desenvolvimento local
php artisan serve
```

O servidor estará rodando em: `http://127.0.0.1:8000`

---

### 🪟 Windows

#### 1. Pré-requisitos
Certifique-se de ter instalado:
- PHP para Windows (recomendado gerenciar via [PHP.new](https://php.new) ou instalar o [Laragon](https://laragon.org/) / XAMPP que já vêm com PHP e Composer configurados).
- Composer instalado e adicionado ao PATH do sistema.
- Git para Windows.

#### 2. Passo a Passo
Abra o **PowerShell** ou o **Prompt de Comando (CMD)** na pasta do projeto e execute:

```powershell
# 1. Copiar o arquivo de configuração de ambiente
copy .env.example .env

# 2. Instalar as dependências do PHP
composer install

# 3. Gerar a chave de segurança da aplicação
php artisan key:generate

# 4. Configurar o banco de dados (se for usar SQLite, certifique-se que o arquivo database.sqlite existe na pasta database/)
# No PowerShell você pode criar um arquivo vazio com:
New-Item -ItemType File database/database.sqlite

# 5. Executar as migrações do banco de dados
php artisan migrate

# 6. Iniciar o servidor de desenvolvimento local
php artisan serve
```

O servidor estará rodando em: `http://127.0.0.1:8000`

---

## Licença
Este projeto é open-source sob a licença [MIT license](https://opensource.org/licenses/MIT).
