<?php
/**
 * Descobrir exatamente qual é o erro
 */

define('ARENA7X7', true);
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/site_auth.php';

Auth::startSession();

echo "<h1>🔍 TESTE DE LOGIN</h1>";
echo "<pre>";

// Testar diretamente
$username = 'admin';
$password = 'admin123';

echo "1. Buscando usuário '$username'...\n";

$sql = "SELECT id, username, password, is_admin, is_active FROM arena7x7_site_users WHERE username = :username";
$user = db()->fetchOne($sql, ['username' => $username]);

if (!$user) {
    echo "❌ ERRO: Usuário não encontrado!\n";
    echo "Execute: SELECT * FROM arena7x7_site_users;\n";
    die();
}

echo "✓ Usuário encontrado!\n";
echo "  - ID: {$user['id']}\n";
echo "  - Username: {$user['username']}\n";
echo "  - Admin: " . ($user['is_admin'] ? 'SIM' : 'NÃO') . "\n";
echo "  - Ativo: " . ($user['is_active'] ? 'SIM' : 'NÃO') . "\n";
echo "  - Hash no banco: " . substr($user['password'], 0, 60) . "...\n\n";

echo "2. Testando senha '$password'...\n";

$hash_banco = $user['password'];

// Testar password_verify
if (password_verify($password, $hash_banco)) {
    echo "✓ SENHA CORRETA com password_verify()!\n";
    echo "O hash está FUNCIONANDO!\n\n";
    
    echo "3. Testando SiteAuth::siteLogin()...\n";
    $result = SiteAuth::siteLogin($username, $password);
    
    if ($result['success']) {
        echo "✓ LOGIN OK!\n";
        echo "Sessão criada com sucesso!\n";
    } else {
        echo "❌ ERRO no SiteAuth::siteLogin():\n";
        echo $result['message'] . "\n";
    }
} else {
    echo "❌ SENHA INCORRETA!\n";
    echo "O hash no banco NÃO bate com a senha digitada.\n\n";
    
    echo "Hash do banco:\n$hash_banco\n\n";
    
    echo "Gerando novo hash para comparar:\n";
    $novo_hash = password_hash($password, PASSWORD_BCRYPT);
    echo "$novo_hash\n\n";
    
    echo "SQL para corrigir:\n";
    echo "UPDATE arena7x7_site_users SET password = '$novo_hash' WHERE username = 'admin';\n";
}

echo "\n4. Informações do sistema:\n";
echo "  - PHP Version: " . PHP_VERSION . "\n";
echo "  - PASSWORD_BCRYPT: " . PASSWORD_BCRYPT . "\n";

echo "</pre>";
