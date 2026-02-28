<?php
/**
 * Arena 7x7 - Funcoes Auxiliares
 * Helpers e utilidades do sistema
 * ADAPTADO para estrutura de tabelas do banco rwc
 */

if (!defined('ARENA7X7')) {
    die('Acesso negado.');
}

// Desabilitar exibicao de erros em producao
if (defined('PRODUCTION_MODE') && PRODUCTION_MODE) {
    error_reporting(0);
    ini_set('display_errors', '0');
}

/**
 * Escapa HTML para prevenir XSS
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Gera URL segura para jogador usando nome ao inves de ID
 */
function playerUrl($char_name) {
    return 'player.php?name=' . urlencode($char_name);
}

/**
 * Gera URL segura para partida usando hash
 */
function matchUrl($match_id) {
    $hash = substr(hash_hmac('sha256', $match_id, URL_HASH_SECRET), 0, 8);
    return 'match.php?id=' . (int)$match_id . '&h=' . $hash;
}

/**
 * Valida hash de partida
 */
function validateMatchHash($match_id, $hash) {
    $expected = substr(hash_hmac('sha256', $match_id, URL_HASH_SECRET), 0, 8);
    return hash_equals($expected, $hash);
}

/**
 * Busca char_id pelo nome do personagem
 */
function getCharIdByName($char_name) {
    // Primeiro tenta na tabela de ranking
    $result = db()->fetchOne(
        "SELECT char_id FROM arena7x7_ranking WHERE char_name = :name LIMIT 1",
        ['name' => $char_name]
    );
    if ($result) {
        return $result['char_id'];
    }
    
    // Se nao encontrou, buscar nas tabelas de partidas (snapshot historico)
    $result = db()->fetchOne(
        "SELECT char_id FROM arena7x7_match_players WHERE char_name = :name LIMIT 1",
        ['name' => $char_name]
    );
    return $result ? $result['char_id'] : null;
}

/**
 * Retorna URL base do site
 */
function baseUrl($path = '') {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $baseDir = dirname($_SERVER['SCRIPT_NAME']);
    $baseDir = rtrim($baseDir, '/');
    return $protocol . '://' . $host . $baseDir . '/' . ltrim($path, '/');
}

/**
 * Retorna URL de imagem de skill do Divine Pride
 */
function skillImage($skill_id) {
    return SKILL_IMG_URL . (int)$skill_id . '.png';
}

/**
 * Retorna URL de imagem de item do Divine Pride
 */
function itemImage($item_id) {
    return ITEM_IMG_URL . (int)$item_id . '.png';
}

/**
 * Retorna URL de imagem de classe baseada no time
 * Usa imagens locais em assets/images/classRos/
 * @param int $class_id ID da classe
 * @param int $team Time (1 = azul, 2 = vermelho), padr�o azul
 * @return string URL da imagem
 */
function classImage($class_id, $team = 1) {
    // Mapeamento de class_id para nome do arquivo de imagem
    $classMap = [
        // Novice
        0 => 'novice',
        // Arch Bishop
        4057 => 'ab', 4063 => 'ab', 4255 => 'ab',
        // Genetic / Biolo
        4071 => 'bio', 4078 => 'bio', 4263 => 'bio',
        // Guillotine Cross / Shadow Cross
        4059 => 'gx', 4065 => 'gx', 4257 => 'gx',
        // Mechanic / Meister
        4058 => 'mecha', 4064 => 'mecha', 4256 => 'mecha',
        // Wanderer (Musa)
        4069 => 'musa', 4076 => 'musa', 4261 => 'musa',
        // Ranger / Windhawk
        4056 => 'ranger', 4062 => 'ranger', 4254 => 'ranger',
        // Royal Guard / Imperial Guard
        4066 => 'rg', 4073 => 'rg', 4258 => 'rg',
        // Rune Knight / Dragon Knight
        4054 => 'rk', 4060 => 'rk', 4252 => 'rk',
        // Shadow Chaser / Abyss Chaser
        4072 => 'sc', 4079 => 'sc', 4264 => 'sc',
        // Sura / Inquisitor
        4070 => 'shura', 4077 => 'shura', 4262 => 'shura',
        // Sorcerer / Elemental Master
        4067 => 'sorc', 4074 => 'sorc', 4259 => 'sorc',
        // Minstrel / Troubadour (Trovador)
        4068 => 'trova', 4075 => 'trova', 4260 => 'trova',
        // Warlock / Arch Mage
        4055 => 'wl', 4061 => 'wl', 4253 => 'wl',
    ];
    
    // Determina prefixo baseado no time
    $prefix = ($team == 2) ? 'red_' : 'blue_';
    
    // Busca o nome da classe no mapa
    $className = $classMap[$class_id] ?? null;
    
    if ($className) {
        // Novice não tem variação de time (sem prefixo red_/blue_)
        if ($className === 'novice') {
            return 'assets/images/classRos/novice.png';
        }
        return 'assets/images/classRos/' . $prefix . $className . '.png';
    }
    
    // Fallback para placeholder se classe não mapeada
    return 'assets/images/placeholder.png';
}

/**
 * Retorna nome da classe baseado no class_id
 */
function className($class_id) {
    $classes = [
        0 => 'Novice',
        1 => 'Swordman', 2 => 'Mage', 3 => 'Archer', 4 => 'Acolyte', 5 => 'Merchant', 6 => 'Thief',
        7 => 'Knight', 8 => 'Priest', 9 => 'Wizard', 10 => 'Blacksmith', 11 => 'Hunter', 12 => 'Assassin',
        14 => 'Crusader', 15 => 'Monk', 16 => 'Sage', 17 => 'Rogue', 18 => 'Alchemist', 19 => 'Bard', 20 => 'Dancer',
        4008 => 'Lord Knight', 4009 => 'High Priest', 4010 => 'High Wizard', 4011 => 'Whitesmith',
        4012 => 'Sniper', 4013 => 'Assassin Cross', 4015 => 'Paladin', 4016 => 'Champion',
        4017 => 'Professor', 4018 => 'Stalker', 4019 => 'Creator', 4020 => 'Clown', 4021 => 'Gypsy',
        4054 => 'Rune Knight', 4055 => 'Warlock', 4056 => 'Ranger', 4057 => 'Arch Bishop',
        4058 => 'Mechanic', 4059 => 'Guillotine Cross',
        4060 => 'Rune Knight', 4061 => 'Warlock', 4062 => 'Ranger', 4063 => 'Arch Bishop',
        4064 => 'Mechanic', 4065 => 'Guillotine Cross',
        4066 => 'Royal Guard', 4067 => 'Sorcerer', 4068 => 'Minstrel', 4069 => 'Wanderer',
        4070 => 'Sura', 4071 => 'Genetic', 4072 => 'Shadow Chaser',
        4073 => 'Royal Guard', 4074 => 'Sorcerer', 4075 => 'Minstrel', 4076 => 'Wanderer',
        4077 => 'Sura', 4078 => 'Genetic', 4079 => 'Shadow Chaser',
        4096 => 'Super Novice',
        4190 => 'Star Emperor', 4191 => 'Soul Reaper',
        4252 => 'Dragon Knight', 4253 => 'Arch Mage', 4254 => 'Windhawk', 4255 => 'Cardinal',
        4256 => 'Meister', 4257 => 'Shadow Cross', 4258 => 'Imperial Guard', 4259 => 'Elemental Master',
        4260 => 'Troubadour', 4261 => 'Trouvere', 4262 => 'Inquisitor', 4263 => 'Biolo', 4264 => 'Abyss Chaser',
    ];
    return $classes[$class_id] ?? 'Unknown (' . $class_id . ')';
}

/**
 * Retorna URL do emblema da guild
 */
