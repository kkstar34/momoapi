# Changelog

## 1.1.0

### Corrigé
- Le package fonctionne en PHP natif comme dans Laravel : plus de `require_once base_path(...)`, plus de fichier à modifier dans `vendor/`.
- Autoload sous Linux : le dossier `src/products` devient `src/Products` (PSR-4).
- `requestToPay()` renvoie `['referenceId', 'statusCode']` au lieu d'afficher la réponse avec `var_dump`.
- `getAccountBalance()` et `getAccountHolderInfo()` fonctionnent (ils appelaient un client HTTP inexistant).
- Les erreurs de l'API lèvent une `MomoException` (code HTTP et corps de la réponse) au lieu d'être affichées ou ignorées.
- `accessToken` accepte aussi bien l'objet `Token` que la chaîne du jeton.
- URL de production mise à jour (`https://proxy.momoapi.mtn.com`).
- UUID générés avec `random_bytes()` au lieu de `mt_rand()`.
- Plus d'avertissement « dynamic property » en PHP 8.2+.

### Ajouté
- Option `countryCode` (225 par défaut) : le package sert aussi hors de Côte d'Ivoire, et l'indicatif n'est plus ajouté deux fois.
- Option `baseUrl` pour forcer l'URL de l'API.
- `isAccountHolderActive()`, réponse `Balance`, en-tête `X-Callback-Url` quand `callbackUrl` est défini.
- Tests PHPUnit et intégration continue GitHub Actions (PHP 7.4 à 8.4).

## 1.0.0 (15/12/2020)
- Première version : Collections (requestToPay, statut), utilisateur et clé API sandbox, jeton OAuth.
