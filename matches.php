<?php
/**
 * Arena 7x7 - Lista de Partidas
 */

define('ARENA7X7', true);
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

Auth::startSession();

// Processar filtro-mestre ANTES de qualquer output
if (file_exists('includes/date_filter.php')) {
    require_once 'includes/date_filter.php';
    DateFilter::processFilter();
}

$pageTitle = 'Partidas';

// Filtros
$filters = [];
$dateFrom = getParam('date_from');
$dateTo = getParam('date_to');
$guildId = getInt('guild_id');

if ($dateFrom) $filters['date_from'] = $dateFrom;
if ($dateTo) $filters['date_to'] = $dateTo;
if ($guildId) $filters['guild_id'] = $guildId;

// Paginacao
$page = max(1, getInt('page', 1));
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Total de partidas
$totalMatches = countMatches($filters);
$totalPages = ceil($totalMatches / $perPage);

// Buscar partidas
$matches = getRecentMatches($perPage, $offset, $filters);

// Se filtro por guild, buscar info da guild
$guildInfo = null;
if ($guildId) {
    $guildInfo = db()->fetchOne("SELECT * FROM arena7x7_guild_ranking WHERE guild_id = :id", ['id' => $guildId]);
}

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="mb-1"><i class="bi bi-controller me-2 text-primary"></i>Partidas</h1>
        <?php if ($guildInfo): ?>
            <p class="text-muted mb-0">
                Partidas da guilda <a href="guild.php?id=<?= $guildId ?>" class="text-warning"><?= e($guildInfo['guild_name']) ?></a>
            </p>
        <?php else: ?>
            <p class="text-muted mb-0">Historico de todas as partidas da Arena 7x7</p>
        <?php endif; ?>
    </div>
    <div>
        <span class="badge bg-primary fs-6">
            <i class="bi bi-joystick me-1"></i><?= formatNumber($totalMatches) ?> partidas
        </span>
    </div>
</div>