function guildEmblem($guild_id) {
    if (empty($guild_id) || $guild_id <= 0) {
        return 'assets/images/guild_placeholder.png';
    }
    return 'emblem.php?id=' . (int)$guild_id;
}

/**
 * Retorna nome da classe
 */
function getClassName($class_id) {
    global $JOB_CLASSES;
    return $JOB_CLASSES[$class_id] ?? 'Classe #' . $class_id;
}

/**
 * Retorna cor do time
 */
function getTeamColor($team) {
    global $TEAM_COLORS;
    return $TEAM_COLORS[$team]['color'] ?? '#888888';
}

/**
 * Retorna nome do time
 */
function getTeamName($team) {
    global $TEAM_COLORS;
    return $TEAM_COLORS[$team]['name'] ?? 'Time ' . $team;
}

/**
 * Formata numero grande
 */
function formatNumber($number) {
    return number_format($number ?? 0, 0, ',', '.');
}

/**
 * Formata duracao em segundos para mm:ss
 */
function formatDuration($seconds) {
    $minutes = floor($seconds / 60);
    $secs = $seconds % 60;
    return sprintf('%02d:%02d', $minutes, $secs);
}

/**
 * Formata data/hora
 */
function formatDateTime($datetime, $format = 'd/m/Y H:i') {
    if (empty($datetime)) return '-';
    $dt = new DateTime($datetime);
    return $dt->format($format);
}

/**
 * Formata data
 */
function formatDate($datetime) {
    if (empty($datetime)) return '-';
    $dt = new DateTime($datetime);
    return $dt->format('d/m/Y');
}

/**
 * Calcula K/D ratio
 */
function calculateKDA($kills, $deaths, $assists = 0) {
    $deaths = max(1, $deaths);
    return round($kills / $deaths, 2);
}

/**
 * Calcula APM (A��es Por Minuto)
 * A��es = skills usadas + itens consumidos (exceto requisitos de skills)
 * 
 * @param int $skills_used Total de skills usadas
 * @param int $items_used Total de itens consumidos (j� filtrados)
 * @param int $time_ms Tempo em milissegundos (time_alive para jogador, duration para partida)
 * @return float APM arredondado para 1 casa decimal
 */
function calculateAPM($skills_used, $items_used, $time_ms) {
    // Tempo m�nimo de 1 segundo para evitar divis�o por zero
    $time_minutes = max($time_ms, 1000) / 60000; // ms para minutos
    $total_actions = $skills_used + $items_used;
    return round($total_actions / $time_minutes, 1);
}

/**
 * Calcula APM geral do sistema (soma de todas as partidas)
 * @return float APM m�dio
 */
function calculateGlobalAPM() {
    // Buscar totais de a��es e dura��o de todas as partidas
    $result = db()->fetchOne(
        "SELECT 
            COALESCE(SUM(ms.skills_used), 0) as total_skills,
            COALESCE(SUM(ms.items_used), 0) as total_items,
            COALESCE(SUM(m.duration_seconds), 0) as total_duration_seconds
         FROM arena7x7_match_stats ms
         JOIN arena7x7_matches m ON m.match_id = ms.match_id
         WHERE m.status = 2" // FINISHED
    );
    
    if (!$result || $result['total_duration_seconds'] == 0) {
        return 0;
    }
    
    $total_actions = $result['total_skills'] + $result['total_items'];
    $total_minutes = $result['total_duration_seconds'] / 60;
    
    return round($total_actions / max(1, $total_minutes), 1);
}

/**
 * Calcula APM de um jogador baseado em suas estatísticas
 * Assume média de 5 minutos por partida
 */
function calculatePlayerAPM($totalSkills, $totalItems, $matchesPlayed) {
    if ($matchesPlayed == 0) {
        return 0;
    }
    
    $totalActions = $totalSkills + $totalItems;
    $avgActionsPerMatch = $totalActions / $matchesPlayed;
    $assumedMinutesPerMatch = 5; // Média assumida de 5 minutos por partida
    
    $apm = $avgActionsPerMatch / $assumedMinutesPerMatch;
    
    return round($apm, 1);
}

/**
 * Retorna classe CSS para APM
 */
function getApmClass($apm) {
    if ($apm >= 100) return 'apm-legendary';
    if ($apm >= 60) return 'apm-excellent';
    if ($apm >= 40) return 'apm-good';
    if ($apm >= 20) return 'apm-average';
    return 'apm-poor';
}

/**
 * Calcula taxa de vitoria
 */
function calculateWinRate($wins, $total) {
    if ($total == 0) return 0;
    return round(($wins / $total) * 100, 1);
}

/**
 * Retorna classe CSS para KDA
 */
function getKdaClass($kda) {
    if ($kda >= 5) return 'kda-legendary';
    if ($kda >= 3) return 'kda-excellent';
    if ($kda >= 2) return 'kda-good';
    if ($kda >= 1) return 'kda-average';
    return 'kda-poor';
}

/**
 * Retorna classe CSS para win rate
 */
function getWinRateClass($rate) {
    if ($rate >= 70) return 'winrate-excellent';
    if ($rate >= 55) return 'winrate-good';
    if ($rate >= 45) return 'winrate-average';
    return 'winrate-poor';
}

/**
 * Gera paginacao
 */
function paginate($currentPage, $totalPages, $baseUrl) {
    if ($totalPages <= 1) return '';
    
    $html = '<nav aria-label="Navegacao"><ul class="pagination justify-content-center">';
    
    // Anterior
    if ($currentPage > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl) . '&page=' . ($currentPage - 1) . '">&laquo; Anterior</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo; Anterior</span></li>';
    }
    
    // Paginas
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl) . '&page=1">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $currentPage) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl) . '&page=' . $i . '">' . $i . '</a></li>';
        }
    }
    
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl) . '&page=' . $totalPages . '">' . $totalPages . '</a></li>';
    }
    
    // Proximo
    if ($currentPage < $totalPages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl) . '&page=' . ($currentPage + 1) . '">Proximo &raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Proximo &raquo;</span></li>';
    }
    
    $html .= '</ul></nav>';
    
    return $html;
}

/**
 * Redireciona para outra pagina
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * Define mensagem flash
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Retorna e limpa mensagem flash
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Exibe mensagem flash como HTML
 */
