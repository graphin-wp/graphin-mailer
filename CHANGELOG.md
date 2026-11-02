# Historique des versions de Graph'in Mailer

Chaque nouvelle version s'ajoute en haut de ce fichier. Pour publier :
changer le numéro dans l'en-tête du fichier principal (Version: et la constante),
ajouter une entrée ici, puis Commit et Push dans GitHub Desktop.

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
