<?php
/**
 * Teste de Senha - Verificar Hash
 * Execute este arquivo para testar o hash da senha
 */

// Hash que está no banco de dados (do SQL)
$hash_do_banco = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

// Senha que você está tentando
$senha_digitada = 'admin123';

// Testar se a senha bate com o hash
if (password_verify($senha_digitada, $hash_do_banco)) {
    echo "✅ SENHA CORRETA! O hash está funcionando.\n";
    echo "Usuário: admin\n";
    echo "Senha: admin123\n";
} else {
    echo "❌ SENHA INCORRETA! O hash não bate.\n";
    echo "\n";
    echo "Vamos gerar um novo hash:\n";
    $novo_hash = password_hash($senha_digitada, PASSWORD_BCRYPT);
    echo "Novo hash para 'admin123':\n";
    echo $novo_hash . "\n";
    echo "\n";
    echo "Execute este SQL para atualizar:\n";
    echo "UPDATE arena7x7_site_users SET password = '$novo_hash' WHERE username = 'admin';\n";
}

echo "\n=== INFORMAÇÕES ===\n";
echo "Versão do PHP: " . PHP_VERSION . "\n";
echo "Algoritmo: PASSWORD_BCRYPT\n";
