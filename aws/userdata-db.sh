#!/bin/bash
# User data de l'EC2 « db » (Ubuntu 22.04/24.04). Adapter WEB_PRIVATE_IP avant de lancer.
# Journal : /var/log/cloud-init-output.log
WEB_PRIVATE_IP="10.0.1.10"        # IP PRIVÉE de l'EC2 web (la fixer à la création de l'instance)
DB_PASS="ChangeMe_2026!"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y && apt-get install -y mysql-server
sed -i 's/^bind-address.*/bind-address = 0.0.0.0/' /etc/mysql/mysql.conf.d/mysqld.cnf
systemctl restart mysql
mysql <<SQL
CREATE DATABASE IF NOT EXISTS expensetrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'expensetrack'@'${WEB_PRIVATE_IP}' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON expensetrack.* TO 'expensetrack'@'${WEB_PRIVATE_IP}';
FLUSH PRIVILEGES;
SQL
cat > /tmp/schema.sql <<'SCHEMA'
-- ExpenseTrack - schéma MySQL
CREATE DATABASE IF NOT EXISTS expensetrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE expensetrack;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(60) NOT NULL,
  type ENUM('income','expense','both') NOT NULL DEFAULT 'expense',
  color CHAR(7) NOT NULL DEFAULT '#64748b',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_categories_user (user_id),
  CONSTRAINT fk_categories_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  amount DECIMAL(12,3) NOT NULL,
  type ENUM('income','expense') NOT NULL,
  transaction_date DATE NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tx_user_date (user_id, transaction_date),
  KEY idx_tx_user_type (user_id, type),
  KEY idx_tx_category (category_id),
  CONSTRAINT chk_tx_amount CHECK (amount > 0),
  CONSTRAINT fk_tx_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_tx_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS budgets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  amount DECIMAL(12,3) NOT NULL,
  month TINYINT UNSIGNED NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_budget (user_id, category_id, month, year),
  KEY idx_budget_category (category_id),
  CONSTRAINT chk_budget_amount CHECK (amount > 0),
  CONSTRAINT chk_budget_month CHECK (month BETWEEN 1 AND 12),
  CONSTRAINT fk_budget_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_budget_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Catégories prédéfinies (user_id NULL = visibles par tous)
INSERT INTO categories (user_id, name, type, color) VALUES
(NULL,'Food','expense','#f97316'),
(NULL,'Transport','expense','#0ea5e9'),
(NULL,'Shopping','expense','#a855f7'),
(NULL,'Health','expense','#ef4444'),
(NULL,'Education','expense','#14b8a6'),
(NULL,'Entertainment','expense','#ec4899'),
(NULL,'Bills','expense','#eab308'),
(NULL,'Salary','income','#16a34a'),
(NULL,'Freelance','income','#22c55e'),
(NULL,'Other','both','#64748b');

SCHEMA
mysql < /tmp/schema.sql
echo "DB READY" > /var/log/db-ready.txt
