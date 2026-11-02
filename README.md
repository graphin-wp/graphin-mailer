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