function displayFlash() {
    $flash = getFlash();
    if ($flash) {
        $alertClass = $flash['type'] === 'success' ? 'alert-success' : 
                     ($flash['type'] === 'error' ? 'alert-danger' : 'alert-info');
        echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
        echo e($flash['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>';
        echo '</div>';
    }
}

/**
 * Retorna parametro GET limpo
 */
function getParam($name, $default = null) {
    return isset($_GET[$name]) ? trim($_GET[$name]) : $default;
}

/**
 * Retorna parametro POST limpo
 */
function postParam($name, $default = null) {
    return isset($_POST[$name]) ? trim($_POST[$name]) : $default;
}

/**
 * Retorna inteiro GET
 */
function getInt($name, $default = 0) {
    return isset($_GET[$name]) ? (int)$_GET[$name] : $default;
}

/**
 * Retorna inteiro POST
 */
function postInt($name, $default = 0) {
    return isset($_POST[$name]) ? (int)$_POST[$name] : $default;
}

/**
 * Busca estatisticas gerais de um personagem
 * USA TABELA: arena7x7_ranking
 */
function getPlayerStats($char_id) {
    $sql = "SELECT 
                r.*,
                r.char_name,
                r.total_damage_done as total_damage,
                r.total_healing_done as total_healing,
                r.points as rating_points
            FROM arena7x7_ranking r
            WHERE r.char_id = :char_id";
    
    $result = db()->fetchOne($sql, ['char_id' => $char_id]);
    
    if ($result) {
        // Primeiro tentar buscar classe atual do personagem na tabela char
        $charInfo = db()->fetchOne(
            "SELECT class, base_level FROM `" . TABLE_CHAR . "` WHERE char_id = :char_id",
            ['char_id' => $char_id]
        );
        if ($charInfo) {
            $result['class'] = $charInfo['class'];
            $result['base_level'] = $charInfo['base_level'];
            $result['char_deleted'] = false;
        } else {
            // Personagem deletado - buscar dados historicos do snapshot
            $historicInfo = db()->fetchOne(
                "SELECT job_class as class, base_level 
                 FROM arena7x7_match_players 
                 WHERE char_id = :char_id 
                 ORDER BY match_id DESC LIMIT 1",
                ['char_id' => $char_id]
            );
            if ($historicInfo) {
                $result['class'] = $historicInfo['class'];
                $result['base_level'] = $historicInfo['base_level'];
            } else {
                $result['class'] = 0;
                $result['base_level'] = 0;
            }
            $result['char_deleted'] = true;
        }
    }
    
    return $result;
}

/**
 * Busca top jogadores por pontuacao
 * USA TABELA: arena7x7_ranking
 */
/**
 * Retorna os IDs de classe do RO correspondentes a cada slug de classe da arena.
 * As 13 classes jogáveis no 7x7 são mapeadas aqui.
 */
function getClassIdsBySlug($slugs) {
    // Mapeamento slug → array de class_ids do RO (todas as variações: trans, 4th, etc.)
    $classSlugMap = [
        'ab'     => [4057, 4063, 4255],  // Arch Bishop / Cardinal
        'bio'    => [4071, 4078, 4263],  // Genetic / Biolo
        'gx'     => [4059, 4065, 4257],  // Guillotine Cross / Shadow Cross
        'mecha'  => [4058, 4064, 4256],  // Mechanic / Meister
        'musa'   => [4069, 4076, 4261],  // Wanderer / Trouvere
        'ranger' => [4056, 4062, 4254],  // Ranger / Windhawk
        'rg'     => [4066, 4073, 4258],  // Royal Guard / Imperial Guard
        'rk'     => [4054, 4060, 4252],  // Rune Knight / Dragon Knight
        'sc'     => [4072, 4079, 4264],  // Shadow Chaser / Abyss Chaser
        'shura'  => [4070, 4077, 4262],  // Sura / Inquisitor
        'sorc'   => [4067, 4074, 4259],  // Sorcerer / Elemental Master
        'trova'  => [4068, 4075, 4260],  // Minstrel / Troubadour
        'wl'     => [4055, 4061, 4253],  // Warlock / Arch Mage
    ];
    
    $ids = [];
    foreach ($slugs as $slug) {
        if (isset($classSlugMap[$slug])) {
            $ids = array_merge($ids, $classSlugMap[$slug]);
        }
    }
    return array_unique($ids);
}

function getTopPlayers($limit = 10, $offset = 0, $sortBy = 'rating_points', $sortOrder = 'desc', $classFilter = []) {
    // Mapear campos de ordenação para colunas SQL
    $sortMap = [
        'rating_points' => 'points',
        'matches_played' => 'matches_played',
        'wins' => 'wins',
        'total_kills' => 'total_kills',
        'total_deaths' => 'total_deaths',
        'total_damage' => 'total_damage',
        'avg_damage' => 'avg_damage',
        'total_skills' => 'total_skills',
        'total_items' => 'total_items',
        'win_rate' => 'win_rate',
        'kd_ratio' => 'kd_ratio',
        'apm' => 'apm'
    ];
    
    // Validar campo de ordenação
    $orderColumn = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : 'points';
    
    // Validar direção
    $orderDirection = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
    
    // Montar filtro de classe (se houver)
    $classIds = !empty($classFilter) ? getClassIdsBySlug($classFilter) : [];
    $classWhere = !empty($classIds)
        ? 'AND COALESCE(c.class, mp.job_class) IN (' . implode(',', array_map('intval', $classIds)) . ')'
        : '';
    $classWhereRanking = !empty($classIds)
        ? 'AND COALESCE(c.class, snapshot.job_class, 0) IN (' . implode(',', array_map('intval', $classIds)) . ')'
        : '';

    // VERIFICAR SE HÁ FILTRO-MESTRE ATIVO
    $filterDate = DateFilter::getWhereCondition("m.end_time");
    
    if ($filterDate !== null) {
        // COM FILTRO DE DATA: Recalcular estatísticas apenas do período selecionado
        $sql = "SELECT 
                    mp.char_id,
                    mp.char_name,
                    COALESCE(c.class, mp.job_class) as class,
                    COALESCE(c.base_level, mp.base_level) as base_level,
                    COUNT(DISTINCT m.match_id) as matches_played,
                    SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) as wins,
                    SUM(CASE WHEN m.winner_team != mp.team AND m.winner_team != 0 THEN 1 ELSE 0 END) as losses,
                    SUM(CASE WHEN m.winner_team = 0 THEN 1 ELSE 0 END) as ties,
                    SUM(CASE WHEN m.winner_team = mp.team THEN 25 WHEN m.winner_team = 0 THEN 10 ELSE 0 END) as points,
                    SUM(CASE WHEN m.winner_team = mp.team THEN 25 WHEN m.winner_team = 0 THEN 10 ELSE 0 END) as rating_points,
                    COALESCE(SUM(ms.kills), 0) as total_kills,
                    COALESCE(SUM(ms.deaths), 0) as total_deaths,
                    COALESCE(SUM(ms.assists), 0) as total_assists,
                    COALESCE(SUM(ms.damage_done), 0) as total_damage,
                    COALESCE(SUM(ms.healing_done), 0) as total_healing,
                    COALESCE(SUM(ms.skills_used), 0) as total_skills,
                    COALESCE(SUM(ms.items_used), 0) as total_items,
                    COALESCE(SUM(ms.damage_done) / NULLIF(COUNT(DISTINCT m.match_id), 0), 0) as avg_damage,
                    COALESCE(SUM(ms.kills) / NULLIF(SUM(ms.deaths), 0), 0) as kd_ratio,
                    COALESCE(100.0 * SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) / NULLIF(COUNT(DISTINCT m.match_id), 0), 0) as win_rate,
                    COALESCE(AVG((ms.skills_used + ms.items_used) / GREATEST((ms.time_alive / 60000.0), 0.0167)), 0) as apm
                FROM arena7x7_match_players mp
                JOIN arena7x7_matches m ON m.match_id = mp.match_id
                LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = mp.char_id
                LEFT JOIN arena7x7_match_stats ms ON ms.match_id = mp.match_id AND ms.char_id = mp.char_id
                WHERE m.status = 2 AND $filterDate $classWhere
                GROUP BY mp.char_id, mp.char_name, COALESCE(c.class, mp.job_class), COALESCE(c.base_level, mp.base_level)
                HAVING matches_played > 0
                ORDER BY {$orderColumn} {$orderDirection}, points DESC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        
        return db()->fetchAll($sql);
    } else {
        // SEM FILTRO DE DATA: Usar tabela de ranking (mais rápido)
        // JOIN robusto para classe: INNER JOIN no MAX(match_id) por char (evita tupla que falha com volume)
        $classJoin = "LEFT JOIN (
                    SELECT mp2.char_id, mp2.job_class, mp2.base_level
                    FROM arena7x7_match_players mp2
                    INNER JOIN (
                        SELECT char_id, MAX(match_id) as max_match_id
                        FROM arena7x7_match_players
                        GROUP BY char_id
                    ) latest ON latest.char_id = mp2.char_id AND latest.max_match_id = mp2.match_id
               ) mp_last ON mp_last.char_id = r.char_id";

        $classWhereRanking = !empty($classIds)
            ? 'AND COALESCE(c.class, mp_last.job_class, 0) IN (' . implode(',', array_map('intval', $classIds)) . ')'
            : '';

        $sql = "SELECT 
                    r.*,
                    r.char_name,
                    r.points as rating_points,
                    r.total_damage_done as total_damage,
                    r.total_healing_done as total_healing,
                    COALESCE(r.total_skills_used, 0) as total_skills,
                    COALESCE(r.total_items_used, 0) as total_items,
                    r.ties,
                    COALESCE(c.class, mp_last.job_class, 0) as class,
                    COALESCE(c.base_level, mp_last.base_level, 0) as base_level,
                    (r.wins * 100.0 / NULLIF(r.matches_played, 0)) as win_rate,
                    (r.total_kills * 1.0 / NULLIF(r.total_deaths, 0)) as kd_ratio,
                    (r.total_damage_done * 1.0 / NULLIF(r.matches_played, 0)) as avg_damage,
                    COALESCE((
                        SELECT ROUND(
                            (SUM(ms.skills_used) + SUM(ms.items_used)) / 
                            GREATEST((SUM(ms.time_alive) / 60000.0), 0.0167), 1
                        )
                        FROM arena7x7_match_stats ms
                        WHERE ms.char_id = r.char_id
                    ), 0) as apm
                FROM arena7x7_ranking r
                LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = r.char_id
                {$classJoin}
                WHERE r.matches_played > 0 $classWhereRanking
                ORDER BY {$orderColumn} {$orderDirection}, r.points DESC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        
        return db()->fetchAll($sql);
    }
}

