<?php
session_start();
if (empty($_SESSION['admin_logado'])) { header('Location: login.php'); exit; }
require_once '../config/db.php';

$conn = getConnection();
$esportes = $conn->query("SELECT * FROM esportes")->fetch_all(MYSQLI_ASSOC);
$msg = '';

$salasDisponiveis = ['6A', '6B', '7A', '7B', '8A', '8B', '9A', '9B'];

// Filtro ajustado para aceitar "todos"
$filtEsp   = filter_input(INPUT_GET, 'esporte_id', FILTER_DEFAULT) ?: 'todos';
$filtSerie = filter_input(INPUT_GET, 'serie', FILTER_SANITIZE_SPECIAL_CHARS) ?: '9';

// 1. AÇÃO: Salvar Placar e Definir Vencedor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_placar'])) {
    $id = filter_input(INPUT_POST, 'chav_id', FILTER_VALIDATE_INT);
    $p1 = filter_input(INPUT_POST, 'placar1', FILTER_VALIDATE_INT);
    $p2 = filter_input(INPUT_POST, 'placar2', FILTER_VALIDATE_INT);
    $t1 = $_POST['t1_nome'];
    $t2 = $_POST['t2_nome'];

    $vencedor = null;
    if ($p1 > $p2) $vencedor = $t1;
    elseif ($p2 > $p1) $vencedor = $t2;
    else $vencedor = "Empate";

    $st = $conn->prepare("UPDATE chaveamento SET placar1=?, placar2=?, vencedor=? WHERE id=?");
    $st->bind_param('iisi', $p1, $p2, $vencedor, $id);
    if($st->execute()) $msg = 'ok|Placar atualizado!';
    $st->close();
}

// 2. AÇÃO: Criar partida (Mantendo sua lógica)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['criar'])) {
    $esporte_id  = filter_input(INPUT_POST, 'esporte_id', FILTER_VALIDATE_INT);
    $serie       = $filtSerie; 
    $fase        = filter_input(INPUT_POST, 'fase', FILTER_SANITIZE_SPECIAL_CHARS);
    $time1       = filter_input(INPUT_POST, 'time1', FILTER_SANITIZE_SPECIAL_CHARS);
    $time2       = filter_input(INPUT_POST, 'time2', FILTER_SANITIZE_SPECIAL_CHARS);

    if ($esporte_id && $fase && $time1 && $time2) {
        $stmtNum = $conn->prepare("SELECT COALESCE(MAX(numero_partida),0)+1 as n FROM chaveamento WHERE esporte_id=? AND serie=? AND fase=?");
        $stmtNum->bind_param('iss', $esporte_id, $serie, $fase);
        $stmtNum->execute();
        $numPartida = $stmtNum->get_result()->fetch_assoc()['n'];
        $stmtNum->close();

        $st = $conn->prepare("INSERT INTO chaveamento (esporte_id, serie, fase, numero_partida, time1, time2) VALUES (?,?,?,?,?,?)");
        $st->bind_param('ississ', $esporte_id, $serie, $fase, $numPartida, $time1, $time2);
        $st->execute(); 
        $st->close();
        $msg = 'ok|Partida criada com sucesso!';
    }
}

// 3. BUSCA COM FILTRO (Ajustada para a opção "Todos")
$sql = "SELECT c.*, e.nome as esporte_nome FROM chaveamento c 
        JOIN esportes e ON e.id = c.esporte_id 
        WHERE c.serie = ?";
if ($filtEsp !== 'todos') { $sql .= " AND c.esporte_id = ?"; }
$sql .= " ORDER BY FIELD(c.fase,'Quartas de Final','Semifinal','Final'), c.numero_partida";

