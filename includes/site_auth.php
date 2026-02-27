<?php
/**
 * Arena 7x7 - Sistema de Autenticacao do Site
 * Primeiro nivel de login - acesso ao site
 */

if (!defined('ARENA7X7')) {
    die('Acesso negado.');
}

class SiteAuth {
    
    /**
     * Verifica se o sistema de login do site esta ativo
     */
    public static function isSiteLoginEnabled() {
        static $cache = null;
        
        if ($cache !== null) {
            return $cache;
        }
        
        try {
            // Verificar se a tabela existe
            $tableExists = db()->fetchOne("SHOW TABLES LIKE '" . TABLE_SITE_CONFIG . "'");
            if (!$tableExists) {
                // Se tabela nao existe, sistema esta desativado
                $cache = false;
                return false;
            }
            
            $config = db()->fetchOne(
                "SELECT config_value FROM " . TABLE_SITE_CONFIG . " WHERE config_key = 'site_login_enabled'"
            );
            
            $cache = ($config && strtolower($config['config_value']) === 'true');
            return $cache;
        } catch (Exception $e) {
            error_log('Erro ao verificar site_login_enabled: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Ativar ou desativar o sistema de login do site
     */
    public static function setSiteLoginEnabled($enabled, $userId = null) {
        $value = $enabled ? 'true' : 'false';
        
        try {
            db()->execute(
                "UPDATE " . TABLE_SITE_CONFIG . " 
                 SET config_value = ?, updated_at = NOW(), updated_by = ? 
                 WHERE config_key = 'site_login_enabled'",
                [$value, $userId]
            );
            
            return ['success' => true, 'message' => 'Configuracao atualizada com sucesso.'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao atualizar configuracao: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obter valor de uma configuracao
     */
    public static function getConfig($key) {
        try {
            $config = db()->fetchOne(
                "SELECT config_value FROM " . TABLE_SITE_CONFIG . " WHERE config_key = ?",
                [$key]
            );
            
            return $config ? $config['config_value'] : null;
        } catch (Exception $e) {
            error_log('Erro ao obter config ' . $key . ': ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Definir valor de uma configuracao
     */
    public static function setConfig($key, $value, $userId = null) {
        try {
            $exists = db()->fetchOne(
                "SELECT config_key FROM " . TABLE_SITE_CONFIG . " WHERE config_key = ?",
                [$key]
            );
            
            if ($exists) {
                db()->execute(
                    "UPDATE " . TABLE_SITE_CONFIG . " 
                     SET config_value = ?, updated_at = NOW(), updated_by = ? 
                     WHERE config_key = ?",
                    [$value, $userId, $key]
                );
            } else {
                db()->execute(
                    "INSERT INTO " . TABLE_SITE_CONFIG . " (config_key, config_value, updated_at, updated_by) 
                     VALUES (?, ?, NOW(), ?)",
                    [$key, $value, $userId]
                );
            }
            
            return ['success' => true, 'message' => 'Configuracao salva com sucesso.'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao salvar configuracao: ' . $e->getMessage()];
        }
    }
    
    /**
     * Verifica se usuario esta logado no site (primeiro nivel)
     */
    public static function isSiteLoggedIn() {
        return isset($_SESSION['site_user_id']) && 
               isset($_SESSION['site_logged_in']) && 
               $_SESSION['site_logged_in'] === true;
    }
    
    /**
     * Retorna dados do usuario do site logado
     */
    public static function getSiteUser() {
        if (!self::isSiteLoggedIn()) {
            return null;
        }
        return [
            'id' => $_SESSION['site_user_id'],
            'username' => $_SESSION['site_username'],
            'is_admin' => $_SESSION['site_is_admin'] ?? false
        ];
    }
    
    /**
     * Retorna ID do usuario do site logado
     */
    public static function getSiteUserId() {
        return self::isSiteLoggedIn() ? $_SESSION['site_user_id'] : null;
    }
    
    /**
     * Retorna username do usuario do site logado
     */
    public static function getSiteUsername() {
        return self::isSiteLoggedIn() ? $_SESSION['site_username'] : null;
    }
    
    /**
     * Verifica se usuario do site e admin
     */
    public static function isSiteAdmin() {
        return self::isSiteLoggedIn() && isset($_SESSION['site_is_admin']) && $_SESSION['site_is_admin'] == 1;
    }
    
    /**
     * Tenta fazer login no site
     */
    public static function siteLogin($username, $password) {
        $username = trim($username);
        
        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Preencha todos os campos.'];
        }
        
        // Buscar usuario na tabela de usuarios do site
        $sql = "SELECT `id`, `username`, `password`, `is_admin`, `is_active` 
                FROM `" . TABLE_SITE_USERS . "` 
                WHERE `username` = :username 
                LIMIT 1";
        
        $user = db()->fetchOne($sql, ['username' => $username]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Usuário ou senha incorretos.'];
        }
        
        // Verificar se usuario esta ativo
        if ($user['is_active'] != 1) {
            return ['success' => false, 'message' => 'Usuário desativado. Entre em contato com o administrador.'];
        }
        
        // Verificar senha (bcrypt)
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Usuário ou senha incorretos.'];
        }
        
        // Login bem-sucedido - criar sessao
        $_SESSION['site_user_id'] = $user['id'];
        $_SESSION['site_username'] = $user['username'];
        $_SESSION['site_is_admin'] = $user['is_admin'];
        $_SESSION['site_logged_in'] = true;
        $_SESSION['site_login_time'] = time();
        
        // Atualizar ultimo login
        $updateSql = "UPDATE `" . TABLE_SITE_USERS . "` 
                      SET `last_login` = NOW() 
                      WHERE `id` = :id";
        db()->execute($updateSql, ['id' => $user['id']]);
        
        return ['success' => true];
    }
    
    /**
     * Faz logout do site
     */
    public static function siteLogout() {
        // Remover variaveis de sessao do site
        unset($_SESSION['site_user_id']);
        unset($_SESSION['site_username']);
        unset($_SESSION['site_is_admin']);
        unset($_SESSION['site_logged_in']);
        unset($_SESSION['site_login_time']);
        
        // Tambem fazer logout da conta de jogo, se logado
        if (Auth::isLoggedIn()) {
            Auth::logout();
        }
    }
    
    /**
     * Redireciona para pagina de login do site se nao estiver logado
     */
    public static function requireSiteLogin() {
        if (!self::isSiteLoggedIn()) {
            redirect('site_login.php');
        }
    }
    
    /**
     * Redireciona para index se nao for admin
     */
    public static function requireSiteAdmin() {
        self::requireSiteLogin();
        
        if (!self::isSiteAdmin()) {
            setFlash('error', 'Acesso negado. Apenas administradores podem acessar esta página.');
            redirect('index.php');
        }
    }
    
    /**
     * Verifica se sessao do site expirou
     */
    public static function checkSiteSessionTimeout() {
        if (self::isSiteLoggedIn()) {
            $timeout = 3600 * 8; // 8 horas
            
            if (isset($_SESSION['site_login_time']) && (time() - $_SESSION['site_login_time'] > $timeout)) {
                self::siteLogout();
                setFlash('warning', 'Sua sessão expirou. Faça login novamente.');
                redirect('site_login.php');
            }
            
            // Atualizar tempo de login
            $_SESSION['site_login_time'] = time();
        }
    }
    
    /**
     * Cria novo usuario do site
     * Apenas admins podem criar usuarios
     */
    public static function createSiteUser($username, $password, $is_admin = 0) {
        $username = trim($username);
        
        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Preencha todos os campos.'];
        }
        
        // Validar username
        if (strlen($username) < 3 || strlen($username) > 50) {
            return ['success' => false, 'message' => 'Username deve ter entre 3 e 50 caracteres.'];
        }
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return ['success' => false, 'message' => 'Username deve conter apenas letras, números e underline.'];
        }
        
        // Validar senha
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Senha deve ter pelo menos 6 caracteres.'];
        }
        
        // Verificar se username ja existe
        $checkSql = "SELECT COUNT(*) as count FROM `" . TABLE_SITE_USERS . "` WHERE `username` = :username";
        $result = db()->fetchOne($checkSql, ['username' => $username]);
        
        if ($result['count'] > 0) {
            return ['success' => false, 'message' => 'Username já existe.'];
        }
        
        // Criar hash da senha
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        
        // Inserir novo usuario
        $insertSql = "INSERT INTO `" . TABLE_SITE_USERS . "` 
                      (`username`, `password`, `is_admin`, `created_by`) 
                      VALUES (:username, :password, :is_admin, :created_by)";
        
        $params = [
            'username' => $username,
            'password' => $password_hash,
            'is_admin' => $is_admin ? 1 : 0,
            'created_by' => self::getSiteUserId()
        ];
        
        if (db()->execute($insertSql, $params)) {
            return ['success' => true, 'message' => 'Usuário criado com sucesso.'];
        } else {
            return ['success' => false, 'message' => 'Erro ao criar usuário.'];
        }
    }
    
    /**
     * Atualiza senha de usuario do site
     */
    public static function updateSiteUserPassword($user_id, $new_password) {
        if (empty($new_password)) {
            return ['success' => false, 'message' => 'Senha não pode estar vazia.'];
        }
        
        if (strlen($new_password) < 6) {
            return ['success' => false, 'message' => 'Senha deve ter pelo menos 6 caracteres.'];
        }
        
        $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
        
        $updateSql = "UPDATE `" . TABLE_SITE_USERS . "` 
                      SET `password` = :password 
                      WHERE `id` = :id";
        
        if (db()->execute($updateSql, ['password' => $password_hash, 'id' => $user_id])) {
            return ['success' => true, 'message' => 'Senha atualizada com sucesso.'];
        } else {
            return ['success' => false, 'message' => 'Erro ao atualizar senha.'];
        }
    }
    
    /**
     * Ativa/desativa usuario do site
     */
    public static function toggleSiteUserStatus($user_id) {
        // Nao permitir desativar o proprio usuario
        if ($user_id == self::getSiteUserId()) {
            return ['success' => false, 'message' => 'Você não pode desativar seu próprio usuário.'];
        }
        
        $toggleSql = "UPDATE `" . TABLE_SITE_USERS . "` 
                      SET `is_active` = IF(`is_active` = 1, 0, 1) 
                      WHERE `id` = :id";
        
        if (db()->execute($toggleSql, ['id' => $user_id])) {
            return ['success' => true, 'message' => 'Status atualizado com sucesso.'];
        } else {
            return ['success' => false, 'message' => 'Erro ao atualizar status.'];
        }
    }
    
    /**
     * Deleta usuario do site
     */
    public static function deleteSiteUser($user_id) {
        // Nao permitir deletar o proprio usuario
        if ($user_id == self::getSiteUserId()) {
            return ['success' => false, 'message' => 'Você não pode deletar seu próprio usuário.'];
        }
        
        $deleteSql = "DELETE FROM `" . TABLE_SITE_USERS . "` WHERE `id` = :id";
        
        if (db()->execute($deleteSql, ['id' => $user_id])) {
            return ['success' => true, 'message' => 'Usuário deletado com sucesso.'];
        } else {
            return ['success' => false, 'message' => 'Erro ao deletar usuário.'];
        }
    }
    
    /**
     * Lista todos usuarios do site
     */
    public static function listSiteUsers() {
        $sql = "SELECT `id`, `username`, `is_admin`, `is_active`, `created_at`, `last_login`
                FROM `" . TABLE_SITE_USERS . "` 
                ORDER BY `created_at` DESC";
        
        return db()->fetchAll($sql);
    }
}
