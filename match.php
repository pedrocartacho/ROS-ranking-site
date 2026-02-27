<?php
/**
 * Arena 7x7 - Detalhes da Partida
 */

define('ARENA7X7', true);
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

Auth::startSession();

$matchId = getInt('id');
$hash = getParam('h', '');

if (!$matchId) {
    setFlash('error', 'Partida nao encontrada.');
    redirect('matches.php');
}

// Validar hash para evitar enumerate de IDs
if (!empty($hash) && !validateMatchHash($matchId, $hash)) {
    setFlash('error', 'Link invalido.');
    redirect('matches.php');
}

// Buscar detalhes da partida
$match = getMatchDetails($matchId);

if (!$match) {
    setFlash('error', 'Partida nao encontrada.');
    redirect('matches.php');
}

$pageTitle = 'Detalhes da Partida';

// Buscar jogadores
$players = getMatchPlayers($matchId);
$teamBlue = array_filter($players, function($p) { return $p['team'] == 1; });
$teamRed = array_filter($players, function($p) { return $p['team'] == 2; });

// Buscar kills
$kills = getMatchKills($matchId);

// Buscar skills usadas (resumo)
$skills = getMatchSkills($matchId);

// Buscar log detalhado de skills
$skillLog = getMatchSkillLog($matchId);

// Buscar dano por alvo
$damageByTarget = getMatchDamageByTarget($matchId);

// Buscar ataques normais
$attacks = getMatchAttacks($matchId);

// Buscar itens consumidos
$items = getMatchItems($matchId);

// Buscar curas
$heals = getMatchHeals($matchId);

// Buscar assists
$assists = getMatchAssists($matchId);

// Calcular totais por time
$blueStats = ['damage' => 0, 'kills' => 0, 'deaths' => 0, 'healing' => 0, 'skills' => 0, 'items' => 0];
$redStats = ['damage' => 0, 'kills' => 0, 'deaths' => 0, 'healing' => 0, 'skills' => 0, 'items' => 0];

foreach ($players as $player) {
    if ($player['team'] == 1) {
        $blueStats['damage'] += $player['total_damage'];
        $blueStats['kills'] += $player['kills'];
        $blueStats['deaths'] += $player['deaths'];
        $blueStats['healing'] += $player['total_healing'];
        $blueStats['skills'] += $player['skills_used'] ?? 0;
        $blueStats['items'] += $player['items_used'] ?? 0;
    } else {
        $redStats['damage'] += $player['total_damage'];
        $redStats['kills'] += $player['kills'];
        $redStats['deaths'] += $player['deaths'];
        $redStats['healing'] += $player['total_healing'];
        $redStats['skills'] += $player['skills_used'] ?? 0;
        $redStats['items'] += $player['items_used'] ?? 0;
    }
}

$maxDamage = max($blueStats['damage'], $redStats['damage'], 1);
$maxHealing = max($blueStats['healing'], $redStats['healing'], 1);

// // Calcular APM por time (baseado na dura��o da partida)
// $matchDurationMs = ($match['duration_seconds'] ?? 0) * 1000;
// $blueAPM = $matchDurationMs > 0 ? calculateAPM($blueStats['skills'], $blueStats['items'], $matchDurationMs) : 0;
// $redAPM = $matchDurationMs > 0 ? calculateAPM($redStats['skills'], $redStats['items'], $matchDurationMs) : 0;

//custom moskaum
// Calcular APM m�dio por time (m�dia das APMs individuais de TODOS os jogadores)
$matchDurationMs = ($match['duration_seconds'] ?? 0) * 1000;

// Calcular APM m�dia do time azul
$bluePlayerCount = 0;  // Contador de jogadores do time azul
$blueTotalAPM = 0;     // Soma das APMs individuais
foreach ($players as $player) {
    if ($player['team'] == 1) {
        $playerAPM = calculateAPM($player['skills_used'] ?? 0, $player['items_used'] ?? 0, $matchDurationMs);
        $blueTotalAPM += $playerAPM;
        $bluePlayerCount++;  // Incrementa para cada jogador encontrado
    }
}
// Divide pela quantidade REAL de jogadores encontrados
$blueAPM = $bluePlayerCount > 0 ? round($blueTotalAPM / $bluePlayerCount, 1) : 0;

