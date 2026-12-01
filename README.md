# ExpenseTrack — Déploiement et migration d'une application web multi-tiers
### De la VM locale (VirtualBox / Vagrant) au Cloud AWS Academy

Mini-projet **Virtualisation et Cloud Computing** — Proposition 1.

**Équipe :** Adem Brahem · Ahmed Bouzaabia · Kacem Ouslety · Hedi Derbel

| Livrable | Emplacement |
|---|---|
| Rapport complet avec captures et schémas (PDF) | [`docs/Rapport_Complet_ExpenseTrack.pdf`](docs/Rapport_Complet_ExpenseTrack.pdf) |
| Vidéo de démonstration | **VIDEO_LINK** (voir *Releases* du dépôt) |
| Code de l'application | [`ExpenseTrack/`](ExpenseTrack/) |
| Partie locale (Vagrant) | [`Vagrantfile`](Vagrantfile), [`scripts/`](scripts/) |
| Partie AWS | [`aws/`](aws/) |

---

## 1. Présentation

**ExpenseTrack** est une application de gestion des revenus et des dépenses (PHP 8, Apache, MySQL) avec un espace utilisateur (tableau de bord, transactions, budgets, statistiques) et un espace administrateur.

L'objectif est de la déployer en deux tiers (serveur web et base de données) :
1. **En local**, sur deux machines virtuelles VirtualBox pilotées par Vagrant.
2. **Sur AWS Academy**, avec un VPC, deux instances EC2 et des Security Groups.

## 2. Architecture

**Local (réseau host-only 192.168.56.0/24)**

```
Navigateur --(8080 -> 80)--> VM web 192.168.56.10 --(3306)--> VM db 192.168.56.11
```

**AWS (VPC 10.0.0.0/16, sous-réseau public 10.0.1.0/24, us-east-1)**

```
Internet --(80)--> Internet Gateway --> EC2 web 10.0.1.10 --(3306)--> EC2 db 10.0.1.20
                                        SG-web                         SG-db
```

| Groupe | Port | Source |
|---|---|---|
| SG-web | 80 (HTTP) | 0.0.0.0/0 |
| SG-web | 22 (SSH) | IP de l'administrateur (/32) |
| SG-db | 3306 (MySQL) | SG-web |
| SG-db | 22 (SSH) | SG-web |

La base n'est **jamais** ouverte sur Internet : seul le serveur web peut joindre le port 3306.

## 3. Structure du dépôt

```
Vagrantfile          Deux VM : db (192.168.56.11) et web (192.168.56.10)
scripts/             provision-db.sh, provision-web.sh (provisioning Vagrant)
aws/                 userdata-db.sh, userdata-web.sh, deploy-web.sh (AWS)
ExpenseTrack/        Code de l'application
docs/                Rapport PDF
```

## 4. Lancer la partie locale

**Prérequis :** VirtualBox et Vagrant installés (testé avec VirtualBox 7.2.2 et Vagrant 2.4.9). Le chemin du projet ne doit pas contenir d'espace (ex. `C:\projet-cloud`).

```powershell
cd C:\projet-cloud
vagrant up          # première fois : 10 à 20 minutes
vagrant status      # db et web doivent être en "running"
```

Ouvrir : **http://localhost:8080/ExpenseTrack/**
Compte de démonstration : `demo@expensetrack.tn` / `Demo@2026!`

Test de la liaison web vers base :

```powershell
vagrant ssh web -c "mysql -h 192.168.56.11 -u expensetrack -p -e 'SHOW TABLES' expensetrack"
```

Arrêt : `vagrant halt`.

## 5. Déployer sur AWS Academy

1. **Réseau :** créer le VPC `expensetrack-vpc` (10.0.0.0/16) avec un sous-réseau public (10.0.1.0/24), une Internet Gateway et une table de routage publique. Pas de NAT Gateway.
2. **Security Groups :** créer `SG-web` et `SG-db` selon le tableau de la section 2.
3. **Instances EC2 (t2.micro, Ubuntu) :**
   - `expensetrack-db` : IP privée `10.0.1.20`, groupe `SG-db`, User Data = `aws/userdata-db.sh`.
   - `expensetrack-web` : IP privée `10.0.1.10`, groupe `SG-web`, User Data = `aws/userdata-web.sh`.
4. **Déployer le code** depuis le poste :

```bash
scp -i labsuser.pem -r ExpenseTrack aws/deploy-web.sh ubuntu@<IP_PUBLIQUE_WEB>:~/
ssh -i labsuser.pem ubuntu@<IP_PUBLIQUE_WEB> \
  'sudo bash ~/deploy-web.sh 10.0.1.20 <MOT_DE_PASSE> --seed'
```

5. Ouvrir **http://\<IP_PUBLIQUE_WEB\>/ExpenseTrack/**.

> Les IP publiques changent à chaque redémarrage du Learner Lab. Les IP privées (10.0.1.10 et 10.0.1.20) sont fixes.

## 6. Tests de connectivité et de sécurité

Depuis le poste (PowerShell) :

```powershell
curl.exe -I http://<IP_WEB>/ExpenseTrack/                      # 200 OK ou 302
curl.exe -I http://<IP_WEB>/ExpenseTrack/config/database.php   # 403 Forbidden
Test-NetConnection <IP_DB> -Port 3306                          # TcpTestSucceeded : False
```

Depuis le serveur web (SSH) :

```bash
sudo systemctl is-active apache2                                            # active
mysql -h 10.0.1.20 -u expensetrack -p -e 'SHOW TABLES' expensetrack         # 4 tables
```

| Test | Résultat | Conclusion |
|---|---|---|
| Site accessible depuis Internet | 200 OK | Le port 80 de SG-web est ouvert |
| `config/database.php` | 403 Forbidden | Les identifiants ne sont pas lisibles |
| Port 3306 depuis Internet | False | La base n'est pas exposée |
| `SHOW TABLES` depuis l'EC2 web | 4 tables | Le web atteint la base en réseau privé |

## 7. Limites et améliorations

- Placer la base dans un sous-réseau privé (avec NAT Gateway) ou utiliser Amazon RDS.
- Associer une Elastic IP au serveur web et ajouter HTTPS.
- Automatiser l'infrastructure avec Terraform ou la CLI AWS.

## 8. Sécurité

- Le fichier `labsuser.pem` (clé AWS) n'est **pas** publié : il est exclu par `.gitignore`.
- Les mots de passe présents dans les scripts sont des valeurs de démonstration pour ce projet pédagogique et doivent être changés pour tout usage réel.
