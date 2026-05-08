<?php
session_start();
if (empty($_SESSION['admin_logado'])) { header('Location: login.php'); exit; }
require_once '../config/db.php';

$formato      = filter_input(INPUT_GET, 'formato', FILTER_SANITIZE_SPECIAL_CHARS) ?: 'html';
$turma_filtro = filter_input(INPUT_GET, 'turma',   FILTER_SANITIZE_SPECIAL_CHARS) ?: '';
$aba          = filter_input(INPUT_GET, 'aba',     FILTER_SANITIZE_SPECIAL_CHARS) ?: 'geral';
$esporte_csv  = filter_input(INPUT_GET, 'esporte', FILTER_VALIDATE_INT) ?: 0;

$conn = getConnection();

// ──────────────────────────────────────────
// Montar WHERE para filtro de turma
// ──────────────────────────────────────────
$where = ""; $f_serie = ''; $f_turma = '';
if (!empty($turma_filtro) && preg_match('/^([6-9])([A-E])$/i', $turma_filtro, $matches)) {
    $f_serie  = $conn->real_escape_string($matches[1]);
    $f_turma  = $conn->real_escape_string(strtoupper($matches[2]));
    $where    = " WHERE i.serie = '{$f_serie}' AND i.turma = '{$f_turma}' ";
}

// ──────────────────────────────────────────
// Lista geral
// ──────────────────────────────────────────
$sqlGeral = "SELECT i.numero_inscricao, i.nome_aluno, i.serie, i.turma, i.data_inscricao,
                    GROUP_CONCAT(e.nome SEPARATOR ' | ') as esportes
             FROM inscricoes i
             LEFT JOIN inscricao_esportes ie ON ie.inscricao_id = i.id
             LEFT JOIN esportes e ON e.id = ie.esporte_id
             $where
             GROUP BY i.id
             ORDER BY i.serie, i.turma, i.nome_aluno";
$dados = $conn->query($sqlGeral)->fetch_all(MYSQLI_ASSOC);

// ──────────────────────────────────────────
// Estatísticas por modalidade
// ──────────────────────────────────────────
$sqlStats = "SELECT e.id, e.nome,
                    COUNT(ie.id) as total_inscritos,
                    GROUP_CONCAT(
                        CONCAT(i.nome_aluno, '||', i.serie, '||', i.turma, '||', i.numero_inscricao)
                        ORDER BY i.serie, i.turma, i.nome_aluno
                        SEPARATOR ';;'
                    ) as alunos_raw
             FROM esportes e
             LEFT JOIN inscricao_esportes ie ON ie.esporte_id = e.id
             LEFT JOIN inscricoes i ON i.id = ie.inscricao_id"
             . ($where ? str_replace('WHERE', 'AND', $where) : '')
             . " GROUP BY e.id ORDER BY e.nome";
$porModalidade = $conn->query($sqlStats)->fetch_all(MYSQLI_ASSOC);

$totalGeral = array_sum(array_column($porModalidade, 'total_inscritos'));

// ──────────────────────────────────────────
// Exportar CSV — Lista Geral
// ──────────────────────────────────────────
if ($formato === 'csv' && $esporte_csv === 0) {
    $nomearq = 'inscricoes-geral-' . ($turma_filtro ?: 'todas') . '-2026.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nomearq . '"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Nº Inscrição','Nome','Série','Turma','Modalidades','Data'], ';');
    foreach ($dados as $d) {
        fputcsv($out, [
            $d['numero_inscricao'],
            $d['nome_aluno'],
            $d['serie'].'º Ano',
            $d['turma'] ?? '',
            $d['esportes'] ?? '',
            date('d/m/Y H:i', strtotime($d['data_inscricao']))
        ], ';');
    }
    fclose($out); exit;
}

