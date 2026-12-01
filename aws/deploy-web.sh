#!/usr/bin/env bash
# Sur l'EC2 web, avec le dossier ExpenseTrack à côté de ce script (~/ExpenseTrack et ~/deploy-web.sh) :
#   sudo bash ~/deploy-web.sh <IP_PRIVEE_DB> ChangeMe_2026! --seed
set -euo pipefail
DB_HOST="${1:?IP privée de la DB}"; DB_PASS="${2:?mot de passe}"; SEED="${3:-}"
CFG=/var/www/html/ExpenseTrack/config/database.php
rm -rf /var/www/html/ExpenseTrack
cp -r "$(dirname "$(readlink -f "$0")")/ExpenseTrack" /var/www/html/ExpenseTrack
sed -i "s/const DB_HOST = .*/const DB_HOST = '${DB_HOST}';/" "$CFG"
sed -i "s/const DB_PASS = .*/const DB_PASS = '${DB_PASS}';/" "$CFG"
chown -R www-data:www-data /var/www/html/ExpenseTrack
systemctl restart apache2
php -r "require '${CFG}'; db(); echo \"Connexion DB OK\n\";"
if [ "$SEED" = "--seed" ]; then php /var/www/html/ExpenseTrack/database/seed_demo.php || true; fi