/**
 * Conta total de jogadores com partidas
 */
function countPlayersWithMatches($classFilter = []) {
    $filterDate = DateFilter::getWhereCondition("m.end_time");

    // Montar filtro de classe
    $classIds = !empty($classFilter) ? getClassIdsBySlug($classFilter) : [];
    $classWhere = !empty($classIds)
        ? 'AND COALESCE(c.class, mp.job_class) IN (' . implode(',', array_map('intval', $classIds)) . ')'
        : '';
    $classWhereRanking = !empty($classIds)
        ? 'AND COALESCE(c.class, snapshot.job_class, 0) IN (' . implode(',', array_map('intval', $classIds)) . ')'
        : '';
    
    if ($filterDate !== null) {
        // Quando há filtro de data, contar apenas jogadores que jogaram naquela data
        $sql = "SELECT COUNT(DISTINCT mp.char_id) 
                FROM arena7x7_match_players mp
                JOIN arena7x7_matches m ON mp.match_id = m.match_id
                LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = mp.char_id
                WHERE m.status = 2 AND {$filterDate} $classWhere";
        return db()->fetchColumn($sql);
    }
    
    if (!empty($classIds)) {
        // Sem filtro de data mas com filtro de classe: contar via JOIN com char + snapshot robusto
        $sql = "SELECT COUNT(DISTINCT r.char_id)
                FROM arena7x7_ranking r
                LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = r.char_id
                LEFT JOIN (
                    SELECT mp2.char_id, mp2.job_class
                    FROM arena7x7_match_players mp2
                    INNER JOIN (
                        SELECT char_id, MAX(match_id) as max_match_id
                        FROM arena7x7_match_players
                        GROUP BY char_id
                    ) latest ON latest.char_id = mp2.char_id AND latest.max_match_id = mp2.match_id
                ) mp_last ON mp_last.char_id = r.char_id
                WHERE r.matches_played > 0
                  AND COALESCE(c.class, mp_last.job_class, 0) IN (" . implode(',', array_map('intval', $classIds)) . ")";
        return db()->fetchColumn($sql);
    }
    
    // Sem filtros: usar a tabela de ranking diretamente
    $sql = "SELECT COUNT(*) FROM arena7x7_ranking WHERE matches_played > 0";
    return db()->fetchColumn($sql);
}

/**
 * Busca partidas recentes
 * USA TABELA: arena7x7_matches (colunas blue_score, red_score, blue_guild_name, red_guild_name)
 */
function getRecentMatches($limit = 10, $offset = 0, $filters = []) {
    $where = ['m.status = 2'];
    $params = [];
    
    // APLICAR FILTRO-MESTRE
    $dateWhere = DateFilter::getWhereCondition('start_time', 'm');
    if ($dateWhere) {
        $where[] = $dateWhere;
    }
    
    if (!empty($filters['date_from'])) {
        $where[] = "m.start_time >= :date_from";
        $params['date_from'] = $filters['date_from'] . ' 00:00:00';
    }
    
    if (!empty($filters['date_to'])) {
        $where[] = "m.start_time <= :date_to";
        $params['date_to'] = $filters['date_to'] . ' 23:59:59';
    }
    
    if (!empty($filters['char_id'])) {
        $where[] = "m.match_id IN (SELECT match_id FROM arena7x7_match_players WHERE char_id = :char_id)";
        $params['char_id'] = $filters['char_id'];
    }
    
    if (!empty($filters['guild_id'])) {
        $where[] = "(m.blue_guild_id = :guild_id OR m.red_guild_id = :guild_id2)";
        $params['guild_id'] = $filters['guild_id'];
        $params['guild_id2'] = $filters['guild_id'];
    }
    
    $whereStr = implode(' AND ', $where);
    
    $sql = "SELECT m.*,
                   m.blue_score as team_blue_score,
                   m.red_score as team_red_score,
                   m.blue_guild_id,
                   m.red_guild_id,
                   COALESCE(NULLIF(m.blue_guild_name, ''), 'Time Azul') as blue_guild_name,
                   COALESCE(NULLIF(m.red_guild_name, ''), 'Time Vermelho') as red_guild_name
            FROM arena7x7_matches m
            WHERE $whereStr
            ORDER BY m.start_time DESC
            LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
    
    return db()->fetchAll($sql, $params);
}

/**
 * Conta partidas com filtros
 */
function countMatches($filters = []) {
    $where = ['m.status = 2'];
    $params = [];
    
    // APLICAR FILTRO-MESTRE
    $dateWhere = DateFilter::getWhereCondition('start_time', 'm');
    if ($dateWhere) {
        $where[] = $dateWhere;
    }
    
    if (!empty($filters['date_from'])) {
        $where[] = "m.start_time >= :date_from";
        $params['date_from'] = $filters['date_from'] . ' 00:00:00';
    }
    
    if (!empty($filters['date_to'])) {
        $where[] = "m.start_time <= :date_to";
        $params['date_to'] = $filters['date_to'] . ' 23:59:59';
    }
    
    if (!empty($filters['char_id'])) {
        $where[] = "m.match_id IN (SELECT match_id FROM arena7x7_match_players WHERE char_id = :char_id)";
        $params['char_id'] = $filters['char_id'];
    }
    
    if (!empty($filters['guild_id'])) {
        $where[] = "(m.blue_guild_id = :guild_id OR m.red_guild_id = :guild_id2)";
        $params['guild_id'] = $filters['guild_id'];
        $params['guild_id2'] = $filters['guild_id'];
    }
    
    $whereStr = implode(' AND ', $where);
    
    $sql = "SELECT COUNT(*) FROM arena7x7_matches m WHERE $whereStr";
    return db()->fetchColumn($sql, $params);
}

/**
 * Busca detalhes de uma partida
 * Inclui nomes das guilds dos times
 */
function getMatchDetails($match_id) {
    $sql = "SELECT m.*,
                   m.blue_score as team_blue_score,
                   m.red_score as team_red_score,
                   COALESCE(NULLIF(m.blue_guild_name, ''), 'Time Azul') as blue_guild_name,
                   COALESCE(NULLIF(m.red_guild_name, ''), 'Time Vermelho') as red_guild_name
            FROM arena7x7_matches m 
            WHERE m.match_id = :match_id";
    return db()->fetchOne($sql, ['match_id' => $match_id]);
}

/**
 * Busca jogadores de uma partida com estatisticas
 * USA TABELAS: arena7x7_match_players + arena7x7_match_stats
 */
