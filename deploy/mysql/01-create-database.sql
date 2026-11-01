CREATE DATABASE sabzicart
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Limit this account to the APP VM private IP. Replace IP and password.
-- It includes schema privileges because the example deployment runs migrations.
CREATE USER 'sabzicart_app'@'10.20.0.10'
  IDENTIFIED BY 'REPLACE_WITH_LONG_RANDOM_SECRET';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
  ON sabzicart.* TO 'sabzicart_app'@'10.20.0.10';

FLUSH PRIVILEGES;
