# Mettre Alodo en ligne sur un VPS

Ce guide installe Alodo sur un serveur loué (VPS), étape par étape. Compte environ 2 heures la première fois.
Tout se fait dans un terminal connecté au serveur en SSH.

**Avant de commencer, il te faut :**
- un VPS sous **Ubuntu 24.04** (2 Go de RAM suffisent pour le pilote) ;
- un **nom de domaine** (par exemple `alodo.bj` ou `alodo.app`), dont l'enregistrement `A` pointe vers l'adresse IP du VPS ;
- un **service d'envoi d'e-mails** pour les codes de connexion (par exemple l'offre gratuite de Brevo). Alodo n'envoie aucun SMS (lot 12) : au quotidien, on se connecte avec son code PIN, et le code reçu (première connexion, PIN oublié) part par e-mail, puis par WhatsApp quand le compte Meta est prêt.

Dans tout le guide, remplace `alodo.example` par ton domaine.

## 1. Sécuriser le serveur

Connecte-toi en `root`, puis :

```bash
apt update && apt upgrade -y
# Un utilisateur dédié : Alodo ne tourne jamais en root.
adduser alodo
usermod -aG www-data alodo
# Pare-feu : seulement SSH, HTTP et HTTPS.
ufw allow OpenSSH && ufw allow 'Nginx Full' && ufw enable
```

Conseil : connecte-toi avec une clé SSH plutôt qu'un mot de passe (`ssh-copy-id alodo@IP`), puis interdis la connexion root par mot de passe dans `/etc/ssh/sshd_config` (`PermitRootLogin prohibit-password`).

## 2. Installer les logiciels

```bash
apt install -y nginx postgresql git unzip curl \
  php8.3-fpm php8.3-cli php8.3-pgsql php8.3-mbstring php8.3-xml php8.3-curl php8.3-gd php8.3-intl php8.3-zip php8.3-bcmath
# Composer (gestionnaire de paquets PHP)
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
# Node.js 22 (pour construire le CSS et le JS)
curl -fsSL https://deb.nodesource.com/setup_22.x | bash - && apt install -y nodejs
# Certbot (certificats HTTPS gratuits Let's Encrypt)
apt install -y certbot python3-certbot-nginx
```

Vérifie que PostgreSQL est en version 16 : `psql --version`.

## 3. Créer la base de données

```bash
sudo -u postgres psql
```

Dans PostgreSQL (choisis un long mot de passe et note-le dans un gestionnaire de mots de passe) :

```sql
CREATE USER alodo WITH PASSWORD 'un-long-mot-de-passe';
CREATE DATABASE alodo OWNER alodo;
\q
```

## 4. Préparer les dossiers

```bash
mkdir -p /var/www/alodo/{releases,shared} /var/backups/alodo
chown -R alodo:www-data /var/www/alodo /var/backups/alodo
```

Organisation :
- `releases/` : une version du code par mise en ligne ;
- `current` : un lien vers la version en service (Nginx pointe ici) ;
- `shared/` : ce qui ne change pas d'une version à l'autre (le `.env`, les photos envoyées).

En tant qu'utilisateur `alodo` (`su - alodo`) :

```bash
cd /var/www/alodo
git clone --depth 1 https://github.com/Horacio2000/alodo-app.git tmp
cp tmp/.env.production.example shared/.env
cp -r tmp/storage shared/storage
cp tmp/deploy/deploy.sh tmp/deploy/backup-offsite.sh tmp/deploy/nginx-alodo.conf .
rm -rf tmp
nano shared/.env   # remplir APP_URL et DB_PASSWORD
```

La clé de l'application se génère après le premier déploiement (étape 6).

## 5. Nginx et HTTPS

En `root` :

```bash
cp /var/www/alodo/nginx-alodo.conf /etc/nginx/sites-available/alodo
sed -i 's/alodo.example/TON-DOMAINE/' /etc/nginx/sites-available/alodo
ln -s /etc/nginx/sites-available/alodo /etc/nginx/sites-enabled/
rm /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
certbot --nginx -d TON-DOMAINE --redirect
```

Certbot installe le certificat, ajoute la redirection HTTP → HTTPS et le renouvelle tout seul.

Le script de déploiement recharge PHP : autorise l'utilisateur `alodo` à le faire sans mot de passe, et rien d'autre.

```bash
echo 'alodo ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.3-fpm' > /etc/sudoers.d/alodo
```

## 6. Premier déploiement

En tant que `alodo` :

```bash
bash /var/www/alodo/deploy.sh
cd /var/www/alodo/current
php artisan key:generate --force   # écrit APP_KEY dans shared/.env, une seule fois
php artisan optimize
php artisan alodo:admin 01XXXXXXXX  # ton numéro : te nommer administrateur
```

Ouvre `https://TON-DOMAINE` : la page d'accueil doit s'afficher, avec le cadenas.

Pour chaque nouvelle version (après la fusion d'une PR) : `bash /var/www/alodo/deploy.sh`. Si la nouvelle version pose problème, on revient à la précédente en refaisant pointer `current` :

```bash
ls /var/www/alodo/releases                     # voir les versions
ln -sfn /var/www/alodo/releases/AVANT /var/www/alodo/current && sudo systemctl reload php8.3-fpm
```

(Attention : une migration déjà passée n'est pas annulée par ce retour en arrière.)

## 7. Tâches planifiées (pénalités, sauvegardes, notifications)

En tant que `alodo`, `crontab -e`, puis ajoute :

```
* * * * * cd /var/www/alodo/current && php artisan schedule:run >> /dev/null 2>&1
30 2 * * * bash /var/www/alodo/backup-offsite.sh >> /var/www/alodo/shared/storage/logs/offsite.log 2>&1
```

La première ligne lance le planificateur de Laravel chaque minute. C'est lui qui décide : pénalités à 1 h, sauvegarde à 2 h, notifications du matin à 8 h (`routes/console.php`). Vérifie avec `php artisan schedule:list`.

## 8. Sauvegardes (NF-09)

- Chaque nuit à 2 h : `alodo:sauvegarde --verifier` crée `/var/backups/alodo/alodo-AAAA-MM-JJ-HHMMSS.dump`, vérifie qu'il se relit, et efface ceux de plus de 30 jours.
- **Copie hors du serveur** : une sauvegarde qui reste sur le VPS disparaît avec lui. Crée un espace de stockage objet (Backblaze B2, Scaleway, OVH… quelques centaines de FCFA par mois pour ce volume), installe `rclone` (`apt install rclone`), configure-le avec `rclone config` sous le nom `alodo-backups`. Le script `backup-offsite.sh` copie alors chaque nuit.
- **Test de restauration, une fois par mois** (exigé par NF-09) : on restaure la dernière sauvegarde dans une base à part, et on vérifie qu'elle contient bien les données.

```bash
sudo -u postgres createdb -O alodo alodo_test_restauration
pg_restore --no-owner -d alodo_test_restauration -U alodo -h 127.0.0.1 $(ls -1t /var/backups/alodo/*.dump | head -1)
psql -U alodo -h 127.0.0.1 alodo_test_restauration -c "SELECT count(*) FROM operations;"
sudo -u postgres dropdb alodo_test_restauration
```

Note la date et le nombre d'opérations dans un carnet : c'est la preuve que la restauration marche.

## 9. Surveillance (NF-08)

- **Disponibilité** : crée un compte gratuit sur un service de sonde (UptimeRobot, Better Stack…) et surveille `https://TON-DOMAINE/up` toutes les 5 minutes. Cette adresse répond 200 si l'application démarre. Tu reçois un e-mail ou un SMS si le site tombe.
- **Erreurs** : elles sont écrites dans `/var/www/alodo/shared/storage/logs/laravel-AAAA-MM-JJ.log`. Plus tard, on pourra brancher Sentry (offre gratuite) pour recevoir une alerte à chaque erreur.

## 10. Messagerie (lot 11)

Remplis ces variables dans `shared/.env` (jamais dans `.env.example`), puis `php artisan optimize` :

- **E-mail (obligatoire pour le pilote)** : `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`. Vérifie ton domaine chez le service d'envoi, sinon les e-mails partent en spam. Garde `LOGIN_CHANNELS=email`. Pour tester : `php artisan alodo:test-email ton@adresse.com`.
- **Notifications push** : `php artisan alodo:vapid`, puis copie `VAPID_PUBLIC_KEY` et `VAPID_PRIVATE_KEY`.
- **WhatsApp (plus tard)** : compte Meta Business vérifié, modèle d'authentification `alodo_code_connexion` approuvé, puis `WHATSAPP_DRIVER=cloud`, `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, et `LOGIN_CHANNELS=whatsapp,email`. Coût : environ 2 à 3 FCFA par code.
- **SMS** : retiré au lot 12. Si ton ancien `shared/.env` contient encore des variables `SMS_*`, tu peux les effacer : elles ne servent plus. Remplace aussi `SMS_SHOW_CODE_IN_LOCAL` par `LOGIN_SHOW_CODE_IN_LOCAL=false`.

Détails : `docs/lot-11-explications.md` et `docs/lot-12-explications.md`.

## 11. Avant d'ouvrir le pilote

- [ ] **E-mail** configuré : demande un code de connexion par e-mail et vérifie qu'il arrive (et pas dans les spams).
- [ ] **Code PIN** : après ce premier code, choisis ton PIN, déconnecte-toi et reconnecte-toi avec le numéro et le PIN.
- [ ] HTTPS actif (cadenas), `APP_DEBUG=false` dans `shared/.env`.
- [ ] Une sauvegarde manuelle réussie : `php artisan alodo:sauvegarde --verifier`, puis un test de restauration.
- [ ] La sonde de disponibilité envoie bien une alerte (coupe Nginx 10 minutes pour essayer).
- [ ] Ton compte est administrateur (`/admin` s'ouvre).
- [ ] **Informations légales** (QA-01) : pendant le pilote, ce qui manque s'affiche « En cours » sur le site. Pour la version publique, remplace chaque `<x-site.en-cours />` et `class="en-cours"` de `resources/views/site/` par la vraie information (`grep -rn en-cours resources/views/site`).
- [ ] `SITE_WHATSAPP` rempli dans `shared/.env` (numéro du bouton WhatsApp du site).
