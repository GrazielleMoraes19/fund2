<?php
session_start();
if (empty($_SESSION['confirmacao'])) { header('Location: index.php'); exit; }
$d = $_SESSION['confirmacao'];
unset($_SESSION['confirmacao']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscrição Confirmada – Interclasse SESI-SP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family:'Inter',sans-serif; }
        body { background:linear-gradient(135deg,#080808 0%,#001200 50%,#080808 100%); }
        @keyframes fadeUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
        .fade-up { animation:fadeUp .6s ease; }
        @keyframes popIn { 0%{transform:scale(0);opacity:0} 60%{transform:scale(1.15)} 100%{transform:scale(1);opacity:1} }
        .pop-in { animation:popIn .5s ease .3s both; }
        @media print { .no-print{display:none!important} body{background:#fff;color:#000} }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center px-4 py-12">
<div class="w-full max-w-md fade-up">

    <div class="flex items-center justify-between mb-6 no-print">
        <div class="flex items-center gap-2">
            <img src="assets/logo.png" class="h-8 w-auto" alt="SESI">
            <span class="text-gray-500 text-sm">Interclasse SESI-SP 2026</span>
        </div>
        <a href="index.php" class="text-gray-700 hover:text-gray-400 text-xs transition">← Início</a>
    </div>

    <div class="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">

        <!-- Topo -->
        <div class="bg-gradient-to-br from-green-700 to-green-600 px-6 py-8 text-center">
            <div class="pop-in text-6xl mb-3">✅</div>
            <h1 class="text-white font-black text-2xl mt-2">INSCRIÇÃO CONFIRMADA!</h1>
            <p class="text-green-100 text-sm mt-1">Sua vaga no Interclasse 2026 está garantida</p>
        </div>

        <!-- Número destaque -->
        <div class="bg-black/40 border-b border-gray-800 px-6 py-5 text-center">
            <p class="text-gray-500 text-xs uppercase tracking-widest mb-1">Número de Inscrição</p>
            <p class="text-green-400 font-black text-3xl tracking-wider font-mono"><?= htmlspecialchars($d['numero']) ?></p>
            <p class="text-gray-600 text-xs mt-1">Guarde este número como referência</p>
        </div>

        <!-- Dados -->
        <div class="px-6 py-5 space-y-0">
            <?php
            $rows = [
                ['Nome',    $d['nome']],
                ['Série',   $d['serie'].'º Ano'],
                ['Turma',   $d['serie'].'º '.$d['turma']],
                ['Data',    $d['data']],
            ];
            foreach ($rows as $i => $r):
            ?>
            <div class="flex justify-between items-center py-3 <?= $i < count($rows)-1 ? 'border-b border-gray-800' : '' ?>">
                <span class="text-gray-500 text-sm"><?= $r[0] ?></span>
                <span class="text-white font-semibold text-sm"><?= htmlspecialchars($r[1]) ?></span>
            </div>
            <?php endforeach; ?>
            <div class="flex justify-between items-start py-3">
                <span class="text-gray-500 text-sm">Modalidades</span>
                <div class="text-right">
                    <?php foreach ($d['esportes'] as $e): ?>
                    <span class="block text-white font-semibold text-sm"><?= htmlspecialchars($e) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Data dos jogos -->
        <div class="mx-6 mb-5 bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-sm text-center">
            <?php if (in_array($d['serie'], ['8','9'])): ?>
            <p class="text-gray-300">📅 Jogos da sua turma: <strong class="text-green-400">19 de maio de 2026</strong></p>
            <?php else: ?>
            <p class="text-gray-300">📅 Jogos da sua turma: <strong class="text-green-400">20 de maio de 2026</strong></p>
            <?php endif; ?>
            <p class="text-gray-600 text-xs mt-1">Chegue 15 minutos antes · Traje esportivo obrigatório</p>
        </div>

        <!-- Turma badge grande -->
        <div class="mx-6 mb-5 flex items-center justify-center">
            <div class="bg-red-950/60 border border-red-800/50 rounded-xl px-6 py-3 text-center">
                <p class="text-gray-500 text-xs uppercase tracking-wider mb-0.5">Sua Turma</p>
                <p class="text-red-400 font-black text-4xl"><?= $d['serie'] ?>º <?= htmlspecialchars($d['turma']) ?></p>
            </div>
        </div>

        <!-- Botões -->
        <div class="px-6 pb-6 flex flex-col gap-3 no-print">
            <button onclick="window.print()" class="w-full border-2 border-gray-700 hover:border-gray-500 text-gray-300 font-semibold py-3 rounded-xl transition text-sm">
                🖨️ Imprimir Comprovante
            </button>
            <a href="index.php" class="block text-center w-full bg-green-700 hover:bg-green-600 text-white font-black py-3 rounded-xl transition">
                ← Voltar ao Início
            </a>
        </div>
    </div>
</div>
</body>
</html>
