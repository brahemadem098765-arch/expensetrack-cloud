#!/usr/bin/env bash
# Usage : provision-web.sh <DB_HOST> <DB_PASS> <DOSSIER_ExpenseTrack> [--seed]
set -euo pipefail
DB_HOST="${1:?hôte DB}"; DB_PASS="${2:?mot de passe}"; SRC="${3:?dossier ExpenseTrack}"; SEED="${4:-}"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y && apt-get install -y apache2 php php-mysql libapache2-mod-php php-mbstring mysql-client unzip

mkdir -p /var/www/html
rm -rf /var/www/html/ExpenseTrack
cp -r "$SRC" /var/www/html/ExpenseTrack
CFG=/var/www/html/ExpenseTrack/config/database.php
sed -i "s/const DB_HOST = .*/const DB_HOST = '${DB_HOST}';/" "$CFG"
sed -i "s/const DB_PASS = .*/const DB_PASS = '${DB_PASS}';/" "$CFG"

a2enmod headers
cat > /etc/apache2/conf-available/expensetrack.conf <<'CONF'
<Directory /var/www/html/>
    AllowOverride All
</Directory>
CONF
a2enconf expensetrack
chown -R www-data:www-data /var/www/html/ExpenseTrack
systemctl restart apache2

for i in $(seq 1 15); do
  if php -r "require '${CFG}'; db(); echo 'Connexion DB OK';" 2>/dev/null; then echo; break; fi
  echo "attente de la base ($i)…"; sleep 4
done
if [ "$SEED" = "--seed" ]; then php /var/www/html/ExpenseTrack/database/seed_demo.php || true; fi
echo "== Web prête : http://<IP>/ExpenseTrack/ =="