// Calcular APM m�dia do time vermelho
$redPlayerCount = 0;   // Contador de jogadores do time vermelho
$redTotalAPM = 0;      // Soma das APMs individuais
foreach ($players as $player) {
    if ($player['team'] == 2) {
        $playerAPM = calculateAPM($player['skills_used'] ?? 0, $player['items_used'] ?? 0, $matchDurationMs);
        $redTotalAPM += $playerAPM;
        $redPlayerCount++;  // Incrementa para cada jogador encontrado
    }
}
// Divide pela quantidade REAL de jogadores encontrados
$redAPM = $redPlayerCount > 0 ? round($redTotalAPM / $redPlayerCount, 1) : 0;
//fim do custom moskaum

// APM total da partida
$totalMatchActions = $blueStats['skills'] + $blueStats['items'] + $redStats['skills'] + $redStats['items'];
$matchAPM = $matchDurationMs > 0 ? calculateAPM(
    $blueStats['skills'] + $redStats['skills'],
    $blueStats['items'] + $redStats['items'],
    $matchDurationMs
) : 0;

include 'includes/header.php';
?>

<!-- Cabecalho da Partida -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-4 text-center text-md-start">
                <a href="matches.php" class="btn btn-outline-secondary mb-3 mb-md-0">
                    <i class="bi bi-arrow-left me-2"></i>Voltar
                </a>
            </div>
            <div class="col-md-4 text-center">
                <h2 class="mb-1" style="white-space: nowrap;">Partida #<?= $matchId ?><?php if (!empty($match['map_name'])): ?> - <?= getArenaName($match['map_name']) ?><?php endif; ?></h2>
                <p class="text-muted mb-0">
                    <i class="bi bi-calendar me-1"></i>
                    <?= formatDateTime($match['start_time']) ?>
                    <?php if (!empty($match['duration_seconds'])): ?>
                        <span class="ms-3">
                            <i class="bi bi-clock me-1"></i>
                            <?= formatDuration($match['duration_seconds']) ?>
                        </span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="col-md-4 text-center text-md-end mt-3 mt-md-0">
                <?php if ($match['winner_team'] == 1): ?>
                    <span class="match-result match-result-victory fs-5">
                        <i class="bi bi-trophy me-1"></i><?= e($match['blue_guild_name']) ?> Venceu
                    </span>
                <?php elseif ($match['winner_team'] == 2): ?>
                    <span class="match-result match-result-defeat fs-5">
                        <i class="bi bi-trophy me-1"></i><?= e($match['red_guild_name']) ?> Venceu
                    </span>
                <?php else: ?>
                    <span class="match-result match-result-draw fs-5">
                        <i class="bi bi-dash-circle me-1"></i>Empate
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Comparacao de Times com Placar e Imagem da Arena -->
<div class="card mb-4">
    <div class="card-body py-4">
        <div class="d-flex align-items-start justify-content-center gap-4">
            <!-- Time Azul -->
            <div class="card" style="flex: 1; max-width: 500px;">
                <div class="card-header team-blue">
                    <div class="d-flex align-items-center justify-content-center position-relative">
                        <?php if (!empty($match['blue_guild_id'])): ?>
                            <img src="<?= guildEmblem($match['blue_guild_id']) ?>" 
                                 alt="Emblema" 
                                 class="guild-emblem"
                                 style="width: 32px; height: 32px; position: absolute; left: 15px;"
                                 onerror="this.style.display='none'">
                        <?php endif; ?>
                        <a href="guild.php?id=<?= $match['blue_guild_id'] ?>" class="text-decoration-none">
                            <span class="text-white fw-bold"><?= e($match['blue_guild_name']) ?></span>
                        </a>
                        <span class="text-white fw-bold" style="font-size: 2rem; position: absolute; right: 15px;"><?= $match['team_blue_score'] ?></span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 text-center">
                        <div class="col-3">
                            <div class="fs-4 fw-bold text-danger"><?= $blueStats['kills'] ?></div>
                            <small class="text-muted">Kills</small>
                        </div>
                        <div class="col-3">
                            <div class="fs-4 fw-bold text-secondary"><?= $blueStats['deaths'] ?></div>
                            <small class="text-muted">Deaths</small>
                        </div>
                        <div class="col-3">
                            <div class="fs-4 fw-bold text-info"><?= formatNumber($blueStats['damage']) ?></div>
                            <small class="text-muted">Dano</small>
                        </div>
                        <div class="col-3">
                            <div class="fs-4 fw-bold <?= getApmClass($blueAPM) ?>"><?= $blueAPM ?></div>
                            <small class="text-muted">APM</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Imagem da Arena -->
            <div class="text-center align-self-center">
                <?php 
                // Determinar qual imagem da arena usar baseado no map_name
                $arenaImage = 'assets/images/arenas/ros1.bmp';
                if (!empty($match['map_name'])) {
                    if (strpos($match['map_name'], 'ros2024') !== false) {
                        $arenaImage = 'assets/images/arenas/ros1.bmp';
                    } elseif (strpos($match['map_name'], 'ros2025_1') !== false) {
                        $arenaImage = 'assets/images/arenas/ros2.bmp';
                    } elseif (strpos($match['map_name'], 'ros2025_2') !== false) {
                        $arenaImage = 'assets/images/arenas/ros3.bmp';
                    } elseif (strpos($match['map_name'], 'ros2025_3') !== false) {
                        $arenaImage = 'assets/images/arenas/ros4.bmp';
                    } elseif (strpos($match['map_name'], 'ros2025_4') !== false) {
                        $arenaImage = 'assets/images/arenas/ros5.bmp';
                    } elseif (strpos($match['map_name'], 'ros2025_5') !== false) {
                        $arenaImage = 'assets/images/arenas/ros6.bmp';
                    } elseif (strpos($match['map_name'], 'ros2025_6') !== false) {
                        $arenaImage = 'assets/images/arenas/ros7.bmp';
                    }
                }
                ?>
                <img src="<?= $arenaImage ?>" 
                     alt="Arena" 
                     style="width: 212px; height: 212px; object-fit: contain;"
                     onerror="this.innerHTML='<span class=\'text-muted fw-bold\' style=\'font-size: 1.5rem;\'>VS</span>'">
            </div>

            <!-- Time Vermelho -->
            <div class="card" style="flex: 1; max-width: 500px;">
                <div class="card-header team-red">
                    <div class="d-flex align-items-center justify-content-center position-relative">
                        <span class="text-white fw-bold" style="font-size: 2rem; position: absolute; left: 15px;"><?= $match['team_red_score'] ?></span>
                        <a href="guild.php?id=<?= $match['red_guild_id'] ?>" class="text-decoration-none">
                            <span class="text-white fw-bold"><?= e($match['red_guild_name']) ?></span>
                        </a>
                        <?php if (!empty($match['red_guild_id'])): ?>
                            <img src="<?= guildEmblem($match['red_guild_id']) ?>" 
                                 alt="Emblema" 
                                 class="guild-emblem"
                                 style="width: 32px; height: 32px; position: absolute; right: 15px;"
                                 onerror="this.style.display='none'">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 text-center">
                        <div class="col-3">
                            <div class="fs-4 fw-bold text-danger"><?= $redStats['kills'] ?></div>
                            <small class="text-muted">Kills</small>
                        </div>
                        <div class="col-3">
                            <div class="fs-4 fw-bold text-secondary"><?= $redStats['deaths'] ?></div>
                            <small class="text-muted">Deaths</small>
                        </div>
                        <div class="col-3">
                            <div class="fs-4 fw-bold text-info"><?= formatNumber($redStats['damage']) ?></div>
                            <small class="text-muted">Dano</small>
                        </div>
                        <div class="col-3">
                            <div class="fs-4 fw-bold <?= getApmClass($redAPM) ?>"><?= $redAPM ?></div>
                            <small class="text-muted">APM</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Barra de Comparacao -->
