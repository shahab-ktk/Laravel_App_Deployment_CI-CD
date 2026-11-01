# MySQL VM setup snippets

1. Install MySQL Server 8.0 using the official Ubuntu/MySQL instructions.
2. Copy the relevant `bind-address` and port settings from `mysqld.cnf.example` to `/etc/mysql/mysql.conf.d/mysqld.cnf`; replace the sample private IP.
3. Restart MySQL and confirm it listens only on the DB VM private IP: `sudo systemctl restart mysql && sudo ss -lntp | grep 3306`.
4. Execute `01-create-database.sql` in the MySQL shell after changing the APP VM IP and password.
5. Execute `02-create-backup-user.sql` with a separate backup-only password.
6. Copy `../backup/backup.cnf.example` to `/etc/mysql/backup.cnf`, replace password, then set `root:root` ownership and mode `0600`.
7. Restrict TCP 3306 in both the cloud firewall and UFW to the APP VM private address only. Do not expose it to the public Internet.

The app DB user's DDL grants are included because the example deploy command runs migrations. For a hardened environment, separate the migration credential from the web runtime credential and restrict runtime grants to the actual application needs.
