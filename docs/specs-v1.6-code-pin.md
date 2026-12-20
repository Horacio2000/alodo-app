# Spécifications : amendement v1.6 (code PIN, plus aucun SMS)

Ce fichier résume ce qui change dans les trois documents officiels v1.5 du 18/12/2026 (Google Drive).
Les documents v1.6 sur le Drive contiennent ces changements. Ils sont appliqués dans le code par le lot 12.

**Décision (Horacio, 20/12/2026) :** on se connecte avec un code PIN à 6 chiffres. Le SMS est retiré complètement,
y compris des packs. On garde WhatsApp et l'e-mail.

---

## 1. Connexion (F-01, F-02, NF-12)

| Situation | Ce que fait la personne | Message envoyé |
|---|---|---|
| Inscription | Nom + numéro (+ e-mail facultatif), code reçu par WhatsApp ou e-mail, puis choix du PIN | 1 |
| Connexion habituelle | Numéro + code PIN à 6 chiffres | 0 |
| Nouveau téléphone, PIN oublié | « Code PIN oublié ? », code reçu par WhatsApp ou e-mail, puis nouveau PIN | 1 |
| Compte créé avant le lot 12 (sans PIN) | « Recevoir un code », puis choix du PIN | 1, une seule fois |

Règles du PIN :

- 6 chiffres exactement, tapés deux fois à la création ;
- refusés : un seul chiffre répété (111111), une suite (123456, 987654), un motif répété (121212, 123123),
  la fin de son propre numéro de téléphone ;
- stocké haché (bcrypt, comme un mot de passe), jamais en clair, jamais renvoyé par l'application ;
- 5 erreurs de suite bloquent le PIN 15 minutes ; un bon PIN remet le compteur à zéro ;
- en plus, 10 essais par minute au maximum depuis une même adresse IP ;
- le même message d'erreur pour un numéro inconnu et un mauvais PIN (on ne révèle pas qui a un compte) ;
- changer son PIN depuis le profil demande l'ancien, sauf juste après une connexion par code reçu ;
- la création et le changement du PIN sont inscrits au journal (sans le PIN).

Le code reçu (WhatsApp ou e-mail) garde ses règles du lot 11 : 6 chiffres, 10 minutes, 5 essais, 3 envois par
10 minutes, usage unique, lien magique dans l'e-mail.

## 2. Plus de SMS

Retirés : le canal SMS de connexion, les rappels par SMS, le quota SMS des groupes abonnés, les packs de SMS
(page Abonnement et espace admin), le plafond SMS d'Alodo, les tables `sms_messages` et `sms_credits`,
les variables `SMS_*`.

| Besoin | Moyen | Coût pour Alodo |
|---|---|---|
| Connexion habituelle | Code PIN | 0 FCFA |
| Code de connexion (1re fois, PIN oublié) | WhatsApp (modèle « authentification ») ou e-mail | 2 à 3 FCFA, ou 0 FCFA |
| Rappel à un membre | Lien WhatsApp ouvert par le trésorier | 0 FCFA |
| Rappel à tout le groupe | Partage WhatsApp, sans noms ni montants | 0 FCFA |
| Retards du jour, fin d'abonnement | Notification dans l'app et push PWA | 0 FCFA |

Un membre sans smartphone : le trésorier note sa cotisation pour lui et lui transmet son reçu (WhatsApp ou de vive voix).

## 3. Base de données

- `users` : `pin_hash`, `pin_set_at`, `pin_failed_attempts`, `pin_locked_until`.
- Supprimées : `sms_messages`, `sms_credits` (vides : aucun fournisseur SMS n'a été branché).

## 4. Adresses

| Adresse | Rôle |
|---|---|
| `GET/POST /connexion` | Numéro + code PIN |
| `GET/POST /connexion/code` | Recevoir un code (`?oubli=1` pour le PIN oublié) |
| `GET/PUT /profil/code-pin` | Créer ou changer son PIN |
| Supprimées | `POST /groupes/{id}/rappels/{membre}/sms`, `POST /admin/groupes/{id}/sms` |
