<?php
session_start();
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php'); exit;
}

$nome        = trim(filter_input(INPUT_POST, 'nome_aluno', FILTER_SANITIZE_SPECIAL_CHARS));
$serie       = filter_input(INPUT_POST, 'serie', FILTER_SANITIZE_SPECIAL_CHARS);
$turma       = strtoupper(trim(filter_input(INPUT_POST, 'turma', FILTER_SANITIZE_SPECIAL_CHARS) ?: ($_SESSION['aluno_turma'] ?? '')));
$esportesIds = $_POST['esportes'] ?? [];
$aceite      = filter_input(INPUT_POST, 'aceite_termos', FILTER_VALIDATE_INT);

// ──────────────────────────────────────────
// 1. Validações básicas de campos
// ──────────────────────────────────────────
if (count(array_filter(explode(' ', $nome))) < 2) {
    $_SESSION['erro'] = 'Nome inválido. Digite seu nome completo (mínimo duas palavras).';
    header('Location: index.php'); exit;
}
if (!in_array($serie, ['6','7','8','9'])) {
    $_SESSION['erro'] = 'Série inválida. Selecione uma série entre 6º e 9º Ano.';
    header('Location: index.php'); exit;
}
if (!preg_match('/^[A-E]$/', $turma)) {
    $_SESSION['erro'] = 'Turma inválida. Selecione uma turma válida (A a E).';
    header('Location: index.php'); exit;
}
if (empty($esportesIds) || count($esportesIds) > 2) {
    $_SESSION['erro'] = 'Selecione entre 1 e 2 modalidades esportivas.';
    header('Location: index.php'); exit;
}
if (!$aceite) {
    $_SESSION['erro'] = 'Você deve aceitar os termos e condições para se inscrever.';
    header('Location: index.php'); exit;
}

// ──────────────────────────────────────────
// 2. Sanitizar IDs e verificar duplicatas no array
// ──────────────────────────────────────────
$esportesIdsBrutos = array_map('intval', $esportesIds);

// Impede envio do mesmo esporte duas vezes no formulário
if (count($esportesIdsBrutos) !== count(array_unique($esportesIdsBrutos))) {
    $_SESSION['erro'] = 'Você selecionou a mesma modalidade mais de uma vez. Escolha modalidades diferentes.';
    header('Location: index.php'); exit;
}

$esportesIds = array_unique($esportesIdsBrutos);
$conn = getConnection();

// ──────────────────────────────────────────
// 3. Validar se os esportes existem no banco
//    e se a série do aluno é permitida em cada um
// ──────────────────────────────────────────
$placeholders = implode(',', array_fill(0, count($esportesIds), '?'));
$typesEsp     = str_repeat('i', count($esportesIds));

$stmtEsp = $conn->prepare("SELECT id, nome, series_permitidas FROM esportes WHERE id IN ($placeholders)");
$stmtEsp->bind_param($typesEsp, ...$esportesIds);
$stmtEsp->execute();
$esportesValidos = $stmtEsp->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtEsp->close();

// Verifica se todos os IDs enviados realmente existem no banco
if (count($esportesValidos) !== count($esportesIds)) {
    $_SESSION['erro'] = 'Uma ou mais modalidades selecionadas são inválidas. Recarregue a página e tente novamente.';
    $conn->close();
    header('Location: index.php'); exit;
}

// Verifica series_permitidas de cada esporte
foreach ($esportesValidos as $esp) {
    if (!empty($esp['series_permitidas'])) {
        $permitidas = array_map('trim', explode(',', $esp['series_permitidas']));
        if (!in_array($serie, $permitidas)) {
            $_SESSION['erro'] = 'A modalidade "' . htmlspecialchars($esp['nome']) . '" não está disponível para o ' . $serie . 'º Ano.';
            $conn->close();
            header('Location: index.php'); exit;
        }
    }
}