<!-- Filtros -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="date_from" class="form-label">Data Inicial</label>
                <input type="date" 
                       class="form-control" 
                       id="date_from" 
                       name="date_from"
                       value="<?= e($dateFrom) ?>">
            </div>
            <div class="col-md-3">
                <label for="date_to" class="form-label">Data Final</label>
                <input type="date" 
                       class="form-control" 
                       id="date_to" 
                       name="date_to"
                       value="<?= e($dateTo) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-2"></i>Filtrar
                </button>
            </div>
            <div class="col-md-3">
                <a href="matches.php" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-x-circle me-2"></i>Limpar Filtros
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Lista de Partidas -->
<?php if (empty($matches)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-emoji-frown fs-1 d-block mb-3 text-muted"></i>
            <h5 class="text-muted">Nenhuma partida encontrada</h5>
            <p class="text-muted mb-0">
                <?php if (!empty($filters)): ?>
                    Tente ajustar os filtros de busca.
                <?php else: ?>
                    As partidas aparecerao aqui quando forem jogadas.
                <?php endif; ?>
            </p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($matches as $match): ?>
            <?php 
                // Buscar jogadores da partida para preview
                $matchPlayers = getMatchPlayers($match['match_id']);
                $teamBlue = array_filter($matchPlayers, function($p) { return $p['team'] == 1; });
                $teamRed = array_filter($matchPlayers, function($p) { return $p['team'] == 2; });
            ?>
            <div class="col-lg-6">
                <a href="<?= matchUrl($match['match_id']) ?>" class="text-decoration-none">
                    <div class="card match-card h-100">
                        <div class="match-header" style="margin-bottom: 8px;">
                            <span class="match-id">
                                <i class="bi bi-controller me-1"></i>Partida #<?= $match['match_id'] ?><?php if (!empty($match['map_name'])): ?> - <?= getArenaName($match['map_name']) ?><?php endif; ?>
                            </span>
                            <span class="match-date">
                                <i class="bi bi-calendar me-1"></i>
                                <?= formatDateTime($match['start_time']) ?>
                            </span>
                        </div>
                        
                        <div class="match-score" style="margin-bottom: 0;">
                            <div class="team-score team-blue d-flex align-items-center justify-content-end gap-2">
                                <?php if (!empty($match['blue_guild_id'])): ?>
                                    &nbsp;<img src="<?= guildEmblem($match['blue_guild_id']) ?>" 
                                         alt="Emblema" 
                                         class="guild-emblem"
                                         style="width: 24px; height: 24px;"
                                         onerror="this.style.display='none'">
                                <?php endif; ?>
                                <span class="text-truncate" style="max-width: 80px; font-size: 0.85rem;" title="<?= e($match['blue_guild_name']) ?>">
                                    <?= e($match['blue_guild_name']) ?>
                                </span>
                                <span class="fw-bold"><?= $match['team_blue_score'] ?>&nbsp;</span>
                            </div>
                            <div class="vs">
                                <?php 
                                // Determinar qual imagem da arena usar baseado no map_name
                                $arenaImage = 'assets/images/arenas/ros1.bmp'; // padrão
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
                                     style="width: 100px; height: 120px; object-fit: contain;"
                                     onerror="this.parentElement.innerHTML='VS'">
                            </div>
                            <div class="team-score team-red d-flex align-items-center justify-content-start gap-2">
                                <span class="fw-bold">&nbsp;<?= $match['team_red_score'] ?></span>
                                <span class="text-truncate" style="max-width: 80px; font-size: 0.85rem;" title="<?= e($match['red_guild_name']) ?>">
                                    <?= e($match['red_guild_name']) ?>
                                </span>
                                <?php if (!empty($match['red_guild_id'])): ?>
                                    <img src="<?= guildEmblem($match['red_guild_id']) ?>" 
                                         alt="Emblema" 
                                         class="guild-emblem"
                                         style="width: 24px; height: 24px;"
                                         onerror="this.style.display='none'">&nbsp;
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($match['winner_team'] == 1): ?>
                            <div class="text-end" style="margin-right: calc(50% + 115px); margin-top: 2px;">
                                <span class="team-badge team-badge-blue" style="font-size: 0.75rem;">Vitória</span>
                            </div>
                        <?php elseif ($match['winner_team'] == 2): ?>
                            <div class="text-start" style="margin-left: calc(50% + 115px); margin-top: 2px;">
                                <span class="team-badge team-badge-red" style="font-size: 0.75rem;">Vitória</span>
                            </div>
                        <?php endif; ?>
                        <?php if ($match['winner_team'] == 0): ?>
                            <div class="text-center mt-2">
                                <span class="badge bg-secondary">Empate</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="row g-2 mt-3">
                            <!-- <?= e($match['blue_guild_name']) ?> -->
                            <div class="col-6">
                                <div class="team-blue p-2 rounded">
                                    <div class="d-flex flex-column gap-1">
                                        <?php foreach ($teamBlue as $player): ?>
                                            <div class="d-flex align-items-center gap-2 player-row">
                                                <img src="<?= classImage($player['class'], 1) ?>" 
                                                     alt="<?= e($player['char_name']) ?>"
                                                     class="player-class-icon"
                                                     onerror="this.src='assets/images/placeholder.png'">
                                                <div class="player-info flex-grow-1 text-start">
                                                    <div class="player-name text-truncate"><?= e($player['char_name']) ?></div>
                                                    <small class="player-class text-muted"><?= className($player['class']) ?></small>
                                                </div>
                                                <div class="player-kda text-end">
                                                    <small class="text-success"><?= $player['kills'] ?></small>/<small class="text-danger"><?= $player['deaths'] ?></small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <!-- <?= e($match['red_guild_name']) ?> -->
                            <div class="col-6">
                                <div class="team-red p-2 rounded">
                                    <div class="d-flex flex-column gap-1">
                                        <?php foreach ($teamRed as $player): ?>
                                            <div class="d-flex align-items-center gap-2 player-row">
                                                <img src="<?= classImage($player['class'], 2) ?>" 
                                                     alt="<?= e($player['char_name']) ?>"
                                                     class="player-class-icon"
                                                     onerror="this.src='assets/images/placeholder.png'">
                                                <div class="player-info flex-grow-1 text-start">
                                                    <div class="player-name text-truncate"><?= e($player['char_name']) ?></div>
                                                    <small class="player-class text-muted"><?= className($player['class']) ?></small>
                                                </div>
                                                <div class="player-kda text-end">
                                                    <small class="text-success"><?= $player['kills'] ?></small>/<small class="text-danger"><?= $player['deaths'] ?></small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Paginacao -->
    <?php if ($totalPages > 1): ?>
        <?php 
            $queryParams = http_build_query(array_filter([
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'guild_id' => $guildId
            ]));
        ?>
        <div class="mt-4">
            <?= paginate($page, $totalPages, 'matches.php?' . $queryParams) ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/kafra_mascot.php'; ?>
<?php include 'includes/footer.php'; ?>
