# ExpenseTrack

Gestion personnelle des revenus et dépenses (PHP 8+, MySQL, PDO, Chart.js) — devise : DT (TND).

## Installation sur Ubuntu Server (Apache + PHP + MySQL)

```bash
sudo apt update
sudo apt install -y apache2 mysql-server php php-mysql libapache2-mod-php php-mbstring unzip
sudo unzip ExpenseTrack.zip -d /var/www/html/
sudo chown -R www-data:www-data /var/www/html/ExpenseTrack
```

### Base de données
```bash
sudo mysql
```
```sql
CREATE USER 'expensetrack'@'localhost' IDENTIFIED BY 'ChangeMe_2026!';
CREATE DATABASE IF NOT EXISTS expensetrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON expensetrack.* TO 'expensetrack'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```
Importez le schéma **une seule fois** (pour repartir de zéro : `DROP DATABASE expensetrack;` puis recréer) :
```bash
sudo mysql < /var/www/html/ExpenseTrack/database/expensetrack.sql
```
Changez le mot de passe dans `config/database.php` si vous avez choisi un autre.

### Compte et données de démonstration (mot de passe haché avec password_hash)
```bash
php /var/www/html/ExpenseTrack/database/seed_demo.php
```
- Email : `demo@expensetrack.tn`
- Mot de passe : `Demo@2026!`