function getMatchPlayers($match_id) {
    $sql = "SELECT 
                mp.char_id,
                mp.char_name,
                mp.team,
                mp.job_class as class,
                mp.base_level,
                mp.is_winner,
                COALESCE(mp.guild_id, 0) as guild_id,
                COALESCE(mp.guild_name, '') as guild_name,
                COALESCE(ms.kills, 0) as kills,
                COALESCE(ms.deaths, 0) as deaths,
                COALESCE(ms.assists, 0) as assists,
                COALESCE(ms.damage_done, 0) as total_damage,
                COALESCE(ms.healing_done, 0) as total_healing,
                COALESCE(ms.damage_received, 0) as damage_taken,
                COALESCE(ms.skills_used, 0) as skills_used,
                COALESCE(ms.items_used, 0) as items_used,
                COALESCE(ms.time_alive, 0) as time_alive
            FROM arena7x7_match_players mp
            LEFT JOIN arena7x7_match_stats ms ON ms.match_id = mp.match_id AND ms.char_id = mp.char_id
            WHERE mp.match_id = :match_id
            ORDER BY mp.team, ms.damage_done DESC";
    
    return db()->fetchAll($sql, ['match_id' => $match_id]);
}

/**
 * Busca kills de uma partida
 * USA TABELA: arena7x7_kill_log (nova tabela com nomes) ou arena7x7_kills (antiga)
 */
function getMatchKills($match_id) {
    // Usar diretamente a tabela arena7x7_kills que � populada pelo C++
    // Usa LEFT JOIN e snapshot para funcionar com chars deletados
    $sql = "SELECT 
                k.id,
                k.match_id,
                k.killer_id,
                COALESCE(killer.name, mp_killer.char_name, 'Desconhecido') as killer_name,
                k.victim_id,
                COALESCE(victim.name, mp_victim.char_name, 'Desconhecido') as victim_name,
                k.kill_skill_id,
                COALESCE(ss.skill_name, CASE 
                    WHEN k.kill_skill_id > 0 THEN CONCAT('Skill #', k.kill_skill_id)
                    ELSE NULL
                END) as skill_name,
                COALESCE(k.kill_damage, 0) as final_damage,
                k.assist1_id,
                COALESCE(a1.name, mp_a1.char_name) as assist1_name,
                k.assist2_id,
                COALESCE(a2.name, mp_a2.char_name) as assist2_name,
                k.timestamp
            FROM arena7x7_kills k
            LEFT JOIN `" . TABLE_CHAR . "` killer ON killer.char_id = k.killer_id
            LEFT JOIN `" . TABLE_CHAR . "` victim ON victim.char_id = k.victim_id
            LEFT JOIN `" . TABLE_CHAR . "` a1 ON a1.char_id = k.assist1_id
            LEFT JOIN `" . TABLE_CHAR . "` a2 ON a2.char_id = k.assist2_id
            LEFT JOIN arena7x7_match_players mp_killer ON mp_killer.match_id = k.match_id AND mp_killer.char_id = k.killer_id
            LEFT JOIN arena7x7_match_players mp_victim ON mp_victim.match_id = k.match_id AND mp_victim.char_id = k.victim_id
            LEFT JOIN arena7x7_match_players mp_a1 ON mp_a1.match_id = k.match_id AND mp_a1.char_id = k.assist1_id
            LEFT JOIN arena7x7_match_players mp_a2 ON mp_a2.match_id = k.match_id AND mp_a2.char_id = k.assist2_id
            LEFT JOIN arena7x7_skill_summary ss ON ss.match_id = k.match_id 
                AND ss.char_id = k.killer_id 
                AND ss.skill_id = k.kill_skill_id
            WHERE k.match_id = :match_id
            ORDER BY k.id ASC";
    
    return db()->fetchAll($sql, ['match_id' => $match_id]);
}

/**
 * Busca skills usadas em uma partida com detalhes do alvo
 * USA TABELA: arena7x7_skill_summary (nova) ou arena7x7_damage_by_skill (antiga)
 */
function getMatchSkills($match_id) {
    // Primeiro tentar a nova tabela skill_summary
    $sql = "SELECT 
                ss.skill_id,
                ss.skill_name,
                ss.char_id,
                ss.char_name,
                ss.total_damage as damage_dealt,
                ss.use_count as times_used,
                ss.total_hits as hit_count,
                ss.kills_with_skill as kill_count
            FROM arena7x7_skill_summary ss
            WHERE ss.match_id = :match_id
            ORDER BY ss.use_count DESC, ss.total_damage DESC
            LIMIT 100";
    
    $result = db()->fetchAll($sql, ['match_id' => $match_id]);
    
    // Se nao houver dados, tentar a tabela antiga
    // Usa LEFT JOIN e snapshot para funcionar com chars deletados
    if (empty($result)) {
        $sql = "SELECT 
                    ds.skill_id,
                    ds.skill_name,
                    ds.char_id,
                    COALESCE(c.name, mp.char_name, 'Desconhecido') as char_name,
                    ds.total_damage as damage_dealt,
                    ds.hit_count as times_used,
                    ds.kill_count
                FROM arena7x7_damage_by_skill ds
                LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = ds.char_id
                LEFT JOIN arena7x7_match_players mp ON mp.match_id = ds.match_id AND mp.char_id = ds.char_id
                WHERE ds.match_id = :match_id
                ORDER BY ds.hit_count DESC, ds.total_damage DESC
                LIMIT 100";
        
        $result = db()->fetchAll($sql, ['match_id' => $match_id]);
    }
    
    return $result;
}

/**
 * Busca log detalhado de skills com dano por target
 * USA TABELA: arena7x7_skill_log (nova)
 */
function getMatchSkillLog($match_id) {
    $sql = "SELECT 
                sl.caster_id,
                sl.caster_name,
                sl.target_id,
                sl.target_name,
                sl.skill_id,
                sl.skill_name,
                sl.skill_level,
                sl.damage,
                sl.hits,
                sl.is_critical,
                sl.is_kill,
                sl.timestamp
            FROM arena7x7_skill_log sl
            WHERE sl.match_id = :match_id
            ORDER BY sl.timestamp ASC";
    
    return db()->fetchAll($sql, ['match_id' => $match_id]);
}

/**
 * Busca dano agregado por alvo
 * USA TABELA: arena7x7_damage_by_target (nova)
 * Usa snapshot para funcionar com chars deletados
 */
function getMatchDamageByTarget($match_id) {
    $sql = "SELECT 
                dt.attacker_id,
                COALESCE(NULLIF(dt.attacker_name, ''), ca.name, mpa.char_name, 'Desconhecido') as attacker_name,
                dt.target_id,
                COALESCE(NULLIF(dt.target_name, ''), ct.name, mpt.char_name, 'Desconhecido') as target_name,
                dt.skill_damage,
                dt.normal_damage,
                dt.total_damage
            FROM arena7x7_damage_by_target dt
            LEFT JOIN `" . TABLE_CHAR . "` ca ON ca.char_id = dt.attacker_id
            LEFT JOIN `" . TABLE_CHAR . "` ct ON ct.char_id = dt.target_id
            LEFT JOIN arena7x7_match_players mpa ON mpa.match_id = dt.match_id AND mpa.char_id = dt.attacker_id
            LEFT JOIN arena7x7_match_players mpt ON mpt.match_id = dt.match_id AND mpt.char_id = dt.target_id
            WHERE dt.match_id = :match_id
            ORDER BY dt.total_damage DESC";
    
    return db()->fetchAll($sql, ['match_id' => $match_id]);
}

/**
 * Busca ataques normais de uma partida
 * USA TABELA: arena7x7_attack_log (nova)
 */
