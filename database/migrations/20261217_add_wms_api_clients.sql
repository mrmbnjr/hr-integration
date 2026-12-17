-- API keys for external systems calling RAM-YUM WMS.
-- The WMS-specific table name keeps this credential store separate from HR1.

CREATE TABLE IF NOT EXISTS wms_api_clients (
    client_id INT AUTO_INCREMENT PRIMARY KEY,
    team_code VARCHAR(30) NOT NULL UNIQUE,
    key_hash CHAR(64) NOT NULL UNIQUE,
    scopes VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
