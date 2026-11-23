# Graph'in Mailer

Transport SMTP authentifié pour tous les mails sortants du site (formulaires Enfold,
WooCommerce, cœur WordPress). Le mot de passe SMTP est chiffré et stocké hors de la base.

Le fichier principal est `graphin-mailer.php`. Les versions sont décrites dans `CHANGELOG.md`.

## API REST de configuration (depuis la 1.1.0)

Trois routes sous `/wp-json/graphin-mailer/v1/`, réservées aux administrateurs et
authentifiées par un mot de passe d'application WordPress (HTTPS obligatoire).

| Route | Méthode | Rôle |
|---|---|---|
| `/status` | GET | État et réglages actuels, sans secret |
| `/configure` | POST | Enregistre les réglages ; seuls les champs transmis changent |
| `/test` | POST | Envoie un mail de test (`to`) |

Champs de `/configure` : `preset`, `host`, `port`, `secure` (`ssl` ou `tls`), `username`,
`password`, `from_email`, `from_name`, `force_from`, `debug`. Le mot de passe n'est jamais
renvoyé. Si `wp-config.php` n'est pas modifiable, la route répond une erreur et ne change rien.

`/status` renvoie aussi `exposed_backups` (depuis la 1.1.1) : nombre de copies `.bak` de
`wp-config.php` laissées par la 1.1.0 dans la racine web et que l'extension n'a pas pu
supprimer. Il doit valoir 0.

## Copie de secours de wp-config.php (depuis la 1.1.1)

Avant chaque modification de `wp-config.php`, l'extension en fait une copie, une seule :

- dans le dossier parent de la racine web s'il est modifiable (sur OVH : le dossier
  personnel, au-dessus de `www/`), sinon à côté de `wp-config.php` ;
- nommée `wp-config-graphin-<empreinte>.php`, l'empreinte distinguant les sites qui
  partagent le même dossier personnel ;
- première ligne `<?php exit; ... ?>` : appelée par le web, elle ne renvoie rien.

Pour restaurer : télécharger la copie, retirer sa première ligne, la renvoyer sous le nom
`wp-config.php`. La première ligne de la copie rappelle le chemin d'origine.

## Tests

```
php tests/test-config.php
```

Sans WordPress ni base : le test simule un hébergement mutualisé dans un dossier
temporaire et vérifie l'emplacement, le nom, le contenu et la purge de la copie, ainsi
que la réponse du serveur web intégré de PHP quand la copie est dans la racine web.
