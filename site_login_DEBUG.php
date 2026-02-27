<?php
/**
 * Arena 7x7 - Login do Site (VERSÃO DEBUG)
 * Use esta versão para descobrir o problema
 */

// ATIVAR DEBUG
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('ARENA7X7', true);

$error = '';
$success = '';
$install_message = '';
$debug_log = [];

try {
    require_once 'includes/config.php';
    require_once 'includes/db.php';
    require_once 'includes/auth.php';
    require_once 'includes/site_auth.php';
    require_once 'includes/functions.php';

    $debug_log[] = "✓ Arquivos carregados com sucesso";

    Auth::startSession();
    $debug_log[] = "✓ Sessão iniciada";

    // Se ja estiver logado no site, redirecionar para index
    if (SiteAuth::isSiteLoggedIn()) {
        $debug_log[] = "! Usuário já está logado, redirecionando...";
        redirect('index.php');
        exit;
    }

    // Verificar se tabela existe
    try {
        $checkTable = db()->fetchOne("SHOW TABLES LIKE '" . TABLE_SITE_USERS . "'");
        if (!$checkTable) {
            $install_message = 'ATENCAO: A tabela de usuarios do site nao foi criada ainda.';
            $debug_log[] = "✗ Tabela " . TABLE_SITE_USERS . " não existe!";
        } else {
            $debug_log[] = "✓ Tabela " . TABLE_SITE_USERS . " existe";
        }
    } catch (Exception $e) {
        $install_message = 'Erro ao verificar banco de dados: ' . $e->getMessage();
        $debug_log[] = "✗ Erro ao verificar tabela: " . $e->getMessage();
    }

    // Verificar se há usuários na tabela
    if (empty($install_message)) {
        try {
            $userCount = db()->fetchColumn("SELECT COUNT(*) FROM " . TABLE_SITE_USERS);
            $debug_log[] = "✓ Total de usuários na tabela: " . $userCount;
            
            if ($userCount == 0) {
                $install_message = "Nenhum usuário cadastrado! Execute create_site_users.sql";
                $debug_log[] = "✗ Tabela vazia!";
            }
        } catch (Exception $e) {
            $debug_log[] = "✗ Erro ao contar usuários: " . $e->getMessage();
        }
    }

    // Processar login
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($install_message)) {
        $debug_log[] = "→ POST recebido, processando login...";
        
        // Validar CSRF
        $csrf_token_post = $_POST[CSRF_TOKEN_NAME] ?? '';
        $debug_log[] = "→ CSRF Token recebido: " . substr($csrf_token_post, 0, 20) . "...";
        
        if (!Auth::validateCsrfToken($csrf_token_post)) {
            $error = 'Sessao expirada. Tente novamente.';
            $debug_log[] = "✗ CSRF inválido!";
        } else {
            $debug_log[] = "✓ CSRF válido";
            
            $username = isset($_POST['username']) ? trim($_POST['username']) : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            $debug_log[] = "→ Username recebido: " . $username;
            $debug_log[] = "→ Password recebido: " . (empty($password) ? 'VAZIO' : str_repeat('*', strlen($password)));
            
            if (empty($username) || empty($password)) {
                $error = 'Por favor, preencha usuario e senha.';
                $debug_log[] = "✗ Campos vazios!";
            } else {
                try {
                    // Buscar usuário diretamente para debug
                    $sql = "SELECT id, username, password, is_admin, is_active FROM " . TABLE_SITE_USERS . " WHERE username = :username";
                    $user = db()->fetchOne($sql, ['username' => $username]);
                    
                    if (!$user) {
                        $error = "Usuário '$username' não encontrado!";
                        $debug_log[] = "✗ Usuário não encontrado no banco!";
                    } else {
                        $debug_log[] = "✓ Usuário encontrado: " . $user['username'];
                        $debug_log[] = "  - ID: " . $user['id'];
                        $debug_log[] = "  - Admin: " . ($user['is_admin'] ? 'SIM' : 'NÃO');
                        $debug_log[] = "  - Ativo: " . ($user['is_active'] ? 'SIM' : 'NÃO');
                        $debug_log[] = "  - Hash: " . substr($user['password'], 0, 30) . "...";
                        
                        // Testar senha
                        if (password_verify($password, $user['password'])) {
                            $debug_log[] = "✓ Senha CORRETA!";
                            
                            // Chamar login
                            $result = SiteAuth::siteLogin($username, $password);
                            
                            if ($result['success']) {
                                $debug_log[] = "✓ Login bem-sucedido!";
                                $success = "Login OK! Redirecionando...";
                                
                                // Verificar se realmente logou
                                if (SiteAuth::isSiteLoggedIn()) {
                                    $debug_log[] = "✓ Sessão criada com sucesso!";
                                    $debug_log[] = "→ Redirecionando para index.php em 2 segundos...";
                                    
                                    // Redirect com delay para ver o debug
                                    echo '<meta http-equiv="refresh" content="2;url=index.php">';
                                } else {
                                    $error = "Login OK mas sessão não foi criada!";
                                    $debug_log[] = "✗ Sessão NÃO foi criada!";
                                }
                            } else {
                                $error = $result['message'];
                                $debug_log[] = "✗ siteLogin retornou erro: " . $result['message'];
                            }
                        } else {
                            $error = "Senha incorreta!";
                            $debug_log[] = "✗ Senha INCORRETA!";
                            
                            // Gerar novo hash para comparação
                            $new_hash = password_hash($password, PASSWORD_BCRYPT);
                            $debug_log[] = "→ Hash da senha digitada: " . substr($new_hash, 0, 30) . "...";
                        }
                    }
                } catch (Exception $e) {
                    $error = 'Erro ao processar login: ' . $e->getMessage();
                    $debug_log[] = "✗ EXCEÇÃO: " . $e->getMessage();
                }
            }
        }
    }
} catch (Exception $e) {
    $error = 'Erro critico: ' . $e->getMessage();
    $debug_log[] = "✗ ERRO CRÍTICO: " . $e->getMessage();
}

