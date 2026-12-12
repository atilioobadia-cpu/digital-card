-- AATL Digital Business Cards — MySQL schema
-- Requires MySQL 5.7+ / MariaDB 10.3+ (utf8mb4, InnoDB).
--
-- The application also creates these tables on first connection via
-- Aatl\Database::migrate(). Running this file manually is optional; it is
-- provided for hosts that prefer to import a schema before the first request.

CREATE TABLE IF NOT EXISTS staff (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(160) NOT NULL,
    name VARCHAR(160) NOT NULL,
    title VARCHAR(160) NOT NULL DEFAULT '',
    branch VARCHAR(80) NOT NULL DEFAULT '',
    phone VARCHAR(32) NOT NULL,
    whatsapp VARCHAR(32) NOT NULL DEFAULT '',
    email VARCHAR(190) NOT NULL DEFAULT '',
    linkedin VARCHAR(255) NOT NULL DEFAULT '',
    website VARCHAR(255) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT '',
    photo VARCHAR(120) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_staff_slug (slug),
    KEY idx_staff_active_name (active, name),
    KEY idx_staff_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_failures (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip VARCHAR(64) NOT NULL,
    attempted_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_login_ip_time (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