$stmt = $conn->prepare($sql);
if ($filtEsp !== 'todos') { $stmt->bind_param('si', $filtSerie, $filtEsp); } 
else { $stmt->bind_param('s', $filtSerie); }
$stmt->execute();
$partidas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$msgArr = $msg ? explode('|', $msg, 2) : [];
$fases = ['Quartas de Final', 'Semifinal', 'Final'];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chaveamento Admin – Interclasse SESI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background-color: #0a0a0a; color: white; }
        .bg-card { background-color: #111827; border: 1px solid #1f2937; }
        .input-placar { width: 65px; background: #1f2937; border: 2px solid #374151; border-radius: 8px; text-align: center; font-weight: 900; font-size: 1.2rem; padding: 5px 0; }
        .input-placar:focus { border-color: #E30613; outline: none; }
        .bg-red-sesi { background-color: #E30613; }
    </style>
</head>
<body class="min-h-screen">

<!-- NAV COM BOTÃO VOLTAR -->
<nav class="bg-gray-900 border-b border-gray-800 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="text-white font-bold text-lg uppercase">ADMIN <span class="text-red-500">SESI</span></span>
        </div>
        <a href="index.php" class="bg-gray-800 hover:bg-gray-700 text-gray-200 px-4 py-2 rounded-lg text-sm font-semibold transition flex items-center gap-2 border border-gray-700">
            ← Voltar ao Painel
        </a>
    </div>
</nav>

<div class="max-w-5xl mx-auto px-4 py-8">

    <?php if ($msgArr): ?>
        <div class="mb-6 p-4 rounded-xl border <?= $msgArr[0]==='ok'?'bg-green-950 border-green-700 text-green-300':'bg-red-950 border-red-700 text-red-300' ?> text-sm font-medium">
            <?= $msgArr[0]==='ok'?'✅':'⚠️' ?> <?= htmlspecialchars($msgArr[1]) ?>
        </div>
    <?php endif; ?>

    <!-- Criar Partida -->
    <div class="bg-card rounded-2xl p-6 mb-8 shadow-2xl">
        <h2 class="text-white font-black text-xl mb-5">➕ Criar Partida: <span class="text-red-500"><?=$filtSerie?>º Ano</span></h2>
        <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-gray-400 text-xs font-semibold mb-1.5 uppercase">Modalidade</label>
                <select name="esporte_id" class="w-full bg-gray-800 border-2 border-gray-700 rounded-xl px-3 py-2.5 text-white text-sm transition focus:border-red-600 outline-none">
                    <?php foreach ($esportes as $e): ?>
                        <option value="<?=$e['id']?>"><?=htmlspecialchars($e['nome'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-gray-400 text-xs font-semibold mb-1.5 uppercase">Fase</label>
                <select name="fase" class="w-full bg-gray-800 border-2 border-gray-700 rounded-xl px-3 py-2.5 text-white text-sm transition focus:border-red-600 outline-none">
                    <?php foreach ($fases as $f): ?>
                        <option value="<?=$f?>"><?=$f?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-gray-400 text-xs font-semibold mb-1.5 uppercase">Time 1</label>
                <select name="time1" required class="w-full bg-gray-800 border-2 border-gray-700 rounded-xl px-3 py-2.5 text-white text-sm transition focus:border-red-600 outline-none">
                    <option value="">Escolha a sala...</option>
                    <?php foreach ($salasDisponiveis as $sala): ?>
                        <option value="<?=$sala?>"><?=$sala?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-gray-400 text-xs font-semibold mb-1.5 uppercase">Time 2</label>
                <select name="time2" required class="w-full bg-gray-800 border-2 border-gray-700 rounded-xl px-3 py-2.5 text-white text-sm transition focus:border-red-600 outline-none">
                    <option value="">Escolha a sala...</option>
                    <?php foreach ($salasDisponiveis as $sala): ?>
                        <option value="<?=$sala?>"><?=$sala?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="sm:col-span-2">
                <button type="submit" name="criar" class="bg-red-sesi hover:bg-red-700 text-white font-bold px-6 py-3 rounded-xl text-sm transition w-full uppercase tracking-wide">
                    ⚡ Criar Confronto
                </button>
            </div>
        </form>
    </div>

    <!-- Filtros de Visualização -->
    <div class="bg-card rounded-2xl p-5 mb-10">
        <form method="GET" class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-gray-400 text-xs font-bold mb-2 uppercase tracking-tighter">Modalidade</label>
                <select name="esporte_id" class="bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white outline-none">
                    <option value="todos" <?=$filtEsp == 'todos' ? 'selected' : ''?>>🔍 Todas as Partidas</option>
                    <?php foreach ($esportes as $e): ?>
                        <option value="<?=$e['id']?>" <?=$filtEsp == $e['id'] ? 'selected' : ''?>><?=htmlspecialchars($e['nome'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-gray-400 text-xs font-bold mb-2 uppercase tracking-tighter">Série</label>
                <select name="serie" class="bg-gray-800 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white outline-none">
                    <?php foreach (['6', '7', '8', '9'] as $s): ?>
                        <option value="<?=$s?>" <?=$filtSerie == $s ? 'selected' : ''?>><?=$s?>º Ano</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bg-gray-700 hover:bg-gray-600 text-white font-bold px-6 py-2 rounded-lg text-sm transition">Filtrar</button>
        </form>
    </div>

    <!-- Lista de Partidas -->
    <?php
    $porFase = [];
    foreach ($partidas as $p) $porFase[$p['fase']][] = $p;

    if (empty($partidas)): ?>
        <div class="bg-card rounded-2xl py-14 text-center border-dashed border-2 border-gray-800">
            <p class="text-gray-500">Nenhum confronto agendado para este filtro.</p>
        </div>
    <?php else:
        foreach ($fases as $fase):
            if (empty($porFase[$fase])) continue; ?>
            <h3 class="text-white font-black text-lg uppercase tracking-wider mb-5 border-l-4 border-red-600 pl-3 italic"><?=$fase?></h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-12">
                <?php foreach ($porFase[$fase] as $p): ?>
                    <div class="bg-card rounded-3xl p-6 shadow-xl relative overflow-hidden">
                        <div class="flex justify-between items-center mb-4">
                            <span class="text-[10px] font-black text-gray-600 uppercase tracking-widest italic"><?=htmlspecialchars($p['esporte_nome'])?></span>
                            <span class="text-[10px] font-bold text-gray-600">ID #<?=$p['numero_partida']?></span>
                        </div>
                        
                        <form method="POST" class="space-y-6">
                            <input type="hidden" name="chav_id" value="<?=$p['id']?>">
                            <input type="hidden" name="t1_nome" value="<?=$p['time1']?>">
                            <input type="hidden" name="t2_nome" value="<?=$p['time2']?>">
                            
                            <div class="flex items-center justify-around gap-2">
                                <div class="text-center flex-1">
                                    <div class="font-black text-2xl mb-3"><?=$p['time1']?></div>
                                    <input type="number" name="placar1" value="<?=$p['placar1']?>" class="input-placar">
                                </div>

                                <div class="text-red-600 font-black italic text-2xl">VS</div>

                                <div class="text-center flex-1">
                                    <div class="font-black text-2xl mb-3"><?=$p['time2']?></div>
                                    <input type="number" name="placar2" value="<?=$p['placar2']?>" class="input-placar">
                                </div>
                            </div>

                            <?php if($p['vencedor']): ?>
                                <div class="bg-red-600/10 border border-red-600/30 text-red-500 py-2 rounded-lg text-center text-[10px] font-black uppercase tracking-widest">
                                    🏆 Vencedor: <?=$p['vencedor']?>
                                </div>
                            <?php endif; ?>

                            <div class="flex flex-col gap-3">
                                <button type="submit" name="salvar_placar" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 rounded-xl text-xs uppercase transition tracking-wider">
                                    Salvar Placar
                                </button>
                                <a href="?del=<?=$p['id']?>&serie=<?=$filtSerie?>" 
                                   onclick="return confirm('Excluir esta partida permanentemente?')" 
                                   class="text-center text-[9px] text-gray-600 hover:text-red-500 font-bold uppercase transition">
                                   🗑️ Remover Partida
                                </a>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>