// ──────────────────────────────────────────
// Exportar CSV — Por Modalidade específica
// ──────────────────────────────────────────
if ($formato === 'csv' && $esporte_csv > 0) {
    $stmtEspNome = $conn->prepare("SELECT nome FROM esportes WHERE id = ?");
    $stmtEspNome->bind_param('i', $esporte_csv);
    $stmtEspNome->execute();
    $espNome = $stmtEspNome->get_result()->fetch_assoc()['nome'] ?? 'modalidade';
    $stmtEspNome->close();

    $whereEsp = $where ? $where . " AND ie.esporte_id = {$esporte_csv}" : " WHERE ie.esporte_id = {$esporte_csv}";
    $sqlEsp = "SELECT i.numero_inscricao, i.nome_aluno, i.serie, i.turma, i.data_inscricao
               FROM inscricoes i
               JOIN inscricao_esportes ie ON ie.inscricao_id = i.id
               $whereEsp
               ORDER BY i.serie, i.turma, i.nome_aluno";
    $dadosEsp = $conn->query($sqlEsp)->fetch_all(MYSQLI_ASSOC);

    $nomearq = 'inscricoes-' . preg_replace('/[^a-z0-9]/i', '-', $espNome) . '-2026.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nomearq . '"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['#','Nº Inscrição','Nome','Série','Turma','Data'], ';');
    foreach ($dadosEsp as $idx => $d) {
        fputcsv($out, [
            $idx + 1,
            $d['numero_inscricao'],
            $d['nome_aluno'],
            $d['serie'].'º Ano',
            $d['turma'] ?? '',
            date('d/m/Y H:i', strtotime($d['data_inscricao']))
        ], ';');
    }
    fclose($out); exit;
}

$conn->close();