function getMatchAttacks($match_id) {
    $sql = "SELECT 
                al.attacker_id,
                al.attacker_name,
                al.target_id,
                al.target_name,
                al.total_damage,
                al.hit_count,
                al.critical_count,
                al.miss_count
            FROM arena7x7_attack_log al
            WHERE al.match_id = :match_id
            ORDER BY al.total_damage DESC";
    
    return db()->fetchAll($sql, ['match_id' => $match_id]);
}

/**
 * Busca itens consumidos em uma partida
 * USA TABELA: arena7x7_item_summary ou arena7x7_item_log (nova)
 */
function getMatchItems($match_id) {
    // Primeiro tentar item_summary
    $sql = "SELECT 
                isu.char_id,
                isu.char_name,
                isu.item_id,
                isu.item_name,
                isu.item_type,
                isu.total_amount as amount
            FROM arena7x7_item_summary isu
            WHERE isu.match_id = :match_id
            ORDER BY isu.char_name, isu.item_type, isu.total_amount DESC";
    
    $result = db()->fetchAll($sql, ['match_id' => $match_id]);
    
    // Se não houver dados, tentar item_log
    if (empty($result)) {
        $sql = "SELECT 
                    il.char_id,
                    il.char_name,
                    il.item_id,
                    il.item_name,
                    il.item_type,
                    SUM(il.amount) as amount
                FROM arena7x7_item_log il
                WHERE il.match_id = :match_id
                GROUP BY il.char_id, il.char_name, il.item_id, il.item_name, il.item_type
                ORDER BY il.char_name, il.item_type, amount DESC";
        
        $result = db()->fetchAll($sql, ['match_id' => $match_id]);
    }
    
    return $result;
}

/**
 * Busca curas de uma partida
 * USA TABELA: arena7x7_heal_log (nova) ou arena7x7_support_by_target (antiga)
 */
function getMatchHeals($match_id) {
    // Primeiro tentar a nova tabela heal_log
    $sql = "SELECT 
                hl.healer_id,
                hl.healer_name,
                hl.target_id,
                hl.target_name,
                hl.skill_id,
                hl.skill_name,
                hl.heal_amount
            FROM arena7x7_heal_log hl
            WHERE hl.match_id = :match_id
            ORDER BY hl.heal_amount DESC
            LIMIT 50";
    
    $result = db()->fetchAll($sql, ['match_id' => $match_id]);
    
    // Se nao houver dados, tentar a tabela antiga
    // Usa LEFT JOIN e snapshot para funcionar com chars deletados
    if (empty($result)) {
        $sql = "SELECT 
                    st.caster_id as healer_id,
                    st.target_id,
                    st.total_healing as heal_amount,
                    COALESCE(healer.name, mph.char_name, 'Desconhecido') as healer_name,
                    COALESCE(target.name, mpt.char_name, 'Desconhecido') as target_name,
                    0 as skill_id,
                    '' as skill_name
                FROM arena7x7_support_by_target st
                LEFT JOIN `" . TABLE_CHAR . "` healer ON healer.char_id = st.caster_id
                LEFT JOIN `" . TABLE_CHAR . "` target ON target.char_id = st.target_id
                LEFT JOIN arena7x7_match_players mph ON mph.match_id = st.match_id AND mph.char_id = st.caster_id
                LEFT JOIN arena7x7_match_players mpt ON mpt.match_id = st.match_id AND mpt.char_id = st.target_id
                WHERE st.match_id = :match_id AND st.total_healing > 0
                ORDER BY st.total_healing DESC
                LIMIT 50";
        
        $result = db()->fetchAll($sql, ['match_id' => $match_id]);
    }
    
    return $result;
}

/**
 * Busca assistencias de uma partida
 * USA dados da tabela arena7x7_kills (assist1_id, assist2_id, assist3_id)
 * Usa LEFT JOIN e snapshot para funcionar com chars deletados
 */
function getMatchAssists($match_id) {
    // Buscar kills que tem assists
    $sql = "SELECT 
                k.killer_id,
                k.victim_id,
                k.assist1_id,
                k.assist2_id,
                k.assist3_id,
                k.timestamp as assist_time,
                COALESCE(killer.name, mpk.char_name, 'Desconhecido') as killer_name,
                COALESCE(victim.name, mpv.char_name, 'Desconhecido') as victim_name
            FROM arena7x7_kills k
            LEFT JOIN `" . TABLE_CHAR . "` killer ON killer.char_id = k.killer_id
            LEFT JOIN `" . TABLE_CHAR . "` victim ON victim.char_id = k.victim_id
            LEFT JOIN arena7x7_match_players mpk ON mpk.match_id = k.match_id AND mpk.char_id = k.killer_id
            LEFT JOIN arena7x7_match_players mpv ON mpv.match_id = k.match_id AND mpv.char_id = k.victim_id
            WHERE k.match_id = :match_id 
              AND (k.assist1_id IS NOT NULL OR k.assist2_id IS NOT NULL OR k.assist3_id IS NOT NULL)
            ORDER BY k.timestamp ASC";
    
    $kills = db()->fetchAll($sql, ['match_id' => $match_id]);
    
    // Transformar em lista de assists
    $assists = [];
    foreach ($kills as $kill) {
        foreach (['assist1_id', 'assist2_id', 'assist3_id'] as $assistField) {
            if (!empty($kill[$assistField])) {
                // Primeiro tentar buscar na tabela char, depois no snapshot
                $assistName = db()->fetchColumn(
                    "SELECT COALESCE(c.name, mp.char_name) 
                     FROM arena7x7_match_players mp 
                     LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = mp.char_id 
                     WHERE mp.match_id = :match_id AND mp.char_id = :id",
                    ['match_id' => $match_id, 'id' => $kill[$assistField]]
                );
                $assists[] = [
                    'assistant_id' => $kill[$assistField],
                    'assistant_name' => $assistName ?? 'Desconhecido',
                    'killer_id' => $kill['killer_id'],
                    'killer_name' => $kill['killer_name'],
                    'victim_id' => $kill['victim_id'],
                    'victim_name' => $kill['victim_name'],
                    'assist_time' => $kill['assist_time']
                ];
            }
        }
    }
    
    return $assists;
}

/**
 * Busca historico de partidas de um jogador
 */
function getPlayerMatchHistory($char_id, $limit = 20, $offset = 0) {
    $sql = "SELECT 
                m.match_id,
                m.start_time,
                m.end_time,
                m.duration,
                m.winner_team,
                m.blue_score as team_blue_score,
                m.red_score as team_red_score,
                m.map_name,
                mp.team,
                mp.is_winner,
                COALESCE(ms.kills, 0) as kills,
                COALESCE(ms.deaths, 0) as deaths,
                COALESCE(ms.assists, 0) as assists,
                COALESCE(ms.damage_done, 0) as total_damage,
                COALESCE(ms.healing_done, 0) as total_healing
            FROM arena7x7_match_players mp
            JOIN arena7x7_matches m ON m.match_id = mp.match_id
            LEFT JOIN arena7x7_match_stats ms ON ms.match_id = mp.match_id AND ms.char_id = mp.char_id
            WHERE mp.char_id = :char_id
            ORDER BY m.start_time DESC
            LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
    
    return db()->fetchAll($sql, ['char_id' => $char_id]);
}

/**
 * Conta partidas de um jogador
 */
function countPlayerMatches($char_id) {
    $sql = "SELECT COUNT(*) FROM arena7x7_match_players WHERE char_id = :char_id";
    return db()->fetchColumn($sql, ['char_id' => $char_id]);
}

/**
 * Busca jogadores por nome
 */
function searchPlayers($name, $limit = 20) {
    $sql = "SELECT 
                r.*,
                r.points as rating_points,
                r.total_damage_done as total_damage,
                r.total_healing_done as total_healing,
                c.class,
                c.base_level
            FROM arena7x7_ranking r
            LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = r.char_id
            WHERE r.char_name LIKE :name
            ORDER BY r.points DESC
            LIMIT " . (int)$limit;
    
    return db()->fetchAll($sql, ['name' => '%' . $name . '%']);
}

