-- ============================================================
-- Arena 7x7 - Tabela de Usuarios do Site
-- ============================================================
-- Esta tabela armazena usuarios com acesso ao site (primeiro nivel de login)
-- Usuarios devem ser criados pelo administrador do sistema
-- ============================================================

CREATE TABLE IF NOT EXISTS `arena7x7_site_users` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL COMMENT 'Password hash (bcrypt)',
  `is_admin` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = admin, 0 = usuario normal',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = ativo, 0 = desativado',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login` DATETIME NULL,
  `created_by` INT(11) UNSIGNED NULL COMMENT 'ID do admin que criou',
  PRIMARY KEY (`id`),
  KEY `idx_username` (`username`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Usuarios com acesso ao site Arena 7x7 (primeiro nivel de login)';

-- ============================================================
-- Inserir usuario admin padrao
-- ============================================================
-- Usuario: admin
-- Senha: admin123
-- IMPORTANTE: Altere a senha apos o primeiro login!
-- ============================================================

INSERT INTO `arena7x7_site_users` (`username`, `password`, `is_admin`, `is_active`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1);

-- Para criar novos usuarios, use a pagina de administracao ou execute:
-- INSERT INTO `arena7x7_site_users` (`username`, `password`, `is_admin`) VALUES
-- ('usuario_exemplo', '$2y$10$hash_da_senha_aqui', 0);
--
-- Para gerar hash de senha em PHP:
-- password_hash('sua_senha', PASSWORD_BCRYPT)
