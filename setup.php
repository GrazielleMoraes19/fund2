<?php
/**
 * setup.php — Executar UMA VEZ após importar o banco de dados.
 * Gera o hash correto da senha do admin e atualiza o banco.
 * APAGUE este arquivo após usar.
 */
require_once 'config/db.php';

$conn = getConnection();
$hash = password_hash('senai', PASSWORD_BCRYPT);
$stmt = $conn->prepare("UPDATE admins SET senha = ? WHERE usuario = 'admin'");
$stmt->bind_param('s', $hash);
$stmt->execute();
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Setup – Interclasse SESI-SP</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center">
<div class="bg-white rounded-2xl shadow-xl p-8 max-w-sm w-full text-center">
    <div class="text-5xl mb-4">✅</div>
    <h1 class="text-2xl font-bold text-gray-800 mb-2">Setup Concluído!</h1>
    <p class="text-gray-600 mb-1">Senha do admin configurada com sucesso.</p>
    <p class="text-gray-500 text-sm mb-6">Usuário: <strong>admin</strong> · Senha: <strong>senai</strong></p>
    <p class="text-red-600 font-semibold text-sm mb-4">⚠️ Apague o arquivo <code>setup.php</code> agora!</p>
    <a href="admin/login.php" class="block bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-xl transition">Ir para o Painel Admin</a>
</div>
</body>
</html>
