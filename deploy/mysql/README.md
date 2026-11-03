# SabziCart Database EC2 notes

Use a separate Ubuntu 24.04 EC2 in a private subnet. Do not assign it a public IPv4 address. The APP EC2 and DB EC2 must be in the same VPC or connected private network.

1. Install and enable MySQL 8.0.
2. Set `bind-address` in `/etc/mysql/mysql.conf.d/mysqld.cnf` to the DB EC2 private IP.
3. Create the `sabzicart` database and application account using `01-create-database.sql` after replacing example private IPs and password placeholders.
4. Allow inbound TCP 3306 in the DB Security Group only from `sg-sabzicart-app` (preferred) or the APP private IP `/32`.
5. Test from the APP EC2 with `mysql -h DB_PRIVATE_IP -u sabzicart_app -p sabzicart`.

The starter deploy process runs Laravel migrations using the application DB credentials, so the example app account includes DDL privileges. For a stricter production design, create a separate migration account for deployment and restrict the normal runtime DB account to DML.

Do not run `migrate:fresh` on an existing database. Back up and verify restore before schema deployments. See the root README for the two-EC2 deployment procedure.