// ──────────────────────────────────────────
// 4. Verificar duplicidade com mensagem inteligente
//    Mostra exatamente em qual(is) esporte(s) o aluno já está inscrito
// ──────────────────────────────────────────
$stmtDup = $conn->prepare(
    "SELECT i.id, GROUP_CONCAT(e.nome SEPARATOR ', ') as esportes_inscritos
     FROM inscricoes i
     LEFT JOIN inscricao_esportes ie ON ie.inscricao_id = i.id
     LEFT JOIN esportes e ON e.id = ie.esporte_id
     WHERE i.nome_aluno = ? AND i.serie = ? AND i.turma = ?
     GROUP BY i.id"
);
$stmtDup->bind_param('sss', $nome, $serie, $turma);
$stmtDup->execute();
$inscricaoExistente = $stmtDup->get_result()->fetch_assoc();
$stmtDup->close();

if ($inscricaoExistente) {
    $esportesJaInscritos = $inscricaoExistente['esportes_inscritos'] ?? '';
    if ($esportesJaInscritos) {
        $_SESSION['erro'] = 'Você já está inscrito nesta modalidade: ' . htmlspecialchars($esportesJaInscritos) . '. Cada aluno pode se inscrever apenas uma vez.';
    } else {
        $_SESSION['erro'] = 'Já existe uma inscrição com esse nome, série e turma.';
    }
    $conn->close();
    header('Location: index.php'); exit;
}

// ──────────────────────────────────────────
// 5. Verificar conflito de esporte específico
//    (caso o aluno tente burlar com variação de grafia no nome)
// ──────────────────────────────────────────
$stmtEspDup = $conn->prepare(
    "SELECT i.nome_aluno, e.nome as esporte_nome
     FROM inscricoes i
     JOIN inscricao_esportes ie ON ie.inscricao_id = i.id
     JOIN esportes e ON e.id = ie.esporte_id
     WHERE i.serie = ? AND i.turma = ?
       AND ie.esporte_id IN ($placeholders)
       AND LOWER(i.nome_aluno) = LOWER(?)"
);
$bindParams = array_merge([$serie, $turma], $esportesIds, [$nome]);
$bindTypes  = 'ss' . $typesEsp . 's';
$stmtEspDup->bind_param($bindTypes, ...$bindParams);
$stmtEspDup->execute();
$espDup = $stmtEspDup->get_result()->fetch_assoc();
$stmtEspDup->close();

if ($espDup) {
    $_SESSION['erro'] = 'Você já está inscrito na modalidade "' . htmlspecialchars($espDup['esporte_nome']) . '". Não é possível se inscrever duas vezes no mesmo esporte.';
    $conn->close();
    header('Location: index.php'); exit;
}

// ──────────────────────────────────────────
// 6. Gerar número de inscrição único
// ──────────────────────────────────────────
do {
    $numero = strtoupper($serie . $turma . '-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT));
    $chk = $conn->prepare("SELECT id FROM inscricoes WHERE numero_inscricao = ?");
    $chk->bind_param('s', $numero);
    $chk->execute();
    $existe = $chk->get_result()->num_rows > 0;
    $chk->close();
} while ($existe);

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// ──────────────────────────────────────────
// 7. Inserir inscrição principal
// ──────────────────────────────────────────
$stmt = $conn->prepare("INSERT INTO inscricoes (numero_inscricao, nome_aluno, serie, turma, ip_address, aceite_termos) VALUES (?,?,?,?,?,1)");
$stmt->bind_param('sssss', $numero, $nome, $serie, $turma, $ip);
if (!$stmt->execute()) {
    $_SESSION['erro'] = 'Erro ao salvar inscrição. Tente novamente.';
    $conn->close();
    header('Location: index.php'); exit;
}
$inscricaoId = $conn->insert_id;
$stmt->close();

// ──────────────────────────────────────────
// 8. Inserir esportes vinculados
// ──────────────────────────────────────────
foreach ($esportesIds as $eid) {
    $st = $conn->prepare("INSERT IGNORE INTO inscricao_esportes (inscricao_id, esporte_id) VALUES (?,?)");
    $st->bind_param('ii', $inscricaoId, $eid);
    $st->execute();
    $st->close();
}

$esportesNomes = array_column($esportesValidos, 'nome');
$conn->close();
unset($_SESSION['aluno_serie'], $_SESSION['aluno_turma']);

$_SESSION['confirmacao'] = [
    'numero'   => $numero,
    'nome'     => $nome,
    'serie'    => $serie,
    'turma'    => $turma,
    'esportes' => $esportesNomes,
    'data'     => date('d/m/Y H:i'),
];

header('Location: confirmacao.php'); exit;