<div class="card mb-4">
    <div class="card-body">
        <h6 class="text-muted mb-3">Comparacao de Dano</h6>
        <div class="row align-items-center mb-3">
            <?php 
            $totalDamage = $blueStats['damage'] + $redStats['damage'];
            $blueDamagePercent = $totalDamage > 0 ? ($blueStats['damage'] / $totalDamage) * 100 : 50;
            $redDamagePercent = $totalDamage > 0 ? ($redStats['damage'] / $totalDamage) * 100 : 50;
            ?>
            <div class="col-2 text-end fw-bold text-primary"><?= formatNumber($blueStats['damage']) ?></div>
            <div class="col-8">
                <div class="progress" style="height: 24px;">
                    <div class="progress-bar bg-primary" style="width: <?= $blueDamagePercent ?>%"></div>
                    <div class="progress-bar bg-danger" style="width: <?= $redDamagePercent ?>%"></div>
                </div>
            </div>
            <div class="col-2 text-start fw-bold text-danger"><?= formatNumber($redStats['damage']) ?></div>
        </div>
        
        <h6 class="text-muted mb-3">Comparacao de APM (Acoes por Minuto)</h6>
        <div class="row align-items-center">
            <?php 
            $totalAPM = $blueAPM + $redAPM;
            $blueAPMPercent = $totalAPM > 0 ? ($blueAPM / $totalAPM) * 100 : 50;
            $redAPMPercent = $totalAPM > 0 ? ($redAPM / $totalAPM) * 100 : 50;
            ?>
            <div class="col-2 text-end fw-bold <?= getApmClass($blueAPM) ?>"><?= $blueAPM ?></div>
            <div class="col-8">
                <div class="progress" style="height: 24px;">
                    <div class="progress-bar bg-primary" style="width: <?= $blueAPMPercent ?>%"></div>
                    <div class="progress-bar bg-danger" style="width: <?= $redAPMPercent ?>%"></div>
                </div>
            </div>
            <div class="col-2 text-start fw-bold <?= getApmClass($redAPM) ?>"><?= $redAPM ?></div>
        </div>
    </div>
