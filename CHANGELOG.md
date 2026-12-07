# Historique des versions de Graph'in Mailer

Chaque nouvelle version s'ajoute en haut de ce fichier. Pour publier :
changer le numéro dans l'en-tête du fichier principal (Version: et la constante),
ajouter une entrée ici, puis Commit et Push dans GitHub Desktop.

## 1.1.3 (2026-12-07)

L'extension n'est plus masquée dans la liste des extensions : elle y apparaît comme les autres
et reçoit sa mise à jour comme les autres.

- Le filtre qui la retirait de la liste et la constante `GRAPHIN_MAILER_REVEAL` disparaissent.
- Le chargeur permanent (mu-plugin) reste : le transport SMTP continue de fonctionner même si
  l'extension est désactivée. Le lien « Désactiver » reste retiré tant que le chargeur est là.

## 1.1.2 (2026-12-07)

Mises à jour automatiques depuis les releases GitHub.

- Nouvelle classe `includes/class-graphin-gh-updater.php`, la même que dans Graph'in Code et
  Graph'in Object Cache : l'extension propose ses nouvelles versions à WordPress, vérifie
  l'empreinte SHA-256 du zip avant de l'installer, et l'installe seule 24 h après la
  publication de la release.
- Arrêt des installations automatiques : `define( 'GRAPHIN_AUTOUPDATE', false );` dans
  `wp-config.php`, ou le filtre `graphin_updater_auto`. Le bouton manuel reste disponible.
- Aucun changement du transport SMTP.
- Tests : `php tests/test-updater.php` (sans WordPress).

## 1.1.1 (2026-11-23)

Correctif de sécurité : la copie de secours de `wp-config.php` n'est plus jamais
téléchargeable.

- Avant : chaque enregistrement du mot de passe laissait une copie
  `wp-config-graphin-AAAAMMJJHHMMSS.bak` à côté de `wp-config.php`, dans la racine web.
  Apache la servait en clair (HTTP 200), avec les identifiants de la base de données.
  Les copies s'accumulaient à chaque enregistrement.
- La copie est maintenant rangée dans le dossier parent de la racine web (sur OVH, le
  dossier personnel au-dessus de `www/`) quand PHP peut y écrire, sinon à côté de
  `wp-config.php`. Dans les deux cas elle porte un nom en `.php`
  (`wp-config-graphin-<empreinte>.php`) et sa première ligne est `<?php exit;` : appelée
  par le web, elle renvoie une page vide.
- Une seule copie est gardée : l'état d'avant la dernière écriture réussie.
- Si la copie ne peut pas être écrite (disque plein), `wp-config.php` n'est pas modifié.
  Une écriture incomplète de `wp-config.php` est signalée, avec le chemin de la copie.
- Mise à jour : les anciennes copies `.bak` de la 1.1.0 sont supprimées au premier
  chargement de la 1.1.1. Si l'extension n'a pas pu les supprimer, la page de réglages
  les signale et `GET /status` renvoie leur nombre (`exposed_backups`).
- La suppression de l'extension efface aussi sa copie de secours.
- Le retrait de la constante ne laisse plus une ligne vide de plus dans `wp-config.php`
  à chaque enregistrement.
- Test : `php tests/test-config.php` (sans WordPress).

## 1.1.0 (2026-11-02)

Ajout d'une API REST de configuration, pour régler le plugin à distance sans passer par
l'administration (utilisée par le skill de déploiement de la boîte envoi@).

- `GET  /wp-json/graphin-mailer/v1/status` : état et réglages, sans aucun secret.
- `POST /wp-json/graphin-mailer/v1/configure` : enregistre serveur, compte, expéditeur et
  mot de passe (chiffré dans wp-config.php). Seuls les champs transmis sont modifiés.
- `POST /wp-json/graphin-mailer/v1/test` : envoie un mail de test.
- Accès réservé aux administrateurs (mot de passe d'application WordPress, HTTPS).
- Aucune route ne touche aux formulaires du site ni à l'adresse qui reçoit les demandes.

## 1.0.1 (2026-08-31)

Version de référence importée dans GitHub depuis le dossier A WEB.
