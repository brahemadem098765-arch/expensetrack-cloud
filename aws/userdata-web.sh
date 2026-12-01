#!/bin/bash
# User data de l'EC2 « web » : installe la pile (Apache, PHP). Le code est déployé ensuite avec deploy-web.sh.
export DEBIAN_FRONTEND=noninteractive
apt-get update -y && apt-get install -y apache2 php php-mysql libapache2-mod-php php-mbstring mysql-client unzip
a2enmod headers
cat > /etc/apache2/conf-available/expensetrack.conf <<'CONF'
<Directory /var/www/html/>
    AllowOverride All
</Directory>
CONF
a2enconf expensetrack
systemctl restart apache2
