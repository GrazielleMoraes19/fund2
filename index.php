<?php
session_start();
require_once 'config/db.php';

$conn = getConnection();
$esportes = [];
$res = $conn->query("SELECT * FROM esportes ORDER BY id");
while ($row = $res->fetch_assoc()) $esportes[] = $row;
$conn->close();

$erro = $_SESSION['erro'] ?? '';
unset($_SESSION['erro']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interclasse SESI-SP 2026 – Inscrições</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        :root { --red: #E30613; }
        .bg-red-sesi { background-color: #E30613; }
        .text-red-sesi { color: #E30613; }
        .border-red-sesi { border-color: #E30613; }
        .hover-red:hover { background-color: #b8040f; }

        /* Hero */
        .hero-bg {
            background: linear-gradient(135deg, #0a0a0a 0%, #1a0000 50%, #0a0a0a 100%);
            position: relative; overflow: hidden;
        }
        .hero-bg::before {
            content: '';
            position: absolute; inset: 0;
            background: radial-gradient(ellipse at 70% 50%, rgba(227,6,19,0.18) 0%, transparent 70%);
        }
        .hero-stripe {
            position: absolute; top: 0; right: 0;
            width: 6px; height: 100%;
            background: #E30613;
        }

        /* Countdown */
        .cd-box {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
            border: 1px solid #333;
            box-shadow: 0 0 20px rgba(227,6,19,0.15);
        }

        /* Steps */
        .step { display: none; }
        .step.active { display: block; }

        /* Sport card */
        .sport-card input:checked + label {
            border-color: #E30613 !important;
            background-color: rgba(227,6,19,0.08) !important;
        }

        /* Scroll smooth */
        html { scroll-behavior: smooth; }

        /* Regulamento section */
        .reg-section { counter-reset: reg-item; }
        .reg-item { counter-increment: reg-item; }

        /* Serie btn active */
        .serie-cd-btn.active { background-color: #E30613; color: #fff; }

        /* Progress bar */
        .progress-bar { transition: width 0.35s ease; }

        /* Animations */
        @keyframes fadeUp { from { opacity:0; transform:translateY(24px); } to { opacity:1; transform:translateY(0); } }
        .fade-up { animation: fadeUp 0.6s ease both; }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:0.4} }
        .blink { animation: blink 1.5s infinite; }

        /* Navbar */
        .navbar-blur { backdrop-filter: blur(16px); background: rgba(10,10,10,0.85); }

        /* Card hover */
        .modal-card { transition: border-color 0.2s, background 0.2s; }
        .modal-card:hover { border-color: #E30613; background: rgba(227,6,19,0.05); }
    </style>
</head>
<body class="bg-gray-950 text-white min-h-screen">

<!-- ===================== NAVBAR ===================== -->
<nav class="navbar-blur fixed top-0 left-0 right-0 z-50 border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 flex items-center justify-between h-16">
        <div class="flex items-center gap-3">
            <img src="assets/logo.png" alt="SESI Esporte" class="h-10 w-auto">
            <div class="hidden sm:block">
                <p class="text-white font-bold text-sm leading-tight">Interclasse SESI-SP</p>
                <p class="text-gray-400 text-xs">Ensino Fundamental II · 2026</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="#inscricao" class="hidden sm:inline-flex items-center gap-1.5 bg-red-sesi hover-red text-white text-sm font-bold px-4 py-2 rounded-lg transition">
                Inscrever-se
            </a>
            <a href="admin/login.php"
               class="flex items-center gap-1.5 border border-white/20 hover:border-red-sesi text-gray-300 hover:text-white text-xs font-semibold px-3 py-2 rounded-lg transition">
                Acessar Painel ADM
            </a>
        </div>
    </div>
</nav>

<!-- ===================== HERO ===================== -->
<section class="hero-bg min-h-screen flex items-center pt-16">
    <div class="hero-stripe"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-20 w-full">
        <div class="max-w-3xl fade-up">
            <div class="inline-flex items-center gap-2 bg-red-sesi/20 border border-red-sesi/40 rounded-full px-4 py-1.5 text-red-400 text-xs font-bold uppercase tracking-widest mb-6">
                <span class="blink">●</span> Inscrições Abertas
            </div>
            <h1 class="text-5xl sm:text-7xl font-black leading-none mb-2 tracking-tight">
                INTER<span class="text-red-sesi">CLASSE</span>
            </h1>
            <h2 class="text-5xl sm:text-7xl font-black leading-none mb-6 text-gray-300">2026</h2>
            <p class="text-gray-400 text-lg sm:text-xl mb-4 max-w-xl">
                Competir · Superar · Conquistar
            </p>
            <p class="text-gray-500 text-base mb-10 max-w-xl">
                O maior torneio esportivo do SESI-SP para o Ensino Fundamental II está de volta. Handebol e Vôlei em uma competição inesquecível.
            </p>
            <div class="flex flex-wrap gap-3">
                <a href="#regulamento"
                   class="inline-flex items-center gap-2 bg-red-sesi hover-red text-white font-bold px-6 py-3.5 rounded-xl text-base transition shadow-lg shadow-red-900/30">
                    Ver Regulamento
                </a>
                <a href="#inscricao"
                   class="inline-flex items-center gap-2 border-2 border-white/20 hover:border-white text-white font-bold px-6 py-3.5 rounded-xl text-base transition">
                    Fazer Inscrição
                </a>
            </div>
        </div>

        <!-- Stats bar -->
        <div class="mt-16 grid grid-cols-2 sm:grid-cols-4 gap-4 max-w-2xl">
            <?php
            $statsConn = getConnection();
            $totalInsc = $statsConn->query("SELECT COUNT(*) as c FROM inscricoes")->fetch_assoc()['c'];
            $statsConn->close();
            $statsItems = [
                ['3', 'Modalidades'],
                ['4', 'Séries'],
                [$totalInsc, 'Inscritos'],
                ['2', 'Dias de Jogos'],
            ];
            foreach ($statsItems as $st): ?>
            <div class="text-center p-4 bg-white/5 border border-white/10 rounded-xl">
                <p class="text-3xl font-black text-red-sesi"><?= htmlspecialchars($st[0]) ?></p>
                <p class="text-gray-400 text-xs mt-1"><?= $st[1] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===================== MODALIDADES ===================== -->
<section class="bg-gray-900 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex items-center gap-3 mb-10">
            <span class="w-1 h-8 bg-red-sesi rounded-full block"></span>
            <h2 class="text-2xl font-black uppercase tracking-wider text-white">Modalidades</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <?php
            $iconesModal = ['🤾‍♂️','🤾‍♀️','🏐'];
            $descs = [
                'Disputa intensa dentro da quadra. Força, velocidade e trabalho em equipe.',
                'Habilidade, estratégia e entrosamento em cada lance.',
                'Competição mista, unindo precisão e explosão atlética.',
            ];
            foreach ($esportes as $i => $e): ?>
            <div class="modal-card bg-gray-800/60 border border-gray-700 rounded-2xl p-6 cursor-default">
                <div class="text-5xl mb-4"><?= $iconesModal[$i] ?? '🏅' ?></div>
                <h3 class="text-white font-bold text-xl mb-2"><?= htmlspecialchars($e['nome']) ?></h3>
                <p class="text-gray-400 text-sm"><?= $descs[$i] ?? '' ?></p>
                <div class="mt-4 inline-flex items-center gap-1 text-red-sesi text-xs font-semibold">
                    Disponível para todos os anos →
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===================== REGULAMENTO ===================== -->
<section id="regulamento" class="bg-gray-950 py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <div class="flex items-center gap-3 mb-10">
            <span class="w-1 h-8 bg-red-sesi rounded-full block"></span>
            <h2 class="text-2xl font-black uppercase tracking-wider text-white">Regulamento do Interclasse</h2>
        </div>

        <!-- Regras do Interclasse -->
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6 sm:p-8 mb-6">
            <h3 class="text-red-sesi font-bold text-lg uppercase tracking-wider mb-4">Regras do Interclasse</h3>
            <div class="space-y-3 text-gray-300 text-sm leading-relaxed">
                <p><strong class="text-white">1. Participação:</strong> Poderão participar do Interclasse apenas alunos regularmente matriculados no Ensino Fundamental II do SESI-SP no ano letivo de 2026.</p>
                <p><strong class="text-white">2. Inscrições:</strong> As inscrições deverão ser realizadas exclusivamente pelo sistema online, dentro do prazo estabelecido. Cada aluno poderá se inscrever em até duas modalidades.</p>
                <p><strong class="text-white">3. Pontualidade:</strong> Os participantes deverão estar no local de competição com pelo menos 15 minutos de antecedência. O não comparecimento no horário estabelecido poderá resultar em W.O. para a equipe.</p>
                <p><strong class="text-white">4. Uniformes:</strong> O uso de uniforme e calçado esportivo adequado é obrigatório durante todas as partidas. Alunos sem equipamento adequado não poderão participar.</p>
                <p><strong class="text-white">5. Decisões:</strong> As decisões dos árbitros são soberanas e irrecorríveis durante as partidas. Questionamentos deverão ser feitos de forma respeitosa após o jogo.</p>
                <p><strong class="text-white">6. Desempate:</strong> Em caso de empate, serão utilizados critérios definidos pela comissão organizadora (saldo de pontos, confronto direto ou disputa de penalty/tie-break).</p>
            </div>
        </div>

        <!-- Conduta Esportiva -->
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6 sm:p-8 mb-6">
            <h3 class="text-red-sesi font-bold text-lg uppercase tracking-wider mb-4">Conduta Esportiva</h3>
            <div class="space-y-3 text-gray-300 text-sm leading-relaxed">
                <p><strong class="text-white">1. Respeito:</strong> É obrigatório o respeito entre todos os participantes, incluindo colegas, professores, árbitros e demais colaboradores. Qualquer forma de desrespeito resultará em penalidade imediata.</p>
                <p><strong class="text-white">2. Proibições:</strong> São expressamente proibidos: agressão física ou verbal, uso de linguagem imprópria, provocações, gestos ofensivos e qualquer comportamento antidesportivo.</p>
                <p><strong class="text-white">3. Penalidades:</strong> Condutas antidesportivas serão avaliadas pela comissão e poderão resultar em advertência, suspensão temporária ou eliminação definitiva do torneio, a critério da organização.</p>
                <p><strong class="text-white">4. Torcida:</strong> A presença de torcida é incentivada, desde que mantida dentro dos padrões de respeito e fair play. Manifestações ofensivas por parte da torcida poderão acarretar penalidades à equipe.</p>
            </div>
        </div>

        <!-- Regimento Estudantil -->
        <div class="bg-gray-900 border border-gray-800 rounded-2xl p-6 sm:p-8 mb-6">
            <h3 class="text-red-sesi font-bold text-lg uppercase tracking-wider mb-4">Regimento Estudantil</h3>
            <div class="space-y-3 text-gray-300 text-sm leading-relaxed">
                <p><strong class="text-white">1. Representatividade:</strong> Cada turma deverá indicar um representante responsável pela comunicação entre os alunos e a comissão organizadora.</p>
                <p><strong class="text-white">2. Responsabilidade:</strong> O SESI-SP não se responsabiliza por objetos pessoais perdidos, danificados ou furtados durante o evento. Recomenda-se não trazer itens de valor.</p>
                <p><strong class="text-white">3. Autorização:</strong> Ao realizar a inscrição, o aluno declara que seus responsáveis legais estão cientes e autorizam sua participação no evento.</p>
                <p><strong class="text-white">4. Normas Escolares:</strong> Todas as normas do regimento interno escolar permanecem em vigor durante o evento, incluindo as referentes a comportamento, respeito e disciplina.</p>
                <p><strong class="text-white">5. Imagem:</strong> O SESI-SP poderá utilizar imagens e vídeos captados durante o evento para fins institucionais e de divulgação nas redes sociais.</p>
            </div>
        </div>

        <!-- CTA -->
        <div class="text-center mt-8">
            <a href="#inscricao"
               class="inline-flex items-center gap-2 bg-red-sesi hover-red text-white font-black px-8 py-4 rounded-xl text-lg shadow-xl shadow-red-900/30 transition">
                Fazer Inscrição
            </a>
        </div>
    </div>
</section>

<!-- ===================== CONTAGEM REGRESSIVA ===================== -->
<section class="bg-gray-900 border-y border-gray-800 py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
        <div class="flex items-center justify-center gap-3 mb-8">
            <span class="w-1 h-8 bg-red-sesi rounded-full block"></span>
            <h2 class="text-2xl font-black uppercase tracking-wider text-white">Contagem Regressiva</h2>
            <span class="w-1 h-8 bg-red-sesi rounded-full block"></span>
        </div>

        <p class="text-gray-400 mb-6 text-sm">Selecione sua série para ver a data dos seus jogos</p>

        <div class="flex justify-center gap-2 flex-wrap mb-8">
            <?php foreach (['6','7','8','9'] as $s): ?>
            <button onclick="setSerie('<?= $s ?>')" data-serie="<?= $s ?>"
                class="serie-cd-btn border border-gray-600 hover:border-red-sesi text-gray-300 hover:text-white px-5 py-2.5 rounded-full text-sm font-bold transition">
                <?= $s ?>º Ano
            </button>
            <?php endforeach; ?>
        </div>

        <div id="countdown-wrapper" class="hidden">
            <p id="cd-label" class="text-gray-500 text-sm mb-6"></p>
            <div id="cd-finished" class="hidden">
                <div class="inline-block bg-green-500 text-white px-8 py-4 rounded-2xl font-black text-2xl animate-pulse">
                    OS JOGOS COMEÇARAM!
                </div>
            </div>
            <div id="cd-grid" class="flex justify-center gap-3 sm:gap-5 flex-wrap">
                <?php foreach (['cd-dias'=>'DIAS','cd-horas'=>'HORAS','cd-min'=>'MIN','cd-seg'=>'SEG'] as $id => $label): ?>
                <div class="cd-box rounded-2xl px-5 sm:px-8 py-5 text-center min-w-[80px]">
                    <span id="<?= $id ?>" class="block text-5xl font-black text-white">00</span>
                    <span class="block text-red-sesi text-xs mt-1 font-bold tracking-widest"><?= $label ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ===================== INSCRIÇÃO ===================== -->
<section id="inscricao" class="bg-gray-950 py-16">
    <div class="max-w-2xl mx-auto px-4 sm:px-6">

        <?php if ($erro): ?>
        <div class="bg-red-950 border border-red-700 text-red-300 rounded-xl px-5 py-4 mb-6 text-sm font-medium">
            ⚠️ <?= htmlspecialchars($erro) ?>
        </div>
        <?php endif; ?>

        <div class="flex items-center gap-3 mb-8">
            <span class="w-1 h-8 bg-red-sesi rounded-full block"></span>
            <h2 class="text-2xl font-black uppercase tracking-wider text-white">Formulário de Inscrição</h2>
        </div>

        <div class="bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">

            <!-- Progress -->
            <div class="px-6 pt-6 pb-4">
                <div class="flex items-center gap-2 mb-3">
                    <?php for ($i=1; $i<=4; $i++): ?>
                    <div class="flex items-center <?= $i<4?'flex-1':'' ?>">
                        <div id="ind-<?=$i?>" class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 <?= $i===1?'bg-red-sesi text-white':'bg-gray-700 text-gray-400' ?>">
                            <?= $i ?>
                        </div>
                        <?php if ($i<4): ?>
                        <div id="line-<?=$i?>" class="flex-1 h-0.5 bg-gray-700 mx-2"></div>
                        <?php endif; ?>
                    </div>
                    <?php endfor; ?>
                </div>
                <div class="flex justify-between text-xs text-gray-500 mb-4">
                    <span>Nome</span><span>Série</span><span>Esportes</span><span>Termos</span>
                </div>
                <div class="h-1 bg-gray-800 rounded-full">
                    <div id="progress-bar" class="h-1 bg-red-sesi rounded-full progress-bar" style="width:25%"></div>
                </div>
            </div>

            <form id="form-inscricao" action="inscricao.php" method="POST">

                <!-- STEP 1 -->
                <div class="step active px-6 pb-8" id="step-1">
                    <h3 class="text-white font-bold text-xl mb-1">Como você se chama?</h3>
                    <p class="text-gray-400 text-sm mb-5">Informe seu nome completo (mínimo duas palavras)</p>
                    <input type="text" name="nome_aluno" id="nome_aluno" placeholder="Ex: Maria Silva" required
                        autocomplete="name"
                        class="w-full bg-gray-800 border-2 border-gray-700 focus:border-red-sesi rounded-xl px-4 py-3.5 text-white placeholder-gray-500 outline-none transition text-base">
                    <p class="text-red-400 text-xs mt-2 hidden" id="err-nome">Insira pelo menos duas palavras.</p>
                    <button type="button" onclick="nextStep(1)"
                        class="mt-6 w-full bg-red-sesi hover-red text-white font-bold py-3.5 rounded-xl transition">
                        Continuar →
                    </button>
                </div>

                <!-- STEP 2 -->
                <div class="step px-6 pb-8" id="step-2">
                    <h3 class="text-white font-bold text-xl mb-1">Qual é a sua turma?</h3>
                    <p class="text-gray-400 text-sm mb-5">Selecione o ano e a turma que você está cursando</p>
                    <input type="hidden" name="serie" id="serie-hid">
                    <input type="hidden" name="turma" id="turma-hid">
                    <div class="grid grid-cols-4 gap-3">
                        <?php foreach (['6','7','8','9'] as $s): foreach (['A','B'] as $t): ?>
                        <button type="button" onclick="selectSerie('<?=$s?>','<?=$t?>')"
                            class="serie-sel-btn border-2 border-gray-700 hover:border-red-sesi rounded-xl py-5 text-gray-300 hover:text-white font-black text-xl transition"
                            data-serie="<?=$s?>" data-turma="<?=$t?>">
                            <?=$s?>º<?=$t?>
                        </button>
                        <?php endforeach; endforeach; ?>
                    </div>
                    <p class="text-red-400 text-xs mt-2 hidden" id="err-serie">Selecione sua turma.</p>
                    <div class="flex gap-3 mt-6">
                        <button type="button" onclick="prevStep(2)" class="flex-1 border-2 border-gray-700 hover:border-gray-500 text-gray-300 font-bold py-3.5 rounded-xl transition">← Voltar</button>
                        <button type="button" onclick="nextStep(2)" class="flex-1 bg-red-sesi hover-red text-white font-bold py-3.5 rounded-xl transition">Continuar →</button>
                    </div>
                </div>

                <!-- STEP 3 -->
                <div class="step px-6 pb-8" id="step-3">
                    <h3 class="text-white font-bold text-xl mb-1">Escolha suas modalidades</h3>
                    <p class="text-gray-400 text-sm mb-5">Selecione <strong class="text-white">até 2 esportes</strong></p>
                    <div class="space-y-3">
                        <?php $icones=['🤾‍♂️','🤾‍♀️','🏐']; foreach ($esportes as $ei => $e): ?>
                        <div class="sport-card">
                            <input type="checkbox" name="esportes[]" value="<?=$e['id']?>" id="sp-<?=$e['id']?>" class="sr-only" onchange="toggleSport(this)">
                            <label for="sp-<?=$e['id']?>" class="flex items-center gap-4 border-2 border-gray-700 rounded-xl px-4 py-4 cursor-pointer hover:border-gray-500 transition">
                                <span class="text-3xl"><?=$icones[$ei]??'🏅'?></span>
                                <div>
                                    <p class="font-bold text-white"><?=htmlspecialchars($e['nome'])?></p>
                                    <p class="text-gray-400 text-xs"><?=htmlspecialchars($e['descricao'])?></p>
                                </div>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-red-400 text-xs mt-2 hidden" id="err-esp">Selecione ao menos 1 modalidade (máx. 2).</p>
                    <div id="aviso-2" class="hidden mt-3 bg-yellow-950 border border-yellow-700 text-yellow-300 rounded-xl px-4 py-2.5 text-sm">
                        Você selecionou 2 modalidades. Verifique possíveis conflitos de horário.
                    </div>
                    <div class="flex gap-3 mt-6">
                        <button type="button" onclick="prevStep(3)" class="flex-1 border-2 border-gray-700 hover:border-gray-500 text-gray-300 font-bold py-3.5 rounded-xl transition">← Voltar</button>
                        <button type="button" onclick="nextStep(3)" class="flex-1 bg-red-sesi hover-red text-white font-bold py-3.5 rounded-xl transition">Continuar →</button>
                    </div>
                </div>

                <!-- STEP 4 -->
                <div class="step px-6 pb-8" id="step-4">
                    <h3 class="text-white font-bold text-xl mb-1">Termos e Condições</h3>
                    <p class="text-gray-400 text-sm mb-4">Leia e aceite para concluir sua inscrição</p>

                    <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 h-44 overflow-y-auto text-sm text-gray-300 leading-relaxed space-y-2 mb-4">
                        <p><strong class="text-white">Termos do Interclasse SESI-SP 2026</strong></p>
                        <p><strong>1. Matrícula:</strong> Confirmo estar regularmente matriculado no Ensino Fundamental II do SESI-SP em 2026.</p>
                        <p><strong>2. Respeito:</strong> Comprometo-me a tratar colegas, professores e árbitros com respeito e fair play durante todo o evento.</p>
                        <p><strong>3. Conduta:</strong> Entendo que comportamentos antidesportivos (agressão, linguagem imprópria, desrespeito) podem resultar em eliminação do torneio e medidas disciplinares.</p>
                        <p><strong>4. Pontualidade:</strong> Estarei presente no local com 15 minutos de antecedência. Sei que atrasos podem resultar em W.O.</p>
                        <p><strong>5. Objetos pessoais:</strong> Estou ciente de que o SESI-SP não se responsabiliza por objetos perdidos ou danificados durante o evento.</p>
                        <p><strong>6. Imagem:</strong> Autorizo o uso de imagens e vídeos do evento para fins institucionais.</p>
                        <p><strong>7. Normas:</strong> Todas as regras do regimento escolar permanecem em vigor durante o Interclasse.</p>
                    </div>

                    <!-- Resumo -->
                    <div class="bg-gray-800 border border-gray-700 rounded-xl px-4 py-4 mb-4 text-sm">
                        <p class="text-gray-400 font-semibold mb-2 text-xs uppercase tracking-wider">Resumo</p>
                        <p class="text-gray-300">Nome: <strong class="text-white" id="res-nome">—</strong></p>
                        <p class="text-gray-300">Série: <strong class="text-white" id="res-serie">—</strong></p>
                        <p class="text-gray-300">Modalidades: <strong class="text-white" id="res-esp">—</strong></p>
                    </div>

                    <div class="flex items-start gap-3 mb-2">
                        <input type="checkbox" name="aceite_termos" id="aceite" value="1" class="mt-0.5 w-5 h-5 accent-red-600 cursor-pointer flex-shrink-0">
                        <label for="aceite" class="text-gray-300 text-sm cursor-pointer">
                            Li e <strong class="text-white">aceito todos os termos</strong> do Interclasse SESI-SP 2026 e confirmo minha matrícula regular.
                        </label>
                    </div>
                    <p class="text-red-400 text-xs mb-4 hidden" id="err-termos">Aceite os termos para continuar.</p>

                    <div class="flex gap-3">
                        <button type="button" onclick="prevStep(4)" class="flex-1 border-2 border-gray-700 hover:border-gray-500 text-gray-300 font-bold py-3.5 rounded-xl transition">← Voltar</button>
                        <button type="submit" class="flex-1 bg-red-sesi hover-red text-white font-bold py-3.5 rounded-xl transition">✅ Confirmar Inscrição</button>
                    </div>
                </div>

            </form>
        </div>
    </div>
</section>

<!-- ===================== FOOTER ===================== -->
<footer class="bg-black border-t border-gray-800 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <img src="assets/logo.png" class="h-8 w-auto" alt="SESI">
            <span class="text-gray-500 text-sm">© 2026 SESI-SP · Interclasse · Ensino Fundamental II · Desenvolvido por <strong>Grazielle Moraes</strong>  e <strong>Lívia Galvão</strong> </span>
        </div>
        <a href="admin/login.php" class="text-gray-600 hover:text-gray-400 text-xs transition">⚙️ Painel Administrativo</a>
    </div>
</footer>

<script>
let currentStep = 1;
const esportesMap = {
<?php foreach ($esportes as $e): echo $e['id'] . ': "' . addslashes($e['nome']) . '",'; endforeach; ?>
};

function updateProgress() {
    const pct = (currentStep / 4) * 100;
    document.getElementById('progress-bar').style.width = pct + '%';
    for (let i = 1; i <= 4; i++) {
        const el = document.getElementById('ind-' + i);
        if (i < currentStep) {
            el.className = 'w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 bg-green-600 text-white';
            el.innerHTML = '✓';
        } else if (i === currentStep) {
            el.className = 'w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 bg-red-sesi text-white';
            el.style.backgroundColor = '#E30613';
            el.innerHTML = i;
        } else {
            el.className = 'w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 bg-gray-700 text-gray-400';
            el.style.backgroundColor = '';
            el.innerHTML = i;
        }
        if (i < 4) {
            const line = document.getElementById('line-' + i);
            line.className = 'flex-1 h-0.5 mx-2 ' + (i < currentStep ? 'bg-green-600' : 'bg-gray-700');
        }
    }
}

function showStep(n) {
    document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
    document.getElementById('step-' + n).classList.add('active');
    currentStep = n;
    updateProgress();
    document.getElementById('inscricao').scrollIntoView({ behavior: 'smooth' });
}

function nextStep(from) {
    if (from === 1) {
        const nome = document.getElementById('nome_aluno').value.trim();
        if (nome.split(/\s+/).filter(Boolean).length < 2) {
            document.getElementById('err-nome').classList.remove('hidden'); return;
        }
        document.getElementById('err-nome').classList.add('hidden');
        document.getElementById('res-nome').textContent = nome;
    } else if (from === 2) {
        if (!document.getElementById('serie-hid').value) {
            document.getElementById('err-serie').classList.remove('hidden'); return;
        }
        document.getElementById('err-serie').classList.add('hidden');
    } else if (from === 3) {
        const ch = document.querySelectorAll('input[name="esportes[]"]:checked');
        if (ch.length === 0) {
            document.getElementById('err-esp').classList.remove('hidden'); return;
        }
        document.getElementById('err-esp').classList.add('hidden');
        document.getElementById('res-esp').textContent = Array.from(ch).map(c => esportesMap[c.value]).join(', ');
    }
    showStep(from + 1);
}

function prevStep(from) { showStep(from - 1); }

function selectSerie(s, t) {
    document.querySelectorAll('.serie-sel-btn').forEach(b => {
        b.classList.remove('border-red-sesi', 'text-white', 'bg-red-900/20');
        b.classList.add('border-gray-700', 'text-gray-300');
        b.style.borderColor = '';
    });
    const btn = document.querySelector('.serie-sel-btn[data-serie="' + s + '"][data-turma="' + t + '"]');
    btn.style.borderColor = '#E30613';
    btn.classList.add('text-white');
    btn.classList.remove('text-gray-300');
    document.getElementById('serie-hid').value = s;
    document.getElementById('turma-hid').value = t;
    document.getElementById('res-serie').textContent = s + 'º ' + t;
}

function toggleSport(cb) {
    const ch = document.querySelectorAll('input[name="esportes[]"]:checked');
    if (ch.length > 2) { cb.checked = false; return; }
    document.getElementById('aviso-2').classList.toggle('hidden', ch.length < 2);
}

document.getElementById('form-inscricao').addEventListener('submit', function(e) {
    if (!document.getElementById('aceite').checked) {
        e.preventDefault();
        document.getElementById('err-termos').classList.remove('hidden');
    }
});

// Countdown
const targetDates = { '6': new Date('2026-05-20T08:00:00'), '7': new Date('2026-05-20T08:00:00'), '8': new Date('2026-05-19T08:00:00'), '9': new Date('2026-05-19T08:00:00') };
let cdInterval = null;

function setSerie(s) {
    document.querySelectorAll('.serie-cd-btn').forEach(b => { b.classList.remove('active'); b.style.backgroundColor=''; b.style.color=''; });
    const btn = document.querySelector('.serie-cd-btn[data-serie="' + s + '"]');
    btn.classList.add('active');
    document.getElementById('countdown-wrapper').classList.remove('hidden');
    const d = targetDates[s];
    document.getElementById('cd-label').textContent = s + 'º Ano – Data dos jogos: ' + d.toLocaleDateString('pt-BR', { weekday:'long', day:'2-digit', month:'long', year:'numeric' });
    if (cdInterval) clearInterval(cdInterval);
    tick(d); cdInterval = setInterval(() => tick(d), 1000);
}

function tick(t) {
    const diff = t - new Date();
    if (diff <= 0) {
        document.getElementById('cd-grid').classList.add('hidden');
        document.getElementById('cd-finished').classList.remove('hidden');
        clearInterval(cdInterval); return;
    }
    document.getElementById('cd-grid').classList.remove('hidden');
    document.getElementById('cd-finished').classList.add('hidden');
    const d = Math.floor(diff / 864e5);
    const h = Math.floor((diff % 864e5) / 36e5);
    const m = Math.floor((diff % 36e5) / 6e4);
    const s = Math.floor((diff % 6e4) / 1e3);
    document.getElementById('cd-dias').textContent = String(d).padStart(2,'0');
    document.getElementById('cd-horas').textContent = String(h).padStart(2,'0');
    document.getElementById('cd-min').textContent = String(m).padStart(2,'0');
    document.getElementById('cd-seg').textContent = String(s).padStart(2,'0');
}
</script>
</body>
</html>
