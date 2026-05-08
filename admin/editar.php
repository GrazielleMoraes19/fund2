<?php
session_start();
if (empty($_SESSION['admin_logado'])) { header('Location: login.php'); exit; }
require_once '../config/db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: index.php'); exit; }

$conn = getConnection();
$erro = '';

$stmt = $conn->prepare("SELECT * FROM inscricoes WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$inscricao = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$inscricao) { header('Location: index.php'); exit; }

$selecionados = [];
$res = $conn->query("SELECT esporte_id FROM inscricao_esportes WHERE inscricao_id = $id");
while ($r = $res->fetch_assoc()) $selecionados[] = $r['esporte_id'];

$esportes = $conn->query("SELECT * FROM esportes")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = trim(filter_input(INPUT_POST, 'nome_aluno', FILTER_SANITIZE_SPECIAL_CHARS));
    $serie = filter_input(INPUT_POST, 'serie', FILTER_SANITIZE_SPECIAL_CHARS);
    $esps  = array_unique(array_map('intval', $_POST['esportes'] ?? []));

    if (count(array_filter(explode(' ',$nome))) < 2) { $erro = 'Nome inválido.'; }
    elseif (!in_array($serie,['6','7','8','9']))       { $erro = 'Série inválida.'; }
    elseif (empty($esps)||count($esps)>2)              { $erro = 'Selecione 1 ou 2 esportes.'; }
    else {
        $st = $conn->prepare("UPDATE inscricoes SET nome_aluno=?, serie=? WHERE id=?");
        $st->bind_param('ssi', $nome, $serie, $id);
        $st->execute(); $st->close();
        $conn->query("DELETE FROM inscricao_esportes WHERE inscricao_id=$id");
        foreach ($esps as $eid) {
            $st = $conn->prepare("INSERT IGNORE INTO inscricao_esportes (inscricao_id, esporte_id) VALUES (?,?)");
            $st->bind_param('ii', $id, $eid);
            $st->execute(); $st->close();
        }
        $_SESSION['msg_sucesso'] = 'Inscrição de ' . $nome . ' atualizada.';
        header('Location: index.php'); exit;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Inscrição</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>* { font-family:'Inter',sans-serif; } body{background:#0a0a0a;} .bg-red-sesi{background-color:#E30613;} input:focus,select:focus{border-color:#E30613!important;outline:none;}</style>
</head>
<body class="min-h-screen text-white">
<nav class="bg-gray-900 border-b border-gray-800">
    <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-3"><img src="../assets/logo.png" class="h-9 w-auto" alt=""><span class="font-bold">Editar Inscrição</span></div>
        <a href="index.php" class="text-gray-400 hover:text-white text-sm transition">← Painel</a>
    </div>
</nav>
<div class="max-w-lg mx-auto px-4 py-10">
    <div class="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">
        <div class="bg-red-sesi px-6 py-4">
            <h2 class="font-black text-lg">Editar Inscrição</h2>
            <p class="text-red-200 text-xs mt-0.5">Nº <?= htmlspecialchars($inscricao['numero_inscricao']) ?></p>
        </div>
        <?php if ($erro): ?>
        <div class="mx-6 mt-4 bg-red-950 border border-red-700 text-red-300 rounded-xl px-4 py-3 text-sm">⚠️ <?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>
        <form method="POST" class="px-6 py-6 space-y-5">
            <div>
                <label class="block text-gray-400 text-xs font-semibold mb-1.5 uppercase tracking-wider">Nome do Aluno</label>
                <input type="text" name="nome_aluno" value="<?= htmlspecialchars($inscricao['nome_aluno']) ?>"
                    class="w-full bg-gray-800 border-2 border-gray-700 rounded-xl px-4 py-3 text-white transition">
            </div>
            <div>
                <label class="block text-gray-400 text-xs font-semibold mb-1.5 uppercase tracking-wider">Série</label>
                <select name="serie" class="w-full bg-gray-800 border-2 border-gray-700 rounded-xl px-4 py-3 text-white transition">
                    <?php foreach (['6','7','8','9'] as $s): ?>
                    <option value="<?=$s?>" <?=$inscricao['serie']===$s?'selected':''?>><?=$s?>º Ano</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-gray-400 text-xs font-semibold mb-2 uppercase tracking-wider">Modalidades (máx. 2)</label>
                <div class="space-y-2">
                    <?php foreach ($esportes as $e): ?>
                    <label class="flex items-center gap-3 bg-gray-800 border-2 border-gray-700 rounded-xl px-4 py-3 cursor-pointer hover:border-red-600 transition">
                        <input type="checkbox" name="esportes[]" value="<?=$e['id']?>" class="accent-red-600 w-5 h-5 flex-shrink-0" <?=in_array($e['id'],$selecionados)?'checked':''?>>
                        <span class="text-white font-medium"><?= htmlspecialchars($e['nome']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="flex gap-3 pt-2">
                <a href="index.php" class="flex-1 text-center border-2 border-gray-700 text-gray-400 font-semibold py-3 rounded-xl hover:border-gray-500 transition">Cancelar</a>
                <button type="submit" class="flex-1 bg-red-sesi hover:bg-red-700 text-white font-black py-3 rounded-xl transition">Salvar</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