// Processar alunos por modalidade para exibição
foreach ($porModalidade as &$mod) {
    $mod['alunos'] = [];
    if (!empty($mod['alunos_raw'])) {
        foreach (explode(';;', $mod['alunos_raw']) as $raw) {
            $parts = explode('||', $raw);
            if (count($parts) === 4) {
                $mod['alunos'][] = [
                    'nome'   => $parts[0],
                    'serie'  => $parts[1],
                    'turma'  => $parts[2],
                    'numero' => $parts[3],
                ];
            }
        }
    }
}
unset($mod);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios – Interclasse SESI-SP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #0a0a0a; }
        .bg-red-sesi { background-color: #E30613; }
        .text-red-sesi { color: #E30613; }
        .tab-btn { transition: all .2s; }
        .tab-btn.active { background: #E30613; color: #fff; border-color: #E30613; }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; color: #000 !important; }
            .print-white { background: #fff !important; color: #000 !important; border-color: #ccc !important; }
            .print-black { color: #000 !important; }
        }
    </style>
</head>
<body class="min-h-screen text-white">

<!-- Navbar -->
<nav class="bg-gray-900 border-b border-gray-800 no-print sticky top-0 z-40">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <img src="../assets/logo.png" class="h-9 w-auto" alt="SESI">
            <div>
                <p class="font-black text-sm text-white">Relatórios</p>
                <p class="text-gray-500 text-xs">Interclasse SESI-SP 2026</p>
            </div>
        </div>
        <a href="index.php" class="text-gray-400 hover:text-white text-sm transition">← Painel</a>
    </div>
</nav>

<div class="max-w-6xl mx-auto px-4 py-8">

    <!-- Cabeçalho de ações -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6 no-print">

        <!-- Filtro de turma -->
        <form method="GET" class="flex items-center gap-2 bg-gray-900 border border-gray-800 rounded-xl px-3 py-2">
            <input type="hidden" name="aba" value="<?= htmlspecialchars($aba) ?>">
            <label class="text-sm text-gray-400 font-semibold">Turma:</label>
            <select name="turma" class="bg-gray-800 text-white text-sm rounded-lg px-3 py-2 border border-gray-700 outline-none focus:border-red-500">
                <option value="">Todas</option>
                <?php foreach (['6A','6B','7A','7B','8A','8B','9A','9B'] as $opt): ?>
                <option value="<?=$opt?>" <?=$turma_filtro===$opt?'selected':''?>><?=$opt[0]?>º Ano <?=$opt[1]?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="bg-gray-700 hover:bg-gray-600 text-white font-bold px-4 py-2 rounded-lg text-sm transition">Filtrar</button>
            <?php if ($turma_filtro): ?>
            <a href="?aba=<?=$aba?>" class="text-gray-500 hover:text-gray-300 text-sm">Limpar</a>
            <?php endif; ?>
        </form>

        <!-- Botões de exportação -->
        <div class="flex flex-wrap gap-2">
            <a href="?formato=csv&turma=<?=urlencode($turma_filtro)?>"
               class="bg-green-700 hover:bg-green-600 text-white font-bold px-4 py-2.5 rounded-xl text-sm transition flex items-center gap-2">
                ⬇️ CSV Geral
            </a>
            <button onclick="window.print()"
                class="bg-gray-700 hover:bg-gray-600 text-white font-bold px-4 py-2.5 rounded-xl text-sm transition">
                🖨️ Imprimir / PDF
            </button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════
         ABAS DE NAVEGAÇÃO
    ═══════════════════════════════════════ -->
    <div class="flex gap-2 mb-6 no-print flex-wrap">
        <button onclick="switchTab('geral')" id="tab-btn-geral"
            class="tab-btn <?=$aba==='geral'?'active':''?> border-2 border-gray-700 text-gray-300 font-bold px-5 py-2.5 rounded-xl text-sm">
            📋 Lista Geral
        </button>
        <button onclick="switchTab('modalidade')" id="tab-btn-modalidade"
            class="tab-btn <?=$aba==='modalidade'?'active':''?> border-2 border-gray-700 text-gray-300 font-bold px-5 py-2.5 rounded-xl text-sm">
            🏅 Por Modalidade
        </button>
        <button onclick="switchTab('resumo')" id="tab-btn-resumo"
            class="tab-btn <?=$aba==='resumo'?'active':''?> border-2 border-gray-700 text-gray-300 font-bold px-5 py-2.5 rounded-xl text-sm">
            📊 Resumo Estatístico
        </button>
    </div>

    <!-- ═══════════════════════════════════════
         ABA 1: LISTA GERAL
    ═══════════════════════════════════════ -->
    <div id="tab-geral" class="tab-pane <?=$aba==='geral'?'active':''?>">
        <div class="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">
            <div class="bg-red-sesi px-6 py-4 flex items-center gap-4">
                <img src="../assets/logo.png" class="h-10 w-auto" alt="">
                <div>
                    <h1 class="font-black text-xl">Lista Geral de Inscrições <?= $turma_filtro ? '— Turma '.$turma_filtro : '' ?></h1>
                    <p class="text-red-200 text-sm">Interclasse SESI-SP 2026 · Gerado em <?= date('d/m/Y H:i') ?></p>
                </div>
            </div>
            <div class="px-5 py-3 bg-gray-800/50 border-b border-gray-800 flex items-center justify-between">
                <p class="text-sm text-gray-400">Total de inscrições: <strong class="text-white"><?= count($dados) ?></strong></p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-800 border-b border-gray-700">
                        <tr>
                            <?php foreach (['#','Nº Inscrição','Nome','Série','Turma','Modalidades','Data'] as $c): ?>
                            <th class="text-left px-4 py-3 text-gray-400 font-semibold text-xs uppercase tracking-wider"><?=$c?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800">
                        <?php if (empty($dados)): ?>
                        <tr><td colspan="7" class="px-4 py-10 text-center text-gray-600">Nenhuma inscrição encontrada.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($dados as $i => $d): ?>
                        <tr class="hover:bg-gray-800/40 transition">
                            <td class="px-4 py-2.5 text-gray-600 text-xs"><?=$i+1?></td>
                            <td class="px-4 py-2.5 font-mono text-xs text-red-400 font-bold"><?=htmlspecialchars($d['numero_inscricao'])?></td>
                            <td class="px-4 py-2.5 font-semibold text-white"><?=htmlspecialchars($d['nome_aluno'])?></td>
                            <td class="px-4 py-2.5"><span class="bg-gray-800 text-gray-300 px-2 py-0.5 rounded text-xs font-bold"><?=$d['serie']?>º</span></td>
                            <td class="px-4 py-2.5"><span class="bg-red-950 text-red-400 border border-red-800 px-2 py-0.5 rounded text-xs font-bold"><?=htmlspecialchars($d['turma']??'—')?></span></td>
                            <td class="px-4 py-2.5 text-gray-400 text-xs"><?=htmlspecialchars($d['esportes']??'—')?></td>
                            <td class="px-4 py-2.5 text-gray-500 text-xs"><?=date('d/m/Y H:i',strtotime($d['data_inscricao']))?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════
         ABA 2: POR MODALIDADE
    ═══════════════════════════════════════ -->
    <div id="tab-modalidade" class="tab-pane <?=$aba==='modalidade'?'active':''?>">
        <?php foreach ($porModalidade as $mod): ?>
        <div class="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden mb-6">
            <!-- Cabeçalho da modalidade -->
            <div class="bg-gray-800 border-b border-gray-700 px-6 py-4 flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h2 class="text-white font-black text-lg"><?=htmlspecialchars($mod['nome'])?></h2>
                    <p class="text-gray-400 text-sm mt-0.5">
                        <span class="text-red-400 font-bold text-xl"><?=$mod['total_inscritos']?></span>
                        <span class="text-gray-500 ml-1">inscrito<?=$mod['total_inscritos']!=1?'s':''?></span>
                        <?php if ($totalGeral > 0): ?>
                        <span class="text-gray-600 ml-2">(<?=round(($mod['total_inscritos']/$totalGeral)*100)?>% do total)</span>
                        <?php endif; ?>
                    </p>
                </div>
                <a href="?formato=csv&esporte=<?=$mod['id']?>&turma=<?=urlencode($turma_filtro)?>"
                   class="no-print bg-green-800 hover:bg-green-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition flex items-center gap-1.5">
                    ⬇️ Exportar CSV desta modalidade
                </a>
            </div>

            <?php if (empty($mod['alunos'])): ?>
            <div class="px-6 py-8 text-center text-gray-600 text-sm">Nenhum aluno inscrito nesta modalidade.</div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-800/40 border-b border-gray-800">
                        <tr>
                            <?php foreach (['#','Nº Inscrição','Nome do Aluno','Série','Turma'] as $c): ?>
                            <th class="text-left px-4 py-3 text-gray-500 font-semibold text-xs uppercase tracking-wider"><?=$c?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800/60">
                        <?php foreach ($mod['alunos'] as $idx => $al): ?>
                        <tr class="hover:bg-gray-800/30 transition">
                            <td class="px-4 py-2.5 text-gray-600 text-xs"><?=$idx+1?></td>
                            <td class="px-4 py-2.5 font-mono text-xs text-red-400 font-bold"><?=htmlspecialchars($al['numero'])?></td>
                            <td class="px-4 py-2.5 font-semibold text-white"><?=htmlspecialchars($al['nome'])?></td>
                            <td class="px-4 py-2.5"><span class="bg-gray-800 text-gray-300 px-2 py-0.5 rounded text-xs font-bold"><?=$al['serie']?>º</span></td>
                            <td class="px-4 py-2.5"><span class="bg-red-950 text-red-400 border border-red-800 px-2 py-0.5 rounded text-xs font-bold"><?=htmlspecialchars($al['turma'])?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ═══════════════════════════════════════
         ABA 3: RESUMO ESTATÍSTICO
    ═══════════════════════════════════════ -->
    <div id="tab-resumo" class="tab-pane <?=$aba==='resumo'?'active':''?>">

        <!-- Cards de contagem por modalidade -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            <?php foreach ($porModalidade as $mod):
                $pct = $totalGeral > 0 ? round(($mod['total_inscritos']/$totalGeral)*100) : 0;
            ?>
            <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6">
                <p class="text-gray-400 text-xs font-semibold uppercase tracking-wider mb-2"><?=htmlspecialchars($mod['nome'])?></p>
                <p class="text-5xl font-black text-red-sesi mb-1"><?=$mod['total_inscritos']?></p>
                <p class="text-gray-500 text-xs mb-3">inscritos · <?=$pct?>% do total</p>
                <div class="h-2 bg-gray-800 rounded-full overflow-hidden">
                    <div class="h-2 bg-red-sesi rounded-full transition-all" style="width:<?=$pct?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Totais gerais -->
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6 mb-8">
            <h3 class="text-white font-black text-sm uppercase tracking-wider mb-4">Totais Gerais</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <?php
                $totalInscricoes = count($dados);
                $totalParticipacoes = $totalGeral;
                $mediaEsp = $totalInscricoes > 0 ? round($totalParticipacoes/$totalInscricoes, 1) : 0;
                $items = [
                    ['Inscrições', $totalInscricoes, 'alunos únicos'],
                    ['Participações', $totalParticipacoes, 'em modalidades'],
                    ['Média', $mediaEsp, 'esportes/aluno'],
                    ['Modalidades', count($porModalidade), 'disponíveis'],
                ];
                foreach ($items as $it):
                ?>
                <div class="text-center p-4 bg-gray-800/50 rounded-xl">
                    <p class="text-3xl font-black text-white"><?=$it[1]?></p>
                    <p class="text-gray-400 text-xs mt-1 font-semibold uppercase tracking-wider"><?=$it[0]?></p>
                    <p class="text-gray-600 text-xs"><?=$it[2]?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Gráfico de barras por modalidade -->
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6 mb-8">
            <h3 class="text-white font-black text-sm uppercase tracking-wider mb-4">Distribuição por Modalidade</h3>
            <canvas id="graficoModal" height="120"></canvas>
        </div>

        <!-- Tabela de contagem por modalidade -->
        <div class="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-800">
                <h3 class="text-white font-bold text-sm uppercase tracking-wider">Contagem por Modalidade</h3>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-gray-800/50 border-b border-gray-700">
                    <tr>
                        <th class="text-left px-5 py-3 text-gray-400 font-semibold text-xs uppercase tracking-wider">Modalidade</th>
                        <th class="text-center px-5 py-3 text-gray-400 font-semibold text-xs uppercase tracking-wider">Inscritos</th>
                        <th class="text-center px-5 py-3 text-gray-400 font-semibold text-xs uppercase tracking-wider">% do Total</th>
                        <th class="px-5 py-3 text-gray-400 font-semibold text-xs uppercase tracking-wider">Barra</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800">
                    <?php foreach ($porModalidade as $mod):
                        $pct = $totalGeral > 0 ? round(($mod['total_inscritos']/$totalGeral)*100) : 0;
                    ?>
                    <tr class="hover:bg-gray-800/30 transition">
                        <td class="px-5 py-3 text-white font-semibold"><?=htmlspecialchars($mod['nome'])?></td>
                        <td class="px-5 py-3 text-center font-black text-red-400 text-lg"><?=$mod['total_inscritos']?></td>
                        <td class="px-5 py-3 text-center text-gray-400 font-semibold"><?=$pct?>%</td>
                        <td class="px-5 py-3">
                            <div class="h-3 bg-gray-800 rounded-full overflow-hidden w-full">
                                <div class="h-3 bg-red-sesi rounded-full" style="width:<?=$pct?>%"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="bg-gray-800/20">
                        <td class="px-5 py-3 text-gray-400 font-bold text-xs uppercase tracking-wider">Total de Participações</td>
                        <td class="px-5 py-3 text-center font-black text-white text-lg"><?=$totalGeral?></td>
                        <td class="px-5 py-3 text-center text-gray-500">100%</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /max-w-6xl -->

<script>
// ─── Tabs ───────────────────────────────────────
function switchTab(nome) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + nome).classList.add('active');
    document.getElementById('tab-btn-' + nome).classList.add('active');
}

// Restaurar aba da URL ao recarregar
(function() {
    const aba = new URLSearchParams(window.location.search).get('aba') || 'geral';
    switchTab(aba);
})();

// Atualizar param aba nos links de filtro ao trocar aba
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.id.replace('tab-btn-', '');
        const url = new URL(window.location.href);
        url.searchParams.set('aba', id);
        history.replaceState(null, '', url.toString());
    });
});

// ─── Gráfico Modalidade ─────────────────────────
<?php
$labelsModal = array_map(fn($m) => addslashes($m['nome']), $porModalidade);
$dataModal   = array_column($porModalidade, 'total_inscritos');
?>
Chart.defaults.color = '#9ca3af';
Chart.defaults.borderColor = '#1f2937';

const ctx = document.getElementById('graficoModal');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: [<?= implode(',', array_map(fn($l)=>'"'.$l.'"', $labelsModal)) ?>],
            datasets: [{
                data: [<?= implode(',', $dataModal) ?>],
                backgroundColor: ['#E30613','#374151','#6b7280'],
                borderRadius: 10,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#1f2937' } },
                x: { grid: { display: false } }
            }
        }
    });
}
</script>
</body>
</html>