</div>

<!-- Tabs para detalhes -->
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-players">
            <i class="bi bi-people me-2"></i>Jogadores
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-kills">
            <i class="bi bi-lightning me-2"></i>Kills (<?= count($kills) ?>)
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-damage">
            <i class="bi bi-crosshair me-2"></i>Dano por Alvo
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-skills">
            <i class="bi bi-magic me-2"></i>Skills (<?= count($skills) ?>)
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-attacks">
            <i class="bi bi-bullseye me-2"></i>Ataques
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-items">
            <i class="bi bi-box me-2"></i>Itens (<?= count($items) ?>)
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- Tab Jogadores -->
    <div class="tab-pane fade show active" id="tab-players">
        <div class="row g-4">
            <!-- <?= e($match['blue_guild_name']) ?> -->
            <div class="col-lg-6">
                <h5 class="mb-3">
                    <a href="guild.php?id=<?= $match['blue_guild_id'] ?>" class="text-decoration-none">
                        <span class="team-badge team-badge-blue me-2"><?= e($match['blue_guild_name']) ?></span>
                    </a>
                </h5>
                <?php foreach ($teamBlue as $player): ?>
                    <?php 
                        $playerKda = calculateKDA($player['kills'], $player['deaths'], $player['assists']); 
                        $playerAPM = $matchDurationMs > 0 ? calculateAPM($player['skills_used'] ?? 0, $player['items_used'] ?? 0, $matchDurationMs) : 0;
                    ?>
                    <div class="card mb-3 team-blue">
                        <div class="card-body p-0">
                            <div class="d-flex">
                                <!-- Imagem ocupando quadrado -->
                                <div class="bg-dark d-flex align-items-center justify-content-center" style="width: 100px; min-height: 100px;">
                                    <img src="<?= classImage($player['class'], 1) ?>" 
                                         alt="<?= e(getClassName($player['class'])) ?>"
                                         style="width: 85px; height: 85px; object-fit: contain;"
                                         onerror="this.src='assets/images/placeholder.png'">
                                </div>
                                <!-- Todas informa��es no mesmo container -->
                                <div class="flex-grow-1 p-2 d-flex flex-column justify-content-between">
                                    <!-- Nome, Classe e K/D -->
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <a href="<?= playerUrl($player['char_name']) ?>" class="player-name fs-5">
                                                <?= e($player['char_name']) ?>
                                            </a>
                                            <div class="player-class text-info small"><?= e(getClassName($player['class'])) ?></div>
                                        </div>
                                        <div class="text-end">
                                            <div>
                                                <span class="badge badge-kills"><?= $player['kills'] ?></span>
                                                <span class="badge badge-deaths"><?= $player['deaths'] ?></span>
                                            </div>
                                            <small class="text-muted">K/D: <span class="<?= getKdaClass($playerKda) ?>"><?= number_format($playerKda, 2) ?></span></small>
                                        </div>
                                    </div>
                                    <!-- Dano, APM e Dano Recebido -->
                                    <div class="d-flex justify-content-between pt-1 border-top border-secondary mt-1">
                                        <div class="text-center">
                                            <small class="text-muted d-block" style="font-size: 0.7rem;">Dano</small>
                                            <div class="fw-bold text-danger" style="font-size: 0.85rem;"><?= formatNumber($player['total_damage']) ?></div>
                                        </div>
                                        <div class="text-center">
                                            <small class="text-muted d-block" style="font-size: 0.7rem;">APM</small>
                                            <div class="fw-bold <?= getApmClass($playerAPM) ?>" style="font-size: 0.85rem;"><?= $playerAPM ?></div>
                                        </div>
                                        <div class="text-center">
                                            <small class="text-muted d-block" style="font-size: 0.7rem;">Dano Recebido</small>
                                            <div class="fw-bold text-warning" style="font-size: 0.85rem;"><?= formatNumber($player['damage_taken']) ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- <?= e($match['red_guild_name']) ?> -->
            <div class="col-lg-6">
                <h5 class="mb-3">
                    <a href="guild.php?id=<?= $match['red_guild_id'] ?>" class="text-decoration-none">
                        <span class="team-badge team-badge-red me-2"><?= e($match['red_guild_name']) ?></span>
                    </a>
                </h5>
                <?php foreach ($teamRed as $player): ?>
                    <?php 
                        $playerKda = calculateKDA($player['kills'], $player['deaths'], $player['assists']); 
                        $playerAPM = $matchDurationMs > 0 ? calculateAPM($player['skills_used'] ?? 0, $player['items_used'] ?? 0, $matchDurationMs) : 0;
                    ?>
                    <div class="card mb-3 team-red">
                        <div class="card-body p-0">
                            <div class="d-flex">
                                <!-- Imagem ocupando quadrado -->
                                <div class="bg-dark d-flex align-items-center justify-content-center" style="width: 100px; min-height: 100px;">
                                    <img src="<?= classImage($player['class'], 2) ?>" 
                                         alt="<?= e(getClassName($player['class'])) ?>"
                                         style="width: 85px; height: 85px; object-fit: contain;"
                                         onerror="this.src='assets/images/placeholder.png'">
                                </div>
                                <!-- Todas informa��es no mesmo container -->
                                <div class="flex-grow-1 p-2 d-flex flex-column justify-content-between">
                                    <!-- Nome, Classe e K/D -->
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <a href="<?= playerUrl($player['char_name']) ?>" class="player-name fs-5">
                                                <?= e($player['char_name']) ?>
                                            </a>
                                            <div class="player-class text-danger small"><?= e(getClassName($player['class'])) ?></div>
                                        </div>
                                        <div class="text-end">
                                            <div>
                                                <span class="badge badge-kills"><?= $player['kills'] ?></span>
                                                <span class="badge badge-deaths"><?= $player['deaths'] ?></span>
                                            </div>
                                            <small class="text-muted">K/D: <span class="<?= getKdaClass($playerKda) ?>"><?= number_format($playerKda, 2) ?></span></small>
                                        </div>
                                    </div>
                                    <!-- Dano, APM e Dano Recebido -->
                                    <div class="d-flex justify-content-between pt-1 border-top border-secondary mt-1">
                                        <div class="text-center">
                                            <small class="text-muted d-block" style="font-size: 0.7rem;">Dano</small>
                                            <div class="fw-bold text-danger" style="font-size: 0.85rem;"><?= formatNumber($player['total_damage']) ?></div>
                                        </div>
                                        <div class="text-center">
                                            <small class="text-muted d-block" style="font-size: 0.7rem;">APM</small>
                                            <div class="fw-bold <?= getApmClass($playerAPM) ?>" style="font-size: 0.85rem;"><?= $playerAPM ?></div>
                                        </div>
                                        <div class="text-center">
                                            <small class="text-muted d-block" style="font-size: 0.7rem;">Dano Recebido</small>
                                            <div class="fw-bold text-warning" style="font-size: 0.85rem;"><?= formatNumber($player['damage_taken']) ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Tab Kills -->
    <div class="tab-pane fade" id="tab-kills">
        <?php if (empty($kills)): ?>
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-emoji-neutral fs-1 d-block mb-3"></i>
                    Nenhuma kill registrada nesta partida.
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Killer</th>
                                <th>Skill</th>
                                <th>Vitima</th>
                                <th class="text-end">Dano Final</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kills as $kill): ?>
                                <tr>
                                    <td>
                                        <a href="<?= playerUrl($kill['killer_name']) ?>" class="player-name">
                                            <?= e($kill['killer_name']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if (!empty($kill['kill_skill_id'])): ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= skillImage($kill['kill_skill_id']) ?>" 
                                                     alt="<?= e($kill['skill_name'] ?? 'Skill') ?>"
                                                     class="skill-icon"
                                                     onerror="this.style.display='none'">
                                                <span class="small"><?= e($kill['skill_name'] ?? '') ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-secondary">Ataque Normal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= playerUrl($kill['victim_name']) ?>" class="player-name text-danger">
                                            <?= e($kill['victim_name']) ?>
                                        </a>
                                    </td>
                                    <td class="text-end text-danger fw-bold">
                                        <?= formatNumber($kill['final_damage'] ?? 0) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Tab Dano por Alvo -->
    <div class="tab-pane fade" id="tab-damage">
        <?php if (empty($damageByTarget)): ?>
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-emoji-neutral fs-1 d-block mb-3"></i>
                    Nenhum dano por alvo registrado nesta partida.
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-crosshair me-2"></i>Damage Log</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Atacante</th>
                                <th><i class="bi bi-arrow-right"></i></th>
                                <th>Alvo</th>
                                <th class="text-end">Dano Skill</th>
                                <th class="text-end">Dano Normal</th>
                                <th class="text-end">Dano Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($damageByTarget as $dmg): ?>
                                <tr>
                                    <td>
                                        <a href="<?= playerUrl($dmg['attacker_name']) ?>" class="player-name">
                                            <?= e($dmg['attacker_name']) ?>
                                        </a>
                                    </td>
                                    <td class="text-center text-muted"><i class="bi bi-arrow-right"></i></td>
                                    <td>
                                        <a href="<?= playerUrl($dmg['target_name']) ?>" class="player-name text-danger">
                                            <?= e($dmg['target_name']) ?>
                                        </a>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-info"><?= formatNumber($dmg['skill_damage']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-warning"><?= formatNumber($dmg['normal_damage']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-danger fw-bold"><?= formatNumber($dmg['total_damage']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Tab Skills -->
    <div class="tab-pane fade" id="tab-skills">
        <?php if (empty($skills)): ?>
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-emoji-neutral fs-1 d-block mb-3"></i>
                    Nenhuma skill registrada nesta partida.
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span id="skillsFilterLabel">Todas as Skills</span>
                    <div class="d-flex align-items-center gap-2">
                        <select id="skillsPlayerFilter" class="form-select form-select-sm" style="width: auto; min-width: 150px;">
                            <option value="">Todos os Jogadores</option>
                            <?php 
                            $uniquePlayers = [];
                            foreach ($skills as $s) {
                                if (!empty($s['char_name']) && !in_array($s['char_name'], $uniquePlayers)) {
                                    $uniquePlayers[] = $s['char_name'];
                                }
                            }
                            sort($uniquePlayers);
                            foreach ($uniquePlayers as $playerName): ?>
                                <option value="<?= e($playerName) ?>"><?= e($playerName) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button id="clearSkillsFilter" class="btn btn-sm btn-outline-secondary" style="display: none;">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0" id="skillsTable">
                        <thead>
                            <tr>
                                <th class="sortable" data-sort="skill" data-type="string" role="button">
                                    Skill <i class="bi bi-arrow-down-up text-muted small"></i>
                                </th>
                                <th class="sortable" data-sort="player" data-type="string" role="button">
                                    Jogador <i class="bi bi-arrow-down-up text-muted small"></i>
                                </th>
                                <th class="text-center sortable" data-sort="uses" data-type="number" role="button">
                                    Usos <i class="bi bi-arrow-down-up text-muted small"></i>
                                </th>
                                <th class="text-center sortable" data-sort="hits" data-type="number" role="button">
                                    Hits <i class="bi bi-arrow-down-up text-muted small"></i>
                                </th>
                                <th class="text-center sortable" data-sort="kills" data-type="number" role="button">
                                    Kills <i class="bi bi-arrow-down-up text-muted small"></i>
                                </th>
                                <th class="text-end sortable" data-sort="damage" data-type="number" role="button">
                                    Dano Total <i class="bi bi-arrow-down-up text-muted small"></i>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($skills as $skill): ?>
                                <tr>
                                    <td data-value="<?= e($skill['skill_name'] ?? 'Skill #' . $skill['skill_id']) ?>">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= skillImage($skill['skill_id']) ?>" 
                                                 alt="<?= e($skill['skill_name'] ?? 'Skill') ?>"
                                                 class="skill-icon"
                                                 onerror="this.style.display='none'">
                                            <span><?= e($skill['skill_name'] ?? 'Skill #' . $skill['skill_id']) ?></span>
                                        </div>
                                    </td>
                                    <td data-value="<?= e($skill['char_name'] ?? '') ?>">
                                        <?php if (!empty($skill['char_name'])): ?>
                                            <a href="javascript:void(0)" 
                                               class="player-name skills-player-link" 
                                               data-player="<?= e($skill['char_name']) ?>"
                                               title="Clique para filtrar skills de <?= e($skill['char_name']) ?>">
                                                <?= e($skill['char_name']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center" data-value="<?= $skill['times_used'] ?? 0 ?>">
                                        <?= $skill['times_used'] ?? 0 ?>
                                    </td>
                                    <td class="text-center" data-value="<?= $skill['hit_count'] ?? $skill['times_used'] ?? 0 ?>">
                                        <?= $skill['hit_count'] ?? $skill['times_used'] ?? 0 ?>
                                    </td>
                                    <td class="text-center" data-value="<?= $skill['kill_count'] ?? 0 ?>">
                                        <?php if (!empty($skill['kill_count'])): ?>
                                            <span class="badge bg-danger"><?= $skill['kill_count'] ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-danger fw-bold" data-value="<?= $skill['damage_dealt'] ?? 0 ?>">
                                        <?= formatNumber($skill['damage_dealt']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Tab Ataques Normais -->
    <div class="tab-pane fade" id="tab-attacks">
        <?php if (empty($attacks)): ?>
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-emoji-neutral fs-1 d-block mb-3"></i>
                    Nenhum ataque normal registrado nesta partida.
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Atacante</th>
                                <th>Alvo</th>
                                <th class="text-center">Hits</th>
                                <th class="text-center">Criticos</th>
                                <th class="text-center">Misses</th>
                                <th class="text-end">Dano Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attacks as $attack): ?>
                                <tr>
                                    <td>
                                        <a href="<?= playerUrl($attack['attacker_name']) ?>" class="player-name">
                                            <?= e($attack['attacker_name']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="<?= playerUrl($attack['target_name']) ?>" class="player-name text-danger">
                                            <?= e($attack['target_name']) ?>
                                        </a>
                                    </td>
                                    <td class="text-center"><?= $attack['hit_count'] ?></td>
                                    <td class="text-center">
                                        <?php if ($attack['critical_count'] > 0): ?>
                                            <span class="text-warning fw-bold"><?= $attack['critical_count'] ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-muted"><?= $attack['miss_count'] ?></td>
                                    <td class="text-end text-danger fw-bold">
                                        <?= formatNumber($attack['total_damage']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Tab Itens Consumidos -->
    <div class="tab-pane fade" id="tab-items">
        <?php if (empty($items)): ?>
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-emoji-neutral fs-1 d-block mb-3"></i>
                    Nenhum item consumido registrado nesta partida.
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Jogador</th>
                                <th>Tipo</th>
                                <th class="text-end">Quantidade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= itemImage($item['item_id']) ?>" 
                                                 alt="<?= e($item['item_name'] ?? 'Item') ?>"
                                                 class="item-icon"
                                                 style="width: 24px; height: 24px;"
                                                 onerror="this.style.display='none'">
                                            <span><?= e($item['item_name'] ?? 'Item #' . $item['item_id']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="<?= playerUrl($item['char_name']) ?>" class="player-name">
                                            <?= e($item['char_name']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php 
                                        $typeLabels = [
                                            'arrow' => '<span class="badge bg-warning">Flecha</span>',
                                            'gemstone' => '<span class="badge bg-info">Gema</span>',
                                            'potion' => '<span class="badge bg-success">Pocao</span>',
                                            'catalyst' => '<span class="badge bg-secondary">Catalisador</span>',
                                            'other' => '<span class="badge bg-light text-dark">Outro</span>'
                                        ];
                                        echo $typeLabels[$item['item_type']] ?? $typeLabels['other'];
                                        ?>
                                    </td>
                                    <td class="text-end fw-bold"><?= formatNumber($item['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Filtro de Skills por jogador
document.addEventListener('DOMContentLoaded', function() {
    const skillsPlayerFilter = document.getElementById('skillsPlayerFilter');
    const skillsTable = document.getElementById('skillsTable');
    const skillsFilterLabel = document.getElementById('skillsFilterLabel');
    const clearSkillsFilter = document.getElementById('clearSkillsFilter');
    
    function filterSkillsByPlayer(playerName) {
        if (!skillsTable) return;
        
        const rows = skillsTable.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const playerCell = row.querySelector('td:nth-child(2)');
            const rowPlayerName = playerCell?.querySelector('a')?.dataset.player || 
                                  playerCell?.textContent.trim() || '';
            
            if (!playerName || rowPlayerName.toLowerCase() === playerName.toLowerCase()) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
        
        // Atualizar label e bot�o limpar
        if (playerName) {
            skillsFilterLabel.textContent = 'Skills de ' + playerName;
            clearSkillsFilter.style.display = '';
        } else {
            skillsFilterLabel.textContent = 'Todas as Skills';
            clearSkillsFilter.style.display = 'none';
        }
    }
    
    // Evento do select
    if (skillsPlayerFilter) {
        skillsPlayerFilter.addEventListener('change', function() {
            filterSkillsByPlayer(this.value);
        });
    }
    
    // Evento de clique no nome do jogador na tabela
    document.querySelectorAll('.skills-player-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const playerName = this.dataset.player;
            
            // Atualizar o select
            if (skillsPlayerFilter) {
                skillsPlayerFilter.value = playerName;
            }
            
            filterSkillsByPlayer(playerName);
        });
    });
    
    // Bot�o limpar filtro
    if (clearSkillsFilter) {
        clearSkillsFilter.addEventListener('click', function() {
            if (skillsPlayerFilter) {
                skillsPlayerFilter.value = '';
            }
            filterSkillsByPlayer('');
        });
    }
    
    // ==========================================
    // Ordena��o da tabela de Skills
    // ==========================================
    const sortableHeaders = document.querySelectorAll('#skillsTable th.sortable');
    let currentSort = { column: null, direction: 'desc' };
    
    sortableHeaders.forEach((header, index) => {
        header.style.cursor = 'pointer';
        header.addEventListener('click', function() {
            const sortType = this.dataset.type || 'string';
            const isCurrentColumn = currentSort.column === index;
            
            // Alternar dire��o se for a mesma coluna
            if (isCurrentColumn) {
                currentSort.direction = currentSort.direction === 'desc' ? 'asc' : 'desc';
            } else {
                currentSort.column = index;
                currentSort.direction = 'desc'; // Come�ar com decrescente
            }
            
            sortTable(index, sortType, currentSort.direction);
            updateSortIcons(header, currentSort.direction);
        });
    });
    
    function sortTable(columnIndex, sortType, direction) {
        const tbody = document.querySelector('#skillsTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        
        rows.sort((a, b) => {
            const aCell = a.cells[columnIndex];
            const bCell = b.cells[columnIndex];
            
            let aValue = aCell.dataset.value || aCell.textContent.trim();
            let bValue = bCell.dataset.value || bCell.textContent.trim();
            
            if (sortType === 'number') {
                aValue = parseFloat(aValue.replace(/[^0-9.-]/g, '')) || 0;
                bValue = parseFloat(bValue.replace(/[^0-9.-]/g, '')) || 0;
            } else {
                aValue = aValue.toLowerCase();
                bValue = bValue.toLowerCase();
            }
            
            let result = 0;
            if (aValue < bValue) result = -1;
            else if (aValue > bValue) result = 1;
            
            return direction === 'desc' ? -result : result;
        });
        
        // Reordenar linhas no DOM
        rows.forEach(row => tbody.appendChild(row));
    }
    
    function updateSortIcons(activeHeader, direction) {
        // Resetar todos os �cones
        sortableHeaders.forEach(h => {
            const icon = h.querySelector('i');
            if (icon) {
                icon.className = 'bi bi-arrow-down-up text-muted small';
            }
        });
        
        // Atualizar �cone da coluna ativa
        const activeIcon = activeHeader.querySelector('i');
        if (activeIcon) {
            if (direction === 'desc') {
                activeIcon.className = 'bi bi-arrow-down text-info small';
            } else {
                activeIcon.className = 'bi bi-arrow-up text-info small';
            }
        }
    }
});
</script>

<?php include 'includes/kafra_mascot.php'; ?>
<?php include 'includes/footer.php'; ?>
