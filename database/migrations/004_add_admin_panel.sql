-- Back-office : rôle des comptes et réglages du site (mode maintenance).
-- Une ligne absente de settings vaut « désactivé » : rien à insérer ici.

-- migrate:up
ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') NOT NULL DEFAULT 'user';

CREATE TABLE settings (
    name VARCHAR(50) PRIMARY KEY,
    value VARCHAR(255) NOT NULL
) ENGINE = InnoDB;

-- migrate:down
DROP TABLE settings;

ALTER TABLE users DROP COLUMN role;