(Les données couvrent les 6 derniers mois, avec des budgets pour le mois courant. Le script refuse de s'exécuter via le web.)

### Apache
```bash
sudo a2enmod headers
sudo systemctl restart apache2
```
Pour que `.htaccess` fonctionne, autorisez-le (si besoin) dans `/etc/apache2/apache2.conf` :
```
<Directory /var/www/html/>
    AllowOverride All
</Directory>
```
puis `sudo systemctl restart apache2`.

### URL
**http://localhost/ExpenseTrack/** (ou `http://IP_DU_SERVEUR/ExpenseTrack/`)

### XAMPP
Copiez le dossier dans `htdocs`, importez `database/expensetrack.sql` via phpMyAdmin, mettez `DB_USER='root'` et `DB_PASS=''` dans `config/database.php`, puis lancez `php database/seed_demo.php` (ou `C:\xampp\php\php.exe database\seed_demo.php`).

> Chart.js, Lucide et la police Inter sont chargés via CDN : une connexion Internet est nécessaire côté navigateur (ou téléchargez-les dans `assets/`).

## Tests à réaliser
1. Inscription : champs vides, email invalide, mot de passe faible, confirmation différente, email déjà utilisé, inscription valide → redirection dashboard.
2. Connexion : mauvais identifiants (message d'erreur), bons identifiants ; accès direct à `dashboard.php` déconnecté → redirection vers `login.php`.
3. Dashboard (compte démo) : revenus/dépenses du mois, solde, budget restant, % utilisé, catégorie la plus coûteuse, 2 graphiques, 6 dernières transactions.
4. Transactions : ajouter un revenu et une dépense ; modifier ; supprimer (confirmation) ; recherche par titre ; filtres type/catégorie/dates ; pagination (>15 lignes) ; le sélecteur de catégorie s'adapte au type.
5. Budgets : créer (doublon catégorie/mois refusé), modifier, supprimer ; barre verte < 80 %, orange ≥ 80 %, rouge > 100 % avec alerte ; changer de mois.
6. Statistiques : changer la période (dont personnalisée) ; graphiques et classement mis à jour ; période vide → état vide.
7. Profil : changer nom/email (email déjà pris refusé) ; changer le mot de passe (ancien incorrect refusé), se reconnecter avec le nouveau.
8. Sécurité : créer 2 comptes et vérifier qu'aucun ne voit les données de l'autre ; soumettre un formulaire sans jeton CSRF (erreur 419) ; tenter `<script>` dans un titre (affiché échappé) ; modifier l'`id` d'une transaction d'un autre utilisateur dans la requête (aucun effet).
9. Persistance : se déconnecter, se reconnecter : les données sont conservées.


---

# 🛡️ Espace Administrateur (v2)

## Mise à jour d'une installation existante
```bash
cd /var/www/html/ExpenseTrack
# 1) Sauvegarde conseillée
sudo mysqldump expensetrack > backup_avant_admin.sql
# 2) Migration (ajoute role, status, last_login_at ; données conservées ; relançable sans risque)
sudo mysql expensetrack < database/migration_admin.sql
# 3) Créer le premier administrateur (mot de passe saisi à l'invite, jamais stocké en clair)
php database/create_admin.php
```
Nouvelle installation : `expensetrack.sql` contient déjà les nouvelles colonnes, aucune migration n'est nécessaire.

## Accès
Connectez-vous sur `http://localhost/ExpenseTrack/login.php` avec le compte admin : redirection automatique vers `/admin/`.
Un utilisateur normal qui ouvre `/admin/…` reçoit une erreur 403. Le lien « Administration » apparaît dans la sidebar utilisateur pour les admins, et « Back to User Dashboard » dans la sidebar admin.

Pour promouvoir un compte existant : relancez `php database/create_admin.php` avec son email (réponse « oui »). Il n'existe volontairement **aucun formulaire** permettant de devenir admin.

## Données de démonstration pour les graphiques (optionnel)
```bash
php database/seed_admin_demo.php
```
Crée 24 utilisateurs fictifs (`*@example.test`, mot de passe aléatoire inutilisable) avec ~7 mois d'historique. Supprimables depuis Users Management.

## Fichiers ajoutés / modifiés
- **Nouveaux** : `admin/` (index, analytics, users, categories, settings, `includes/`, `api/` : dashboard-stats, charts-data, users-data), `assets/css/admin.css`, `assets/js/admin.js`, `database/migration_admin.sql`, `database/create_admin.php`, `database/seed_admin_demo.php`.
- **Modifiés** : `includes/functions.php` (fuseau Africa/Tunis, `app_url`, `json_out`), `includes/auth.php` (rôle/statut, blocage des comptes désactivés), `login.php` (refus des comptes désactivés, redirection admin), `register.php` (rôle `user` forcé), `includes/sidebar.php` (lien Administration), `database/expensetrack.sql`.

## Règles de sécurité de l'espace admin
Rôle vérifié côté serveur à chaque page et chaque endpoint JSON · CSRF sur toutes les actions · requêtes préparées · sorties échappées · les admins ne peuvent pas être désactivés/supprimés depuis l'interface ni modifier leur propre statut · aucune donnée financière individuelle n'est exposée (uniquement des comptages agrégés) · suppression d'un utilisateur = suppression de ses données dans une transaction SQL.

## Tests admin à réaliser
1. Utilisateur normal → `/admin/index.php` : 403. Déconnecté → redirection login.
2. Admin → Overview : 4 cartes (skeleton puis valeurs), notifications, 5 graphiques ; vérifiez les totaux avec `SELECT COUNT(*) FROM users;`.
3. Analytics : changer la période 3/6/12/24 mois ; tableau de classement des catégories.
4. Users : recherche nom/email, filtres rôle/statut, pagination ; bouton « œil » (fiche) ; désactiver → se connecter avec ce compte (refusé) ; réactiver ; supprimer (modale) ; vérifier que les lignes admin n'ont ni désactivation ni suppression.
5. Categories : ajouter, modifier (changement de type refusé si incohérent), supprimer une catégorie sans transaction, supprimer une catégorie utilisée (réaffectation obligatoire, transactions conservées).
6. Settings : changer nom/email/mot de passe ; basculer les préférences (animations, tableaux compacts) ; infos application.
7. Espace utilisateur : dashboard, transactions, budgets, statistiques et profil fonctionnent comme avant.
