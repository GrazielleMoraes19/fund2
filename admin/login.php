<?php
session_start();
require_once '../config/db.php';

if (!empty($_SESSION['admin_logado'])) { header('Location: index.php'); exit; }

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim(filter_input(INPUT_POST, 'usuario', FILTER_SANITIZE_SPECIAL_CHARS));
    $senha   = $_POST['senha'] ?? '';

    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id, senha FROM admins WHERE usuario = ?");
    $stmt->bind_param('s', $usuario);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();

    if ($row && (password_verify($senha, $row['senha']) || md5($senha) === $row['senha'])) {
        $_SESSION['admin_logado']  = true;
        $_SESSION['admin_usuario'] = $usuario;
        header('Location: index.php');
        exit;
    }
    $erro = 'Usuário ou senha incorretos.';
}
?>  
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso Administrativo – Interclasse SESI-SP 2026</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; box-sizing: border-box; }

        /* Background animado */
        body {
            background-color: #080808;
            overflow: hidden;
            min-height: 100vh;
        }

        /* Grade de pontos animada */
        .grid-bg {
            position: fixed; inset: 0; z-index: 0;
            background-image:
                radial-gradient(circle, #E30613 1px, transparent 1px);
            background-size: 40px 40px;
            opacity: 0.06;
            animation: gridMove 20s linear infinite;
        }
        @keyframes gridMove {
            0%   { background-position: 0 0; }
            100% { background-position: 40px 40px; }
        }

        /* Glow vermelho lateral */
        .glow-left {
            position: fixed;
            left: -200px; top: 50%;
            transform: translateY(-50%);
            width: 500px; height: 600px;
            background: radial-gradient(ellipse, rgba(227,6,19,0.25) 0%, transparent 70%);
            pointer-events: none; z-index: 0;
        }
        .glow-right {
            position: fixed;
            right: -200px; top: 30%;
            width: 400px; height: 500px;
            background: radial-gradient(ellipse, rgba(227,6,19,0.12) 0%, transparent 70%);
            pointer-events: none; z-index: 0;
        }

        /* Linha vermelha topo */
        .top-bar {
            position: fixed; top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, transparent, #E30613 30%, #E30613 70%, transparent);
            z-index: 100;
        }

        /* Card */
        .login-card {
            position: relative; z-index: 10;
            background: rgba(15,15,15,0.95);
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow:
                0 0 0 1px rgba(227,6,19,0.1),
                0 40px 80px rgba(0,0,0,0.6),
                inset 0 1px 0 rgba(255,255,255,0.05);
            backdrop-filter: blur(20px);
        }

        /* Input */
        .input-field {
            background: rgba(255,255,255,0.04);
            border: 1.5px solid rgba(255,255,255,0.1);
            color: #fff;
            transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
        }
        .input-field:focus {
            outline: none;
            border-color: #E30613;
            background: rgba(227,6,19,0.06);
            box-shadow: 0 0 0 3px rgba(227,6,19,0.12);
        }
        .input-field::placeholder { color: rgba(255,255,255,0.25); }

        /* Botão */
        .btn-login {
            background: linear-gradient(135deg, #E30613, #b8040f);
            box-shadow: 0 4px 20px rgba(227,6,19,0.35);
            transition: transform 0.15s, box-shadow 0.15s, filter 0.15s;
        }
        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 30px rgba(227,6,19,0.5);
            filter: brightness(1.05);
        }
        .btn-login:active { transform: translateY(0); }

        /* Separador */
        .divider {
            display: flex; align-items: center; gap: 12px;
            color: rgba(255,255,255,0.2); font-size: 11px;
        }
        .divider::before, .divider::after {
            content: ''; flex: 1;
            height: 1px; background: rgba(255,255,255,0.08);
        }

        /* Fade in */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(28px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .fade-up { animation: fadeUp 0.6s cubic-bezier(0.22,1,0.36,1) both; }

        /* Label acima */
        .field-label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.4);
            margin-bottom: 6px;
        }

        /* Shake animation no erro */
        @keyframes shake {
            0%,100%{transform:translateX(0)}
            20%{transform:translateX(-6px)}
            40%{transform:translateX(6px)}
            60%{transform:translateX(-4px)}
            80%{transform:translateX(4px)}
        }
        .shake { animation: shake 0.4s ease; }

        /* Badge segurança */
        .security-badge {
            display: inline-flex; align-items: center; gap: 5px;
            background: rgba(34,197,94,0.08);
            border: 1px solid rgba(34,197,94,0.2);
            border-radius: 20px;
            padding: 3px 10px;
            font-size: 10px;
            color: rgba(34,197,94,0.8);
            font-weight: 600;
        }

        /* Ícone olho */
        .eye-btn {
            position: absolute; right: 14px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: rgba(255,255,255,0.3);
            transition: color 0.2s;
            padding: 4px;
        }
        .eye-btn:hover { color: rgba(255,255,255,0.7); }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen px-4 py-8">

    <!-- Decorações de fundo -->
    <div class="grid-bg"></div>
    <div class="glow-left"></div>
    <div class="glow-right"></div>
    <div class="top-bar"></div>

    <div class="w-full max-w-[400px] fade-up" style="animation-delay:.05s">

        <!-- Logo + Título -->
        <div class="text-center mb-8">
            <div class="inline-block relative mb-5">
                <div class="absolute inset-0 blur-2xl opacity-40" style="background:radial-gradient(circle, #E30613, transparent 70%);"></div>
                <img src="../assets/logo.png" alt="SESI Esporte" class="relative h-20 w-auto mx-auto drop-shadow-2xl">
            </div>

            <p class="text-xs font-bold tracking-[0.25em] text-red-500 uppercase mb-2">Área Restrita</p>
            <h1 class="text-white font-black text-2xl sm:text-3xl tracking-tight">
                Painel <span style="color:#E30613">Admin</span>
            </h1>
            <p class="text-gray-600 text-sm mt-1">Interclasse SESI-SP 2026</p>
        </div>

        <!-- Card principal -->
        <div class="login-card rounded-2xl p-6 sm:p-8">

            <!-- Badge segurança -->
            <div class="flex justify-center mb-6">
                <span class="security-badge">
                    Conexão segura · Acesso protegido
                </span>
            </div>

            <!-- Erro -->
            <?php if ($erro): ?>
            <div id="erro-box" class="bg-red-950/70 border border-red-700/60 text-red-300 rounded-xl px-4 py-3 mb-5 text-sm flex items-center gap-2 shake">
                <span class="text-lg flex-shrink-0">⚠️</span>
                <span><?= htmlspecialchars($erro) ?></span>
            </div>
            <?php endif; ?>

            <!-- Formulário -->
            <form method="POST" id="login-form" class="space-y-5">

                <!-- Usuário -->
                <div>
                    <label for="usuario" class="field-label">Usuário</label>
                    <div class="relative">
                        <input
                            type="text"
                            id="usuario"
                            name="usuario"
                            placeholder="Digite seu usuário"
                            autocomplete="username"
                            value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>"
                            class="input-field w-full rounded-xl px-4 py-3.5 text-sm pr-11"
                        >
                        <span class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-600 text-base pointer-events-none">👤</span>
                    </div>
                </div>

                <!-- Senha -->
                <div>
                    <label for="senha" class="field-label">Senha</label>
                    <div class="relative">
                        <input
                            type="password"
                            id="senha"
                            name="senha"
                            placeholder="Digite sua senha"
                            autocomplete="current-password"
                            class="input-field w-full rounded-xl px-4 py-3.5 text-sm pr-11"
                        >
                        <button type="button" class="eye-btn" onclick="toggleSenha()" id="eye-btn" title="Mostrar/ocultar senha">
                            <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Botão -->
                <button type="submit" class="btn-login w-full text-white font-black py-3.5 rounded-xl text-base tracking-wide mt-2" id="btn-submit">
                    Entrar no Painel
                </button>
            </form>

            <!-- Divider -->
            <div class="divider my-6">acesso exclusivo</div>

            <!-- Info credenciais -->
            <div class="bg-white/[0.03] border border-white/[0.06] rounded-xl px-4 py-3 text-center">
                <p class="text-gray-700 text-xs mt-0.5">Execute <code class="text-red-700">setup.php</code> para ativar hash seguro</p>
            </div>
        </div>

        <!-- Rodapé -->
        <div class="text-center mt-6 flex items-center justify-center gap-4">
            <a href="../index.php" class="text-gray-700 hover:text-gray-400 text-xs transition">← Voltar ao site</a>
            <span class="text-gray-800">·</span>
            <span class="text-gray-700 text-xs">© 2026 SESI-SP</span>
        </div>

    </div>

<script>
    // Mostrar/ocultar senha
    function toggleSenha() {
        const input = document.getElementById('senha');
        const icon  = document.getElementById('eye-icon');
        const show  = input.type === 'password';
        input.type  = show ? 'text' : 'password';
        icon.innerHTML = show
            ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>'
            : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
    }

    // Loading no submit
    document.getElementById('login-form').addEventListener('submit', function() {
        const btn = document.getElementById('btn-submit');
        btn.disabled = true;
        btn.textContent = 'Verificando...';
        btn.style.opacity = '0.7';
    });

    // Foco automático no campo usuário (se vazio)
    window.addEventListener('DOMContentLoaded', function() {
        const u = document.getElementById('usuario');
        if (!u.value) u.focus();
        else document.getElementById('senha').focus();
    });
</script>
</body>
</html>
