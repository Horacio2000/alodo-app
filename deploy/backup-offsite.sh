#!/usr/bin/env bash
# Copie les sauvegardes HORS du serveur (NF-09). Une sauvegarde qui reste sur le serveur
# disparaît avec lui en cas de panne ou de piratage.
# Exemple avec rclone vers un stockage objet (Backblaze B2, Scaleway, OVH…), configuré une fois avec « rclone config ».
# Cron conseillé (après la sauvegarde de 2 h) : 30 2 * * * bash /var/www/alodo/backup-offsite.sh
set -euo pipefail
rclone copy /var/backups/alodo alodo-backups:alodo-sauvegardes --max-age 48h
# On efface aussi là-bas ce qui a plus de 30 jours.
rclone delete alodo-backups:alodo-sauvegardes --min-age 30d