/**
 * Busca dados do personagem logado
 * USA: arena7x7_ranking
 */
function getMyCharacters($account_id) {
    $sql = "SELECT 
                c.char_id,
                c.name as char_name,
                c.class,
                c.base_level,
                COALESCE(r.points, 1000) as rating_points,
                COALESCE(r.matches_played, 0) as matches_played,
                COALESCE(r.wins, 0) as wins,
                COALESCE(r.losses, 0) as losses,
                COALESCE(r.total_kills, 0) as total_kills,
                COALESCE(r.total_deaths, 0) as total_deaths,
                COALESCE(r.total_assists, 0) as total_assists,
                COALESCE(r.total_damage_done, 0) as total_damage,
                COALESCE(r.total_healing_done, 0) as total_healing
            FROM `" . TABLE_CHAR . "` c
            LEFT JOIN arena7x7_ranking r ON r.char_id = c.char_id
            WHERE c.account_id = :account_id
            ORDER BY r.points DESC, c.base_level DESC";
    
    return db()->fetchAll($sql, ['account_id' => $account_id]);
}

/**
 * Ranking por classe
 * USA TABELA: arena7x7_ranking_by_class
 */
function getRankingByClass($class_id = null, $limit = 10, $offset = 0) {
    if ($class_id) {
        $sql = "SELECT 
                    rbc.*,
                    c.name as char_name,
                    c.base_level
                FROM arena7x7_ranking_by_class rbc
                JOIN `" . TABLE_CHAR . "` c ON c.char_id = rbc.char_id
                WHERE rbc.job_class = :class_id
                ORDER BY rbc.points DESC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        return db()->fetchAll($sql, ['class_id' => $class_id]);
    }
    
    // Top de cada classe
    $sql = "SELECT 
                rbc.*,
                c.name as char_name,
                c.base_level
            FROM arena7x7_ranking_by_class rbc
            JOIN `" . TABLE_CHAR . "` c ON c.char_id = rbc.char_id
            INNER JOIN (
                SELECT job_class, MAX(points) as max_points
                FROM arena7x7_ranking_by_class
                GROUP BY job_class
            ) top ON rbc.job_class = top.job_class AND rbc.points = top.max_points
            ORDER BY rbc.points DESC
            LIMIT " . (int)$limit;
    
    return db()->fetchAll($sql);
}

/**
 * Busca estatisticas globais
 */
function getGlobalStats() {
    $stats = [];
    
    // Total de partidas
    $stats['total_matches'] = db()->fetchColumn("SELECT COUNT(*) FROM arena7x7_matches") ?? 0;
    
    // Total de jogadores unicos
    $stats['total_players'] = db()->fetchColumn("SELECT COUNT(*) FROM arena7x7_ranking WHERE matches_played > 0") ?? 0;
    
    // Total de kills
    $stats['total_kills'] = db()->fetchColumn("SELECT COUNT(*) FROM arena7x7_kills") ?? 0;
    
    // Maior dano em uma partida
    $stats['max_damage'] = db()->fetchColumn("SELECT MAX(damage_done) FROM arena7x7_match_stats") ?? 0;
    
    // Maior heal em uma partida
    $stats['max_healing'] = db()->fetchColumn("SELECT MAX(healing_done) FROM arena7x7_match_stats") ?? 0;
    
    // Top killer
    $topKiller = db()->fetchOne("SELECT char_name, total_kills FROM arena7x7_ranking ORDER BY total_kills DESC LIMIT 1");
    $stats['top_killer'] = $topKiller['char_name'] ?? '-';
    $stats['top_killer_count'] = $topKiller['total_kills'] ?? 0;
    
    // Top healer
    $topHealer = db()->fetchOne("SELECT char_name, total_healing_done FROM arena7x7_ranking ORDER BY total_healing_done DESC LIMIT 1");
    $stats['top_healer'] = $topHealer['char_name'] ?? '-';
    $stats['top_healer_amount'] = $topHealer['total_healing_done'] ?? 0;
    
    return $stats;
}

/**
 * Busca temporadas
 * USA TABELA: arena7x7_seasons
 */
function getSeasons() {
    $sql = "SELECT * FROM arena7x7_seasons ORDER BY season_id DESC";
    return db()->fetchAll($sql);
}

/**
 * Busca temporada atual
 */
function getCurrentSeason() {
    $sql = "SELECT * FROM arena7x7_seasons WHERE status = 'active' ORDER BY season_id DESC LIMIT 1";
    return db()->fetchOne($sql);
}

/**
 * Busca ranking de uma temporada especifica
 */
function getSeasonRanking($season_id = null, $limit = 10, $offset = 0) {
    if ($season_id === null) {
        $currentSeason = getCurrentSeason();
        $season_id = $currentSeason ? $currentSeason['season_id'] : 1;
    }
    
    $sql = "SELECT 
                r.*,
                r.points as rating_points,
                r.total_damage_done as total_damage,
                r.total_healing_done as total_healing,
                c.class,
                c.base_level
            FROM arena7x7_ranking r
            LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = r.char_id
            WHERE r.matches_played > 0
            ORDER BY r.points DESC
            LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
    
    return db()->fetchAll($sql);
}

/**
 * Busca jogadores para o perfil com detalhes extras
 */
function getPlayerProfile($char_id) {
    $player = getPlayerStats($char_id);
    if (!$player) return null;
    
    // Adicionar estatisticas extras
    $player['win_rate'] = calculateWinRate($player['wins'] ?? 0, $player['matches_played'] ?? 0);
    $player['kda'] = calculateKDA(
        $player['total_kills'] ?? 0, 
        $player['total_deaths'] ?? 0, 
        $player['total_assists'] ?? 0
    );
    
    // Buscar posicao no ranking
    $sql = "SELECT COUNT(*) + 1 as position 
            FROM arena7x7_ranking 
            WHERE points > (SELECT points FROM arena7x7_ranking WHERE char_id = :char_id)";
    $rankPos = db()->fetchOne($sql, ['char_id' => $char_id]);
    $player['rank_position'] = $rankPos['position'] ?? 1;
    
    // Ultimas 5 partidas
    $player['recent_matches'] = getPlayerMatchHistory($char_id, 5);
    
    // Skills mais usadas (se houver dados)
    $sql = "SELECT 
                ds.skill_id,
                ds.skill_name,
                SUM(ds.total_damage) as total_damage,
                SUM(ds.hit_count) as times_used,
                SUM(ds.kill_count) as kills_with_skill
            FROM arena7x7_damage_by_skill ds
            JOIN arena7x7_match_players mp ON mp.match_id = ds.match_id AND mp.char_id = ds.char_id
            WHERE ds.char_id = :char_id
            GROUP BY ds.skill_id, ds.skill_name
            ORDER BY total_damage DESC
            LIMIT 10";
    $player['top_skills'] = db()->fetchAll($sql, ['char_id' => $char_id]);
    
    return $player;
}

/**
 * Verifica se usuario tem permissao de admin
 */
function isAdmin() {
    // Por enquanto, sem sistema de admin
    return false;
}

/**
 * Gera token CSRF
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida token CSRF
 */
function validateCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Retorna campo hidden com token CSRF
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . e(generateCsrfToken()) . '">';
}
function getArenaName($map_name) {
    $arenas = [
        'ros2024' => 'Arena 01',
        'ros2025_1' => 'Arena 02 - GH',
        'ros2025_2' => 'Arena 03 - Niff',
        'ros2025_3' => 'Arena 04 - Brazilis',
        'ros2025_4' => 'Arena 05 - Ayothaya',
        'ros2025_5' => 'Arena 06 - Bio',
        'ros2025_6' => 'Arena 07 - Toy',
    ];
    return $arenas[$map_name] ?? $map_name;
}
/**
 * Busca estatísticas gerais do dashboard (COM FILTRO-MESTRE)
 */
