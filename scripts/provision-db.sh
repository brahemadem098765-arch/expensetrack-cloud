#!/usr/bin/env bash
# Usage : provision-db.sh <IP_AUTORISEE> <MOT_DE_PASSE> [chemin_schema.sql]
# Installe MySQL, l'ouvre au réseau privé, crée l'utilisateur applicatif (limité à l'IP du web).
set -euo pipefail
WEB_IP="${1:?IP du serveur web}"; DB_PASS="${2:?mot de passe}"; SCHEMA="${3:-/vagrant/ExpenseTrack/database/expensetrack.sql}"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y && apt-get install -y mysql-server

sed -i 's/^bind-address.*/bind-address = 0.0.0.0/' /etc/mysql/mysql.conf.d/mysqld.cnf
systemctl restart mysql

mysql <<SQL
CREATE DATABASE IF NOT EXISTS expensetrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'expensetrack'@'${WEB_IP}' IDENTIFIED BY '${DB_PASS}';
ALTER USER 'expensetrack'@'${WEB_IP}' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON expensetrack.* TO 'expensetrack'@'${WEB_IP}';
FLUSH PRIVILEGES;
SQL

if [ "$(mysql -N -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='expensetrack' AND TABLE_NAME='users'")" = "0" ]; then
  mysql < "$SCHEMA"
fi
echo "== DB prête : MySQL écoute sur 3306, utilisateur expensetrack@${WEB_IP} =="
