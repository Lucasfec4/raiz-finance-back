# Relatório de Conclusão — Módulo 1: AI Jail, Isolamento & Configuração de Ambiente Docker

**Projeto**: RaizFinance  
**Data**: 2026-12-11  
**Autor**: Piloto (IA) sob a navegação do Desenvolvedor  
**Objetivo do Módulo**: Estabelecer o isolamento do ambiente de desenvolvimento utilizando Docker e Docker Compose, garantindo portabilidade, padronização de mercado e independência de sistema operacional.

---

## 1. Visão Geral da Arquitetura de Contêineres (Docker Compose)
O projeto foi estruturado utilizando a especificação moderna do Docker Compose para orquestrar três serviços isolados e integrados através de uma rede virtual privada (`raiz_network`):

1. **Serviço de Banco de Dados (`db` - MySQL 8.0)**:
   - **Função**: Armazenar todas as entidades transacionais e relacionais do RaizFinance.
   - **Porta**: Mapeada da porta interna `3306` do MySQL para a porta `3011` na máquina hospedeira (`3011:3306`).
   - **Persistência**: Utiliza um volume nomeado (`db_data`) para garantir que os dados binários do MySQL não sejam perdidos ao reiniciar ou destruir o contêiner.

2. **Serviço de Backend (`app` - Laravel / PHP 8.2-FPM)**:
   - **Função**: Fornecer a API RESTful em PHP/Laravel.
   - **Build**: Utiliza um `Dockerfile` customizado (`finance-back/Dockerfile`) baseado na imagem oficial `php:8.2-fpm`.
   - **Dependências e Extensões**: Instalação de bibliotecas essenciais para o funcionamento do Laravel e manipulação de imagens, incluindo `pdo_mysql`, `mbstring`, `exif`, `pcntl`, `bcmath` e `gd` (configurada explicitamente com suporte a FreeType e JPEG).
   - **Volumes**: Vincula a pasta local `./finance-back` ao diretório `/var/www` do contêiner (bind mount) para edição em tempo real.

3. **Serviço de Frontend (`web` - React / Node.js / Vite)**:
   - **Função**: Servir a interface SPA (Single Page Application) em React com TypeScript.
   - **Build**: Utiliza um `Dockerfile` baseado em Node.js (`node:20-alpine`).
   - **Execução**: Roda o servidor de desenvolvimento do Vite na porta padrão `5173` (`npm run dev -- --host`), com suporte a poling (`WATCHPACK_POLLING=true`) para sincronização eficiente de arquivos entre sistemas operacionais.

---

## 2. Conceitos Fundamentais Aprendidos (Foco para Avaliação / NotebookLM)

Os seguintes tópicos conceituais foram abordados durante a construção guiada e são cruciais para a compreensão do ecossistema:

* **Orquestração com Docker Compose**: Como um único arquivo YAML (`docker-compose.yml`) unifica a subida de múltiplos serviços, gerencia dependências (`depends_on`), redes e portas de forma declarativa.
* **Volumes de Bind vs. Volumes Nomeados**:
  - *Bind Mounts* (`./pasta:/caminho`): Espelham o código-fonte da máquina física para dentro do contêiner, permitindo desenvolvimento ágil (hot reload).
  - *Volumes Nomeados* (`db_data:/var/lib/mysql`): Gerenciados nativamente pelo Docker para salvaguardar dados persistentes de banco de dados fora do ciclo de vida efêmero dos contêineres.
* **Redes Docker (Networks)**: O isolamento de contêineres em uma *bridge network* (`raiz_network`), permitindo que o backend se comunique com o banco de dados utilizando apenas o nome do serviço (`db`) como hostname, sem necessidade de configurar endereços IP estáticos.
* **Port Mapping (`HOST:CONTAINER`)**: A lógica de expor portas para a máquina local (ex: `3011:3306`), onde a porta da esquerda é a porta acessível na máquina física e a da direita é a porta onde o serviço escuta internamente no contêiner.
* **Compilação de Extensões PHP (`GD`)**: A necessidade de instalar pacotes de desenvolvimento do sistema operacional (`libfreetype6-dev`, `libjpeg62-turbo-dev`) antes de compilar extensões complexas do PHP como a biblioteca gráfica `GD`.
* **Portabilidade entre Sistemas Operacionais (Linux / Windows WSL 2)**: Como o Docker gerencia o sistema de arquivos através do WSL 2 no Windows, e a importância de atentar-se a detalhes como quebras de linha (`LF` vs `CRLF`) em scripts executados dentro de contêineres baseados em Linux.
* **Gerenciamento de Versionamento (Git)**: Como utilizar comandos como `git rm --cached` para remover o rastreamento indesejado de arquivos e pastas gerados pelo ambiente sem apagá-los do disco rígido.

---
*Relatório gerado para documentação de aprendizado e validação no NotebookLM. Pronto para a prova do Módulo 1!*