function getDashboardStats() {
    $dateWhere = DateFilter::getWhereCondition('start_time', 'm');
    $whereClause = "m.status = 2";
    if ($dateWhere) {
        $whereClause .= " AND " . $dateWhere;
    }
    
    // Buscar total de partidas e jogadores
    $sql = "SELECT 
                COUNT(DISTINCT m.match_id) as total_matches,
                COUNT(DISTINCT mp.char_id) as total_players,
                COALESCE(SUM(ms.kills), 0) as total_kills,
                COALESCE(SUM(ms.skills_used), 0) as total_skills,
                COALESCE(SUM(ms.items_used), 0) as total_items,
                COALESCE(SUM(ms.time_alive), 0) as total_time_alive_ms
            FROM arena7x7_matches m
            LEFT JOIN arena7x7_match_players mp ON m.match_id = mp.match_id
            LEFT JOIN arena7x7_match_stats ms ON m.match_id = ms.match_id AND mp.char_id = ms.char_id
            WHERE {$whereClause}";
    
    $result = db()->fetchOne($sql);
    
    // Calcular m�dia de kills por partida (n�o por jogador)
    $avgKills = ($result['total_matches'] > 0) 
        ? round($result['total_kills'] / $result['total_matches'], 1) 
        : 0;
    
    // Calcular APM global baseado em time_alive
    $totalTimeAliveMinutes = $result['total_time_alive_ms'] / 60000;
    $avgAPM = ($totalTimeAliveMinutes > 0)
        ? round(($result['total_skills'] + $result['total_items']) / $totalTimeAliveMinutes, 1)
        : 0;
    
    return [
        'total_matches' => $result['total_matches'],
        'total_players' => $result['total_players'],
        'avg_kills' => $avgKills,
        'avg_apm' => $avgAPM
    ];
}

/**
 * Busca top guildas (COM FILTRO-MESTRE)
 */
function getTopGuilds($limit = 10, $offset = 0, $sortBy = 'points', $sortOrder = 'desc') {
    $sortMap = [
        'points' => 'points',
        'matches_played' => 'matches_played',
        'wins' => 'wins',
        'total_kills' => 'total_kills',
        'total_deaths' => 'total_deaths',
        'total_damage' => 'total_damage',
        'active_players' => 'active_players',
        'win_rate' => 'win_rate'
    ];
    
    $orderColumn = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : 'points';
    $orderDirection = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
    
    // VERIFICAR FILTRO-MESTRE
    $filterDate = DateFilter::getWhereCondition("m.end_time");
    $dateWhere = $filterDate ? "AND $filterDate" : "";
    
    $sql = "SELECT 
                combined.guild_id,
                combined.guild_name,
                SUM(combined.wins) as wins,
                SUM(combined.losses) as losses,
                SUM(combined.ties) as ties,
                SUM(combined.matches_played) as matches_played,
                SUM(combined.points) as points,
                MAX(combined.last_match) as last_match,
                g.emblem_len,
                COALESCE(stats.total_kills, 0) as total_kills,
                COALESCE(stats.total_deaths, 0) as total_deaths,
                COALESCE(stats.total_assists, 0) as total_assists,
                COALESCE(stats.total_damage, 0) as total_damage,
                COALESCE(stats.active_players, 0) as active_players,
                (SUM(combined.wins) * 100.0 / NULLIF(SUM(combined.matches_played), 0)) as win_rate
            FROM (
                SELECT 
                    m.blue_guild_id as guild_id,
                    m.blue_guild_name as guild_name,
                    SUM(CASE WHEN m.winner_team = 1 THEN 1 ELSE 0 END) as wins,
                    SUM(CASE WHEN m.winner_team = 2 THEN 1 ELSE 0 END) as losses,
                    SUM(CASE WHEN m.winner_team = 0 THEN 1 ELSE 0 END) as ties,
                    COUNT(*) as matches_played,
                    SUM(CASE WHEN m.winner_team = 1 THEN 25 WHEN m.winner_team = 0 THEN 10 ELSE 0 END) as points,
                    MAX(m.end_time) as last_match
                FROM arena7x7_matches m
                WHERE m.status = 2 AND m.blue_guild_id > 0 {$dateWhere}
                GROUP BY m.blue_guild_id, m.blue_guild_name
                
                UNION ALL
                
                SELECT 
                    m.red_guild_id as guild_id,
                    m.red_guild_name as guild_name,
                    SUM(CASE WHEN m.winner_team = 2 THEN 1 ELSE 0 END) as wins,
                    SUM(CASE WHEN m.winner_team = 1 THEN 1 ELSE 0 END) as losses,
                    SUM(CASE WHEN m.winner_team = 0 THEN 1 ELSE 0 END) as ties,
                    COUNT(*) as matches_played,
                    SUM(CASE WHEN m.winner_team = 2 THEN 25 WHEN m.winner_team = 0 THEN 10 ELSE 0 END) as points,
                    MAX(m.end_time) as last_match
                FROM arena7x7_matches m
                WHERE m.status = 2 AND m.red_guild_id > 0 {$dateWhere}
                GROUP BY m.red_guild_id, m.red_guild_name
            ) combined
            LEFT JOIN `guild` g ON g.guild_id = combined.guild_id
            LEFT JOIN (
                SELECT 
                    mp.guild_id,
                    SUM(ms.kills) as total_kills,
                    SUM(ms.deaths) as total_deaths,
                    SUM(ms.assists) as total_assists,
                    SUM(ms.damage_done) as total_damage,
                    COUNT(DISTINCT mp.char_id) as active_players
                FROM arena7x7_match_players mp
                LEFT JOIN arena7x7_match_stats ms ON ms.match_id = mp.match_id AND ms.char_id = mp.char_id
                " . ($filterDate ? "JOIN arena7x7_matches m ON m.match_id = mp.match_id WHERE $filterDate AND " : "WHERE ") . "mp.guild_id > 0
                GROUP BY mp.guild_id
            ) stats ON stats.guild_id = combined.guild_id
            GROUP BY combined.guild_id, combined.guild_name, g.emblem_len
            HAVING matches_played > 0
            ORDER BY {$orderColumn} {$orderDirection}, points DESC
            LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
    
    return db()->fetchAll($sql);
}

/**
 * Conta total de guildas com partidas (COM FILTRO-MESTRE)
 */
function countGuildsWithMatches() {
    $filterDate = DateFilter::getWhereCondition("end_time");
    
    if ($filterDate !== null) {
        $sql = "SELECT COUNT(DISTINCT guild_id) FROM (
                    SELECT blue_guild_id as guild_id 
                    FROM arena7x7_matches 
                    WHERE status = 2 AND blue_guild_id > 0 AND $filterDate
                    UNION
                    SELECT red_guild_id as guild_id 
                    FROM arena7x7_matches 
                    WHERE status = 2 AND red_guild_id > 0 AND $filterDate
                ) guilds";
        return db()->fetchColumn($sql);
    }
    
    // Sem filtro - tentar cache primeiro
    $count = db()->fetchColumn("SELECT COUNT(*) FROM arena7x7_guild_ranking WHERE matches_played > 0");
    
    if ($count == 0) {
        $sql = "SELECT COUNT(DISTINCT guild_id) FROM (
                    SELECT blue_guild_id as guild_id FROM arena7x7_matches WHERE status = 2 AND blue_guild_id > 0
                    UNION
                    SELECT red_guild_id as guild_id FROM arena7x7_matches WHERE status = 2 AND red_guild_id > 0
                ) guilds";
        $count = db()->fetchColumn($sql);
    }
    
    return $count;
}
