-- ============================================================
-- Arena 7x7 - Usuarios Adicionais (OPCIONAL)
-- ============================================================
-- Este arquivo adiciona usuarios de exemplo para teste
-- Execute apenas se desejar criar usuarios adicionais
-- ============================================================

-- Usuario admin ja foi criado em create_site_users.sql
-- Nao e necessario criar novamente

-- ============================================================
-- Usuarios de Exemplo
-- ============================================================

-- Usuario: moderador
-- Senha: mod123
-- Tipo: Usuario normal (nao admin)
INSERT INTO `arena7x7_site_users` (`username`, `password`, `is_admin`, `is_active`) VALUES
('moderador', '$2y$10$LI0FQKHx.rWmGKwXZLXlJO3hRBcFQY2.9pSCEhRW9MYJwxpR7cWoq', 0, 1);

-- Usuario: usuario1
-- Senha: user123
-- Tipo: Usuario normal
INSERT INTO `arena7x7_site_users` (`username`, `password`, `is_admin`, `is_active`) VALUES
('usuario1', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdnqvgqYu', 0, 1);

-- Usuario: teste
-- Senha: teste123
-- Tipo: Usuario normal
INSERT INTO `arena7x7_site_users` (`username`, `password`, `is_admin`, `is_active`) VALUES
('teste', '$2y$10$7X6vTJGVcB2qCkSzKh1Rk.HBJJKqPRQNvYxJmxVg7xBF0j3Pn1hGW', 0, 1);

-- ============================================================
-- Verificar usuarios criados
-- ============================================================
SELECT 
    id,
    username,
    CASE WHEN is_admin = 1 THEN 'Admin' ELSE 'Usuario' END as tipo,
    CASE WHEN is_active = 1 THEN 'Ativo' ELSE 'Inativo' END as status,
    created_at
FROM arena7x7_site_users
ORDER BY id;

-- ============================================================
-- Senhas dos usuarios de exemplo:
-- ============================================================
-- admin      -> admin123
-- moderador  -> mod123
-- usuario1   -> user123
-- teste      -> teste123
-- ============================================================

-- IMPORTANTE: Altere todas as senhas apos o primeiro login!

-- ============================================================
-- Para gerar hash de senha personalizado em PHP:
-- ============================================================
-- <?php
-- echo password_hash('sua_senha', PASSWORD_BCRYPT);
-- ?>
-- ============================================================
