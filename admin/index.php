<?php
session_start();
if (empty($_SESSION['admin_logado'])) { header('Location: login.php'); exit; }
require_once '../config/db.php';

$conn = getConnection();

$filtreSerie  = filter_input(INPUT_GET, 'serie', FILTER_SANITIZE_SPECIAL_CHARS) ?: '';
$busca        = trim(filter_input(INPUT_GET, 'busca', FILTER_SANITIZE_SPECIAL_CHARS) ?: '');

$where = []; $params = []; $types = '';
if ($filtreSerie) { $where[] = 'i.serie = ?'; $params[] = $filtreSerie; $types .= 's'; }
if ($busca)       { $where[] = 'i.nome_aluno LIKE ?'; $params[] = "%$busca%"; $types .= 's'; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT i.*, GROUP_CONCAT(e.nome SEPARATOR ', ') as esportes
        FROM inscricoes i
        LEFT JOIN inscricao_esportes ie ON ie.inscricao_id = i.id
        LEFT JOIN esportes e ON e.id = ie.esporte_id
        $whereSql GROUP BY i.id ORDER BY i.data_inscricao DESC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$inscricoes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total     = $conn->query("SELECT COUNT(*) as c FROM inscricoes")->fetch_assoc()['c'];
$porSerie  = $conn->query("SELECT serie, COUNT(*) as c FROM inscricoes GROUP BY serie ORDER BY serie")->fetch_all(MYSQLI_ASSOC);
$porEsporte= $conn->query("SELECT e.nome, COUNT(ie.id) as c FROM esportes e LEFT JOIN inscricao_esportes ie ON ie.esporte_id = e.id GROUP BY e.id")->fetch_all(MYSQLI_ASSOC);
$conn->close();

$msg = $_SESSION['msg_sucesso'] ?? '';
unset($_SESSION['msg_sucesso']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin – Interclasse SESI-SP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background-color: #0a0a0a; }
        .bg-red-sesi { background-color: #E30613; }
        .text-red-sesi { color: #E30613; }
        input:focus, select:focus { border-color: #E30613 !important; outline: none; }
        th { white-space: nowrap; }
    </style>
</head>
<body class="min-h-screen text-white">

<!-- Navbar -->
<nav class="bg-gray-900 border-b border-gray-800 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between flex-wrap gap-2">
        <div class="flex items-center gap-3">
            <img src="../assets/logo.png" class="h-9 w-auto" alt="">
            <div>
                <p class="text-white font-black text-sm">Painel Admin</p>
                <p class="text-gray-500 text-xs">Interclasse SESI-SP 2026</p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="chaveamento.php" class="bg-gray-800 hover:bg-gray-700 text-white text-xs font-bold px-3 py-2 rounded-lg transition">Chaveamento</a>
            <a href="exportar.php" class="bg-gray-800 hover:bg-gray-700 text-white text-xs font-bold px-3 py-2 rounded-lg transition">Exportar</a>
            <a href="../index.php" class="text-gray-500 hover:text-gray-300 text-xs transition">🌐 Site</a>
            <a href="logout.php" class="bg-red-sesi hover:bg-red-700 text-white text-xs font-bold px-3 py-2 rounded-lg transition">Sair</a>
        </div>
    </div>
</nav>

<div class="max-w-7xl mx-auto px-4 py-8">

    <?php if ($msg): ?>
    <div class="bg-green-950 border border-green-700 text-green-300 rounded-xl px-5 py-3.5 mb-6 text-sm font-medium">✅ <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mb-8">
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-5 text-center sm:col-span-1">
            <p class="text-4xl font-black text-red-sesi"><?= $total ?></p>
            <p class="text-gray-400 text-xs mt-1 uppercase tracking-wider">Total</p>
        </div>
        <?php foreach ($porSerie as $s): ?>
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-5 text-center">
            <p class="text-4xl font-black text-white"><?= $s['c'] ?></p>
            <p class="text-gray-400 text-xs mt-1 uppercase tracking-wider"><?= $s['serie'] ?>º Ano</p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Gráficos -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6">
            <h3 class="text-white font-bold mb-4 text-sm uppercase tracking-wider">Inscritos por Série</h3>
            <canvas id="graficoSeries" height="180"></canvas>
        </div>
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6">
            <h3 class="text-white font-bold mb-4 text-sm uppercase tracking-wider">Distribuição por Modalidade</h3>
            <canvas id="graficoEsportes" height="180"></canvas>
        </div>
    </div>

    <!-- Filtros -->
    <div class="bg-gray-900 border border-gray-800 rounded-2xl p-5 mb-6">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-gray-400 text-xs font-semibold mb-1.5 uppercase tracking-wider">Buscar</label>
                <input type="text" name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Nome do aluno..."
                    class="bg-gray-800 border-2 border-gray-700 rounded-xl px-3 py-2.5 text-white placeholder-gray-600 text-sm transition w-52">
            </div>
            <div>
                <label class="block text-gray-400 text-xs font-semibold mb-1.5 uppercase tracking-wider">Série</label>
                <select name="serie" class="bg-gray-800 border-2 border-gray-700 rounded-xl px-3 py-2.5 text-white text-sm transition">
                    <option value="">Todas</option>
                    <?php foreach (['6','7','8','9'] as $s): ?>
                    <option value="<?=$s?>" <?=$filtreSerie===$s?'selected':''?>><?=$s?>º Ano</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bg-red-sesi hover:bg-red-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm transition">Filtrar</button>
            <?php if ($filtreSerie || $busca): ?>
            <a href="index.php" class="text-gray-500 hover:text-gray-300 text-sm py-2.5 transition">Limpar</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tabela -->
    <div class="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-800 flex items-center justify-between">
            <h3 class="text-white font-bold">Lista de Inscrições <span class="text-gray-500 text-sm font-normal">(<?= count($inscricoes) ?>)</span></h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-800/60 border-b border-gray-800">
                    <tr>
                        <?php foreach (['Nº Inscrição','Nome','Série','Turma','Modalidades','Data','Ações'] as $col): ?>
                        <th class="text-left px-4 py-3 text-gray-400 font-semibold text-xs uppercase tracking-wider"><?=$col?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800">
                    <?php if (empty($inscricoes)): ?>
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-600">Nenhuma inscrição encontrada.</td></tr>
                    <?php else: ?>
                    <?php foreach ($inscricoes as $i): ?>
                    <tr class="hover:bg-gray-800/40 transition">
                        <td class="px-4 py-3">
                            <span class="font-mono text-xs bg-red-950 text-red-400 border border-red-800 px-2 py-1 rounded font-bold"><?= htmlspecialchars($i['numero_inscricao']) ?></span>
                        </td>
                        <td class="px-4 py-3 font-semibold text-white"><?= htmlspecialchars($i['nome_aluno']) ?></td>
                        <td class="px-4 py-3">
                            <span class="bg-gray-800 text-gray-300 px-2 py-1 rounded text-xs font-bold"><?= $i['serie'] ?>º</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="bg-red-950 text-red-400 border border-red-800 px-2 py-1 rounded text-xs font-bold"><?= htmlspecialchars($i['turma'] ?? '—') ?></span>
                        </td>
                        <td class="px-4 py-3 text-gray-400 text-xs max-w-xs"><?= htmlspecialchars($i['esportes'] ?? '—') ?></td>
                        <td class="px-4 py-3 text-gray-500 text-xs"><?= date('d/m/Y H:i', strtotime($i['data_inscricao'])) ?></td>
                        <td class="px-4 py-3">
                            <div class="flex gap-3">
                                <a href="editar.php?id=<?= $i['id'] ?>" class="text-blue-400 hover:text-blue-300 text-xs font-semibold transition">✏️</a>
                                <button onclick="confirmDel(<?= $i['id'] ?>,'<?= addslashes(htmlspecialchars($i['nome_aluno'])) ?>')" class="text-red-400 hover:text-red-300 text-xs font-semibold transition">🗑️</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal exclusão -->
<div id="modal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50 px-4">
    <div class="bg-gray-900 border border-gray-700 rounded-2xl max-w-sm w-full p-6 text-center">
        <div class="text-5xl mb-3">⚠️</div>
        <h3 class="text-white font-black text-lg mb-2">Confirmar Exclusão</h3>
        <p class="text-gray-400 text-sm mb-5">Deseja excluir a inscrição de <strong id="modal-nome" class="text-white"></strong>? Esta ação não pode ser desfeita.</p>
        <div class="flex gap-3">
            <button onclick="document.getElementById('modal').classList.add('hidden')" class="flex-1 border-2 border-gray-700 text-gray-300 font-bold py-2.5 rounded-xl hover:border-gray-500 transition">Cancelar</button>
            <a id="modal-link" href="#" class="flex-1 bg-red-sesi hover:bg-red-700 text-white font-bold py-2.5 rounded-xl transition">Excluir</a>
        </div>
    </div>
</div>

<script>
function confirmDel(id, nome) {
    document.getElementById('modal-nome').textContent = nome;
    document.getElementById('modal-link').href = 'excluir.php?id=' + id;
    document.getElementById('modal').classList.remove('hidden');
}

Chart.defaults.color = '#9ca3af';
Chart.defaults.borderColor = '#1f2937';

new Chart(document.getElementById('graficoSeries'), {
    type: 'bar',
    data: {
        labels: [<?= implode(',', array_map(fn($s)=>'"'.$s['serie'].'º"', $porSerie)) ?>],
        datasets: [{ data: [<?= implode(',', array_column($porSerie,'c')) ?>], backgroundColor: '#E30613', borderRadius: 8, borderWidth: 0 }]
    },
    options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, grid:{color:'#1f2937'}, ticks:{stepSize:1}}, x:{grid:{display:false}}} }
});

new Chart(document.getElementById('graficoEsportes'), {
    type: 'doughnut',
    data: {
        labels: [<?= implode(',', array_map(fn($e)=>'"'.addslashes($e['nome']).'"', $porEsporte)) ?>],
        datasets: [{ data: [<?= implode(',', array_column($porEsporte,'c')) ?>], backgroundColor: ['#E30613','#374151','#6b7280'], borderWidth: 0 }]
    },
    options: { responsive:true, plugins:{ legend:{ position:'bottom', labels:{ padding:16 } } }, cutout:'65%' }
});
</script>
</body>
</html>
