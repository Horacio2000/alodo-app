# Spécifications techniques : amendement v1.5 (messagerie sans budget SMS)

Ce fichier modifie « 3 - Spécifications techniques » v1.4 du 05/12/2026 (Google Drive).
Le document Drive n'a pas été touché : le texte ci-dessous est prêt à y être collé.
Il est appliqué dans le code par le lot 11.

**Décision (Horacio, 18/12/2026) :** Alodo démarre sans budget SMS. La connexion se fait par WhatsApp ou par e-mail,
les rappels passent par WhatsApp, les alertes par les notifications de l'app. Le SMS devient un secours plafonné,
payé par les groupes abonnés.

---

## Section 8 : Messagerie (remplace « Messagerie : WhatsApp et SMS »)

### 8.1 Principe

Chaque message passe par le moyen le moins cher qui marche. Le SMS est le dernier recours.

| Besoin | Moyen principal | Coût pour Alodo | Secours |
|---|---|---|---|
| Code de connexion | WhatsApp (modèle « authentification » de Meta) | environ 2 à 3 FCFA par code | E-mail, puis SMS |
| Code de connexion | E-mail avec code et lien magique | 0 FCFA (offre gratuite d'un service d'envoi) | WhatsApp, puis SMS |
| Rappel à un membre | Lien WhatsApp (wa.me) ouvert par le trésorier | 0 FCFA | SMS payé par le groupe |
| Rappel à tout le groupe | Partage WhatsApp, sans noms ni montants | 0 FCFA | aucun |
| Reçu de paiement | Lien WhatsApp (inchangé) | 0 FCFA | aucun |
| Retards du jour, fin d'abonnement | Notification dans l'app et push PWA | 0 FCFA | aucun |

### 8.2 Connexion

- La personne choisit où recevoir son code : WhatsApp (proposé en premier), e-mail ou SMS.
- L'ordre et la liste des moyens se règlent avec `LOGIN_CHANNELS`. Un moyen absent de la liste est refusé par le serveur.
- WhatsApp : WhatsApp Cloud API de Meta, modèle d'authentification avec bouton « copier le code ».
  Il faut un compte WhatsApp Business vérifié et un modèle approuvé par Meta.
- E-mail : le message contient le code et, pour un compte existant, un lien magique signé, valable 10 minutes et à usage unique.
  Le lien ouvre une page avec un bouton « Me connecter » (POST), pour que les robots des messageries ne consomment pas le lien.
- L'e-mail est facultatif à l'inscription. Il devient obligatoire si la personne choisit de recevoir son code par e-mail.
  On peut l'ajouter plus tard dans le profil.
- SMS : seulement en secours, plafonné à `SMS_PLATFORM_MONTHLY_CAP` par mois pour toute la plateforme (50 par défaut).
  Au-delà, le serveur refuse et propose WhatsApp ou l'e-mail.
- La limite de demandes de code (3 en 10 minutes par numéro) s'applique à tous les moyens ensemble.
- Depuis la page du code, la personne peut demander le code par un autre moyen.

### 8.3 Rappels

- Rappel individuel : lien wa.me avec le message prêt (inchangé).
- Rappel au groupe : un message à partager dans le groupe WhatsApp. Il ne contient ni noms ni montants
  (confidentialité), seulement le nombre de membres en retard. Chacun voit son montant dans son lien Alodo.
- Rappel par SMS : bouton « Envoyer par SMS » pour un membre sans WhatsApp, réservé au président et au trésorier
  d'un groupe abonné (voir 8.4).

### 8.4 SMS payés par les groupes

| Offre | SMS inclus par mois | Packs | Plafond par groupe et par mois |
|---|---|---|---|
| Gratuite | 0 | non | 0 |
| Payante (abonnement en cours) | `SMS_INCLUDED_PER_MONTH` (20 par défaut) | oui | `SMS_GROUP_MONTHLY_CAP` (200 par défaut) |

- Packs (prix provisoires) : 50 SMS pour 1 500 FCFA, 150 SMS pour 4 000 FCFA.
- Paiement par Mobile Money. Pendant le pilote, le groupe écrit à Alodo sur WhatsApp, paie,
  et l'administrateur ajoute le pack depuis l'espace admin (comme pour les abonnements manuels).
- Ordre de consommation : d'abord le quota inclus du mois, puis les crédits de packs. Les crédits de packs n'expirent pas.
- Le plafond mensuel s'applique même s'il reste des crédits : il protège contre une erreur ou un abus.
- Chaque SMS est enregistré (table `sms_messages`) avant l'envoi, sous verrou, pour qu'aucun dépassement ne soit possible.

### 8.5 Notifications

- Dans l'app : une cloche avec le nombre de notifications non lues, et une page Notifications.
- Sur le téléphone : notifications push de la PWA (Web Push, clés VAPID). La personne les active depuis la page Notifications.
- Chaque matin à 08:00 (`config/alodo.php`, `notifications.daily_at`) : résumé des retards au président et au trésorier ;
  alerte de fin d'abonnement au président, 7, 3 et 1 jour(s) avant, puis le dernier jour.
- Sur iPhone, le push ne marche que si Alodo est installé sur l'écran d'accueil (iOS 16.4 ou plus).

---

## Section 6 : Sécurité (lignes à remplacer dans le tableau)

| Sujet | Mesure |
|---|---|
| Authentification | Code à 6 chiffres par WhatsApp, e-mail ou SMS, valable 10 minutes, stocké haché. Lien magique e-mail signé, à usage unique. Pas de mot de passe. |
| Abus | Limite de 3 demandes de code en 10 minutes par numéro, tous moyens confondus. Plafond mensuel de SMS pour la plateforme et pour chaque groupe. Limite de 10 ouvertures de lien magique par minute. |
| Secrets | Jeton WhatsApp, clé privée VAPID et mot de passe e-mail uniquement dans `.env`, jamais dans `.env.example`. |

## Section 9 : Coûts (ligne « SMS | à confirmer » à remplacer)

| Poste | Coût estimé |
|---|---|
| WhatsApp (codes de connexion) | environ 2 à 3 FCFA par code (tarif Meta « authentification », zone Reste de l'Afrique) |
| E-mail (codes de connexion) | 0 FCFA avec une offre gratuite (par exemple 300 e-mails par jour chez Brevo) |
| SMS de secours (connexion) | plafonné à 50 par mois, à la charge d'Alodo |
| SMS des groupes | payés par les groupes (quota inclus et packs) |
| Notifications push | 0 FCFA |

## Plan des lots (à ajouter)

- **Lot 11 : messagerie sans budget SMS** (fait) : connexion WhatsApp et e-mail, SMS de secours plafonné,
  rappel au groupe WhatsApp, quota et packs SMS, notifications dans l'app et push.
- Le passage à l'API WhatsApp pour les reçus et rappels automatiques reste en V3, comme prévu en v1.4.
