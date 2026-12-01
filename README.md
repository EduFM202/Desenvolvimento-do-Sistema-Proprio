# 🎬 AniWorld — Sistema Web de Gerenciamento de Animes e Estúdios

![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-Puro-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![Status](https://img.shields.io/badge/Status-Conclu%C3%ADdo%20(Sprint%202)-brightgreen?style=for-the-badge)

Aplicação web dinâmica, responsiva e segura voltada à curadoria digital e ao gerenciamento de um catálogo de **Animes** e **Estúdios de Animação**.

Projeto desenvolvido em grupo como **atividade final (Sprint 2)** da unidade curricular de **Backend** do Curso Técnico em Desenvolvimento de Sistemas da **Escola SENAI 118 (Santo André - SP)**.

---

## ✨ Funcionalidades

- **Autenticação e Controle de Sessão (`login.php` / `logout.php`):**
  - Acesso restrito às rotas internas com redirecionamento automático caso o usuário não esteja autenticado.
  - Verificação criptográfica de senha com **Bcrypt** (`password_verify()`).
  - Saudação personalizada na barra superior e encerramento seguro de sessão.
- **Painel Principal (`index.php`):**
  - Acesso rápido aos módulos de Estúdios, Animes e Biblioteca.
  - Exibição dinâmica dos 5 animes mais recentes cadastrados no catálogo.
- **Gerenciamento de Estúdios (`cadastro_estudio.php`):**
  - CRUD completo (cadastro, listagem, edição e exclusão).
  - Validação de unicidade de nome e upload de logo com redimensionamento automático via **PHP GD**.
  - **Bloqueio de exclusão** caso existam animes vinculados ao estúdio (`ON DELETE RESTRICT`).
  - Atalho direto para visualizar/cadastrar animes de um estúdio específico.
- **Gerenciamento de Animes (`cadastro_anime.php`):**
  - CRUD completo vinculado a um estúdio produtor.
  - Validação de links de vídeos do YouTube via **Expressão Regular (Regex)** (aceita `watch?v=`, `shorts/`, `embed/` e `youtu.be/`).
  - Upload de capa com redimensionamento automático e **remoção física** da imagem antiga ao substituir ou excluir o registro.
- **Biblioteca com Filtros Combináveis (`listagem_animes.php`):**
  - Consulta consolidada com `INNER JOIN` entre animes e estúdios.
  - Filtros simultâneos por **busca textual** (título ou estúdio), **estúdio** e **gênero**, construídos com *prepared statements* dinâmicos.
  - Preservação dos filtros ativos após operações de edição ou exclusão.

---

## 🛡️ Segurança e Conformidade (LGPD)

- **Proteção contra SQL Injection:** 100% das consultas ao banco utilizam *prepared statements* (`prepare()`, `bind_param()`, `execute()`) via `mysqli`.
- **Proteção contra XSS:** Escape de saídas dinâmicas com `htmlspecialchars()`.
- **Senhas Criptografadas:** Armazenamento exclusivo de hashes Bcrypt (`password_hash`).
- **Privacy by Design (LGPD):** Coleta mínima de dados na tabela `usuarios` e descarte físico de arquivos de mídia excluídos para evitar dados órfãos no servidor.

---

## 🛠️ Tecnologias Utilizadas

- **Frontend:** HTML5 Semântico e CSS3 Puro (tema *dark/cyberpunk* com variáveis `:root`, CSS Grid, Flexbox e Media Queries)
- **Backend:** PHP 8+ (extensões `mysqli`, `GD` e hashing `Bcrypt`)
- **Banco de Dados:** MySQL (`sistema_animes`, motor InnoDB)
- **Ambiente Local:** XAMPP (Apache + MySQL)
- **Design e Gestão:** Figma, Scrum, 5W2H e Git/GitHub

---

## 📁 Estrutura de Pastas

```text
aniworld/
├── assets/                 # Ícones, favicon e imagens estáticas (ex: banner.jpeg)
├── css/
│   ├── global.css          # Variáveis :root, reset e estilos globais
│   └── pages/              # Folhas de estilo específicas de cada tela
├── img/                    # Imagens enviadas (capas de animes e logos de estúdios)
├── bd.sql                  # Script DDL de criação do banco, tabelas e usuário padrão
├── conexao.php             # Configuração de conexão MySQLi
├── valida_sessao.php       # Middleware de proteção das rotas autenticadas
├── upload_imagem.php       # Validação e redimensionamento de imagens (GD)
├── login.php               # Tela de autenticação
├── logout.php              # Encerramento de sessão
├── index.php               # Painel principal
├── cadastro_estudio.php    # CRUD de estúdios
├── cadastro_anime.php      # CRUD de animes
└── listagem_animes.php     # Biblioteca com filtros dinâmicos
```

---

## 🚀 Como Executar o Projeto Localmente

### Pré-requisitos
- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP 8+) com a extensão **GD** habilitada no `php.ini`.

### Passo a passo

1. **Clone o repositório** dentro da pasta `htdocs` do XAMPP:
   ```bash
   git clone https://github.com/SEU-USUARIO/aniworld.git
   ```

2. **Inicie os serviços** do **Apache** e **MySQL** no painel de controle do XAMPP.

3. **Crie o banco de dados:**
   - Acesse o **phpMyAdmin** (`http://localhost/phpmyadmin`).
   - Importe ou execute o conteúdo do arquivo `bd.sql`. Isso criará o banco `sistema_animes`, as tabelas (`usuarios`, `estudios`, `animes`) e o usuário padrão.

4. **Verifique a conexão:**
   - Confira as credenciais do MySQL em `conexao.php` (por padrão no XAMPP: host `localhost`, usuário `root`, senha vazia `""`, banco `sistema_animes`).

5. **Acesse a aplicação no navegador:**
   ```text
   http://localhost/aniworld/login.php
   ```

### 🔑 Credenciais de Teste
- **Usuário:** `aniWorld`
- **Senha:** `202`

---

## 👥 Equipe de Desenvolvimento

Projeto desenvolvido no **Curso Técnico em Desenvolvimento de Sistemas — SENAI 118 (Santo André - SP)**:

- **Danielli Gonçalves Martins**
- **Eduardo Farias Moreira**
- **Julia Vitoria Silva Sanches**
- **Samilly Matos Barranova**
- **Thiago Marcelino Vieira**

**Orientador:** Prof. Dênis Dos Anjos Geres
