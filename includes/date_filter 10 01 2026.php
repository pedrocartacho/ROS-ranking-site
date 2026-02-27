<?php
/**
 * Arena 7x7 - Filtro de Data Mestre
 * Sistema de filtro de data que funciona em todas as páginas
 */

if (!defined('ARENA7X7')) {
    die('Acesso negado.');
}

class DateFilter {
    /**
     * Processa o filtro quando o formulário é submetido
     * Deve ser chamado no início de cada página antes de qualquer output
     */
    public static function processFilter() {
        // Limpar filtro se solicitado
        if (isset($_GET['clear_filter']) && $_GET['clear_filter'] == '1') {
            self::clearFilter();
            
            // Redirecionar para remover o parâmetro da URL
            $returnTo = basename($_SERVER['PHP_SELF']);
            $queryParams = [];
            
            // Preservar ID se existir
            if (isset($_GET['id'])) {
                $queryParams['id'] = intval($_GET['id']);
            }
            
            if (!empty($queryParams)) {
                $returnTo .= '?' . http_build_query($queryParams);
            }
            
            header('Location: ' . $returnTo);
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_date_filter'])) {
            // Salvar filtro na sessão
            if (isset($_POST['period'])) {
                $_SESSION['date_filter_period'] = $_POST['period'];
            }
            
            if (isset($_POST['start_date'])) {
                $_SESSION['date_filter_start'] = $_POST['start_date'];
            }
            
            if (isset($_POST['end_date'])) {
                $_SESSION['date_filter_end'] = $_POST['end_date'];
            }
            
            // Determinar página de retorno
            $returnTo = $_POST['return_to'] ?? $_SERVER['HTTP_REFERER'] ?? 'index.php';
            
            // Usar apenas o basename para evitar problemas de caminho
            $returnTo = basename(strtok($returnTo, '?'));
            
            // Preservar parâmetros importantes
            $queryParams = [];
            
            // Se vier de guild.php, preservar guild_id
            if (isset($_POST['guild_id']) && strpos($returnTo, 'guild.php') !== false) {
                $queryParams['id'] = intval($_POST['guild_id']);
            }
            
            // Se vier de player.php, preservar char_id ou name
            if (isset($_POST['char_id']) && strpos($returnTo, 'player.php') !== false) {
                $queryParams['id'] = intval($_POST['char_id']);
            } elseif (isset($_POST['char_name']) && strpos($returnTo, 'player.php') !== false) {
                $queryParams['name'] = $_POST['char_name'];
            }
            
            // Se vier de match.php, preservar match_id
            if (isset($_POST['match_id']) && strpos($returnTo, 'match.php') !== false) {
                $queryParams['id'] = intval($_POST['match_id']);
            }
            
            // Construir URL final
            if (!empty($queryParams)) {
                $returnTo .= '?' . http_build_query($queryParams);
            }
            
            header('Location: ' . $returnTo);
            exit;
        }
    }
    
    /**
     * Retorna a condição WHERE baseada no filtro ativo
     * 
     * @param string $dateColumn Nome da coluna de data (ex: 'm.end_time')
     * @return string|null Condição SQL ou null se sem filtro
     */
    public static function getWhereCondition($dateColumn = 'created_at') {
        if (!isset($_SESSION['date_filter_period'])) {
            return null;
        }
        
        $period = $_SESSION['date_filter_period'];
        
        // Filtro personalizado (start_date e end_date)
        if ($period === 'custom') {
            if (isset($_SESSION['date_filter_start']) && isset($_SESSION['date_filter_end'])) {
                $startDate = self::sanitizeDate($_SESSION['date_filter_start']);
                $endDate = self::sanitizeDate($_SESSION['date_filter_end']);
                
                if ($startDate && $endDate) {
                    return "$dateColumn BETWEEN '$startDate 00:00:00' AND '$endDate 23:59:59'";
                }
            }
            return null;
        }
        
        // Filtros pré-definidos
        $conditions = [
            'today' => "$dateColumn >= CURDATE()",
            'yesterday' => "$dateColumn >= CURDATE() - INTERVAL 1 DAY AND $dateColumn < CURDATE()",
            'last_7_days' => "$dateColumn >= CURDATE() - INTERVAL 7 DAY",
            'last_30_days' => "$dateColumn >= CURDATE() - INTERVAL 30 DAY",
            'this_week' => "$dateColumn >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)",
            'last_week' => "$dateColumn >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) + 7 DAY) 
                           AND $dateColumn < DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)",
            'this_month' => "$dateColumn >= DATE_FORMAT(CURDATE(), '%Y-%m-01')",
            'last_month' => "$dateColumn >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01') 
                            AND $dateColumn < DATE_FORMAT(CURDATE(), '%Y-%m-01')",
            'this_year' => "$dateColumn >= DATE_FORMAT(CURDATE(), '%Y-01-01')",
            'last_year' => "$dateColumn >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 YEAR), '%Y-01-01') 
                           AND $dateColumn < DATE_FORMAT(CURDATE(), '%Y-01-01')"
        ];
        
        return $conditions[$period] ?? null;
    }
    
    /**
     * Retorna o período ativo do filtro
     * 
     * @return string|null
     */
    public static function getActivePeriod() {
        return $_SESSION['date_filter_period'] ?? null;
    }
    
    /**
     * Retorna a data de início personalizada
     * 
     * @return string|null
     */
    public static function getStartDate() {
        return $_SESSION['date_filter_start'] ?? null;
    }
    
    /**
     * Retorna a data de fim personalizada
     * 
     * @return string|null
     */
    public static function getEndDate() {
        return $_SESSION['date_filter_end'] ?? null;
    }
    
    /**
     * Limpa o filtro ativo
     */
    public static function clearFilter() {
        unset($_SESSION['date_filter_period']);
        unset($_SESSION['date_filter_start']);
        unset($_SESSION['date_filter_end']);
    }
    
    /**
     * Verifica se há um filtro ativo
     * 
     * @return bool
     */
    public static function isActive() {
        return isset($_SESSION['date_filter_period']);
    }
    
    /**
     * Sanitiza uma data no formato dd/mm/aaaa para yyyy-mm-dd
     * 
     * @param string $date
     * @return string|null
     */
    private static function sanitizeDate($date) {
        // Formato dd/mm/aaaa
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $date, $matches)) {
            $day = $matches[1];
            $month = $matches[2];
            $year = $matches[3];
            
            if (checkdate($month, $day, $year)) {
                return "$year-$month-$day";
            }
        }
        
        // Formato yyyy-mm-dd (já sanitizado)
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }
        
        return null;
    }
    
    /**
     * Retorna o texto descritivo do período ativo
     * 
     * @return string
     */
    public static function getActivePeriodLabel() {
        $period = self::getActivePeriod();
        
        if (!$period) {
            return 'Todos os dados históricos';
        }
        
        $labels = [
            'today' => 'Hoje',
            'yesterday' => 'Ontem',
            'last_7_days' => 'Últimos 7 dias',
            'last_30_days' => 'Últimos 30 dias',
            'this_week' => 'Esta semana',
            'last_week' => 'Semana passada',
            'this_month' => 'Este mês',
            'last_month' => 'Mês passado',
            'this_year' => 'Este ano',
            'last_year' => 'Ano passado',
            'custom' => 'Período personalizado'
        ];
        
        return $labels[$period] ?? 'Filtro ativo';
    }
}