// Funcao auxiliar
if (!function_exists('e')) {
    function e($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Gerar token CSRF
$csrf_token = '';
if (class_exists('Auth')) {
    try {
        $csrf_token = Auth::csrfField();
        $debug_log[] = "✓ CSRF token gerado";
    } catch (Exception $e) {
        if (isset($_SESSION)) {
            if (!isset($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
            $csrf_token = '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
            $debug_log[] = "✓ CSRF token (fallback)";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login DEBUG - MoskaumRO v4</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            background: #1a1a2e;
            color: #fff;
            font-family: 'Courier New', monospace;
            padding: 20px;
        }
        .debug-box {
            background: #16213e;
            border: 2px solid #0f3460;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .debug-log {
            background: #0f0f23;
            border: 1px solid #333;
            border-radius: 5px;
            padding: 15px;
            max-height: 400px;
            overflow-y: auto;
            font-size: 13px;
        }
        .debug-log div {
            padding: 3px 0;
            border-bottom: 1px solid #222;
        }
        .login-box {
            background: #fff;
            color: #333;
            border-radius: 10px;
            padding: 30px;
            max-width: 400px;
            margin: 0 auto 30px;
        }
        .success { color: #4ecca3; }
        .error { color: #ff6b6b; }
        .warning { color: #ffd93d; }
        .info { color: #4fc3f7; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-center mb-4">🔍 Login DEBUG Mode</h1>
        
        <!-- DEBUG LOG -->
        <div class="debug-box">
            <h3>📋 Debug Log:</h3>
            <div class="debug-log">
                <?php foreach ($debug_log as $log): ?>
                    <div class="<?= 
                        strpos($log, '✓') === 0 ? 'success' : 
                        (strpos($log, '✗') === 0 ? 'error' : 
                        (strpos($log, '!') === 0 ? 'warning' : 'info'))
                    ?>">
                        <?= e($log) ?>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($debug_log)): ?>
                    <div class="info">Nenhum log ainda. Faça login para ver o debug.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- MENSAGENS -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <strong>✓ Sucesso:</strong> <?= e($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <strong>✗ Erro:</strong> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($install_message): ?>
            <div class="alert alert-warning">
                <strong>⚠ Atenção:</strong> <?= e($install_message) ?>
            </div>
        <?php endif; ?>

        <!-- FORMULÁRIO -->
        <div class="login-box">
            <h2 class="text-center mb-4">Login</h2>
            <form method="POST" action="">
                <?= $csrf_token ?>
                
                <div class="mb-3">
                    <label for="username" class="form-label">Usuário</label>
                    <input type="text" class="form-control" id="username" name="username" 
                           value="admin" required autofocus>
                    <small class="text-muted">Padrão: admin</small>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Senha</label>
                    <input type="password" class="form-control" id="password" name="password" 
                           value="admin123" required>
                    <small class="text-muted">Padrão: admin123</small>
                </div>
                
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Entrar (DEBUG)
                </button>
            </form>
            
            <hr>
            <div class="text-center">
                <small class="text-muted">
                    Versão DEBUG - Mostra todos os erros<br>
                    <a href="site_login.php">Voltar para versão normal</a>
                </small>
            </div>
        </div>

        <!-- INFO -->
        <div class="debug-box">
            <h3>ℹ️ Informações do Sistema:</h3>
            <ul>
                <li>PHP Version: <?= PHP_VERSION ?></li>
                <li>Session Status: <?= session_status() == PHP_SESSION_ACTIVE ? 'ATIVA' : 'INATIVA' ?></li>
                <li>Método: <?= $_SERVER['REQUEST_METHOD'] ?></li>
                <li>Logged In: <?= class_exists('SiteAuth') && SiteAuth::isSiteLoggedIn() ? 'SIM' : 'NÃO' ?></li>
            </ul>
        </div>
    </div>
</body>
</html>
