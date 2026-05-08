# Sistema de Inscrições – Interclasse SESI-SP 2026

Sistema web completo para inscrições do Interclasse do SESI-SP destinado aos alunos do Ensino Fundamental II.

## Requisitos

- PHP 7.4+ (recomendado PHP 8.x)
- MySQL 5.7+ ou MariaDB 10+
- XAMPP, WAMP, LAMP ou similar

## Instalação no XAMPP

1. **Copiar os arquivos:**
   - Extraia a pasta `fund2` para `C:\xampp\htdocs\` (Windows) ou `/opt/lampp/htdocs/` (Linux)

2. **Criar o banco de dados:**
   - Acesse o phpMyAdmin em `http://localhost/phpmyadmin`
   - Clique em "Importar"
   - Selecione o arquivo `fund2.sql`
   - Clique em "Executar"

3. **Configurar a conexão:**
   - Abra `fund2/config/db.php`
   - Ajuste as constantes conforme seu ambiente:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');
     define('DB_PASS', '');       // senha do MySQL (padrão XAMPP: vazio)
     define('DB_NAME', 'fund2');
     ```

4. **Acessar o sistema:**
   - Site principal: `http://localhost/fund2/`
   - Painel administrativo: `http://localhost/fund2/admin/`

## Credenciais de Acesso

| Campo   | Valor |
|---------|-------|
| Usuário | admin |
| Senha   | senai |

> **Segurança:** Altere a senha padrão em produção. Gere um novo hash com:
> ```php
> echo password_hash('sua_nova_senha', PASSWORD_BCRYPT);
> ```
> E substitua o valor na tabela `admins` do banco de dados.

## Funcionalidades

### Portal do Aluno
- Contagem regressiva adaptada por série (6º/7º → 20/mai; 8º/9º → 19/mai)
- Formulário de inscrição em 4 etapas com barra de progresso
- Seleção de até 2 modalidades esportivas
- Aceite obrigatório dos termos e condições
- Página de confirmação com número de inscrição

### Painel Administrativo
- Login seguro com hash de senha
- Listagem completa de inscrições com filtros
- Busca por nome e filtro por série
- Gráficos interativos (inscritos por série e por modalidade)
- Edição e exclusão de inscrições com confirmação
- Exportação em CSV (Excel) e PDF (via impressão)
- Módulo de chaveamento com formato eliminatório

### Módulo de Chaveamento
- Geração automática de confrontos por série e modalidade
- Formato mata-mata (eliminatório)
- Suporte a BYE quando o número não é potência de 2
- Registro de vencedores de cada partida

## Estrutura de Arquivos

```
fund2/
├── index.php           # Página principal + formulário de inscrição
├── inscricao.php       # Processamento do formulário (POST)
├── confirmacao.php     # Confirmação de inscrição
├── fund2.sql           # Banco de dados (importar no phpMyAdmin)
├── config/
│   └── db.php          # Configuração da conexão com o banco
├── admin/
│   ├── login.php       # Tela de login administrativo
│   ├── index.php       # Painel principal com gráficos
│   ├── editar.php      # Editar inscrição
│   ├── excluir.php     # Excluir inscrição
│   ├── chaveamento.php # Módulo de chaveamento
│   ├── exportar.php    # Exportação CSV / PDF
│   └── logout.php      # Sair do painel
└── assets/
    └── logo.jpg        # Logo SESI Esporte
```

## Modalidades Disponíveis

| ID | Modalidade         |
|----|-------------------|
| 1  | Handebol Masculino |
| 2  | Handebol Feminino  |
| 3  | Vôlei Misto        |

## Datas dos Jogos

| Série       | Data       |
|-------------|------------|
| 8º e 9º Ano | 19/05/2026 |
| 6º e 7º Ano | 20/05/2026 |

## Tecnologias Utilizadas

- **Backend:** PHP puro (sem frameworks)
- **Banco de dados:** MySQL com PDO/MySQLi
- **Frontend:** Tailwind CSS (CDN), JavaScript vanilla
- **Gráficos:** Chart.js
- **Segurança:** password_hash, htmlspecialchars, filter_input, prepared statements
