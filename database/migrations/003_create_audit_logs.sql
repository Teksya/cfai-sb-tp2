-- Journal des actions sensibles. ON DELETE SET NULL : la trace reste, anonymisée, si le compte est supprimé.

-- migrate:up
CREATE TABLE audit_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(50) NOT NULL,
    details VARCHAR(255) NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX audit_logs_user_created (user_id, created_at),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB;

-- migrate:down
DROP TABLE audit_logs;
