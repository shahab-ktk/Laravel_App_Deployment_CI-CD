-- mysqldump logical backup account; local-only MySQL login on DB VM.
CREATE USER 'backup_export'@'localhost'
  IDENTIFIED BY 'REPLACE_WITH_A_DIFFERENT_LONG_RANDOM_SECRET';

GRANT SELECT, SHOW VIEW, TRIGGER, EVENT, LOCK TABLES
  ON sabzicart.* TO 'backup_export'@'localhost';

FLUSH PRIVILEGES;
