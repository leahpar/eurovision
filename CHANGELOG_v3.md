# Changelog v3 - Préparation Miss France 2027

Tests validés sous PHP 8.5 : 64 tests PHPUnit, lint Twig/YAML, scénarios navigateur (Playwright).

---

## Tests unitaires remis à jour

**Problème :** les 18 tests échouaient. Ils dataient d'avant le mode multi-événements : paramètre `app.mode`, JSON de config plus imbriqué sous une clé `eurovision`, IDs `usr_*`.

**Solution :** les tests sont réécrits sur un vrai dossier temporaire, sans passer par la réflexion. Ils couvrent les votes, les classements, les stats, l'admin, et vérifient que `eurovision.json` et `missfrance.json` sont valides. Ils ont révélé un bug, corrigé : `ConfigService` plantait si `teams` ou `performances` manquait dans le JSON.

**Fichiers :** `tests/Service/*`, `src/Service/ConfigService.php`

---

## Dépendances

**Problème :** `composer audit` remontait 81 failles connues (Symfony 7.4.8, Twig). Le lock exigeait PHP 8.4 alors que `composer.json` annonçait 8.2.

**Solution :** `composer update` dans la branche 7.4 (LTS), qui passe en 7.4.24. Le minimum PHP passe à 8.4 (prod en 8.5).

**Impact :** 0 faille. La version PHP du serveur doit être ≥ 8.4.

---

## Votes perdus lors d'écritures simultanées

**Problème :** le verrou ne couvrait que l'écriture du fichier de votes. Chaque requête repartait donc d'une copie périmée, et la dernière à écrire effaçait les autres. En plus, le verrou n'attendait pas son tour : il échouait directement. Mesuré avec 40 joueurs simultanés : seuls ~21 comptes étaient créés et environ un tiers des votes disparaissaient.

**Solution :** `VoteService::updateVotes()` enchaîne verrou bloquant, relecture, modification puis écriture. L'écriture est atomique (fichier temporaire puis `rename`), avec un verrou par fichier de votes. La migration de l'ancien format, qui écrivait sans verrou, est supprimée.

**Impact :** 40/40 comptes et 40/40 votes en test de charge.

**Fichiers :** `src/Service/VoteService.php`

---

## Protection de l'administration

**Problème :** `/api/admin/*` (reset des votes, suppression et modification de joueurs) n'était pas protégé : seul `^/admin` l'était. Le mot de passe était commité en clair, et un second mot de passe dans `config/packages/dev/security.yaml` l'écrasait en dev.

**Solution :** les routes passent sous `/admin/api/*`, couvertes par le firewall, comme le choix du participant en cours (`/admin/api/set-current-contestant/{id}` : la page résultats demande le mot de passe admin au premier clic). Le mot de passe est lu depuis `ADMIN_PASSWORD`. Le fichier de sécurité dev est supprimé.

**Impact :** ⚠️ définir `ADMIN_PASSWORD` dans le `.env.local` du serveur, sinon l'admin est inaccessible. Les anciens mots de passe restent visibles dans l'historique git : en choisir un nouveau.

**Fichiers :** `config/packages/security.yaml`, `src/Controller/AdminController.php`, `src/Controller/ResultsController.php`, `templates/admin/index.html.twig`, `templates/results/index.html.twig`, `.env`

---

## Suivi auto : SSE → fichier statique

**Problème :** chaque téléphone en suivi auto monopolisait un processus php-fpm, ce qui risquait de saturer le serveur. Le participant courant était aussi partagé entre les modes (cache commun, même dossier `public/` pour les deux sous-domaines).

**Solution :** le participant courant est écrit dans `public/live/{mode}.json`. Les téléphones le relisent chaque seconde, et Apache répond 304 sans lancer PHP. Le suivi se met en pause quand l'onglet est en arrière-plan. Le `.htaccess` ne route jamais `/live/` vers PHP et envoie `Cache-Control: no-cache`.

**Impact :** délai mesuré de 0,3 à 0,9 s, aucune charge PHP. La route SSE et `/api/current-contestant`, inutilisée, sont supprimées. Au déploiement : `chmod 777 public/live`, et `mod_headers` recommandé.

**Fichiers :** `src/Service/LiveSyncService.php`, `src/Controller/ResultsController.php`, `templates/vote/index.html.twig`, `public/.htaccess`

---

## Fiabilisation des votes sur iOS

**Problèmes :**
- Safari et la PWA ont chacun leur stockage. Au retour sur Safari, ses anciennes notes écrasaient celles faites dans la PWA.
- La reconnexion par pseudo était sensible à la casse et aux espaces. Avec la majuscule automatique d'iOS, « bob » et « Bob » créaient deux comptes.
- Un vote fait moins de 2 s avant la fermeture de l'appli restait coincé sur le téléphone.
- Un lien de reconnexion ouvert sur le téléphone d'un autre joueur envoyait les notes en attente de ce téléphone sous le mauvais compte.
- Se déconnecter juste après un vote perdait les notes pas encore envoyées.

**Solution :**
- Le serveur fait référence. Le téléphone ne garde que les notes non confirmées (`eurovisionPending`), réappliquées par-dessus les votes du serveur à chaque chargement et à chaque retour au premier plan.
- Les notes en attente partent immédiatement (`fetch` avec `keepalive`) quand l'appli passe en arrière-plan.
- Les pseudos sont comparés sans tenir compte de la casse ni des espaces (`VoteService::normalizePseudo()`). L'orthographe d'origine est conservée.
- Les notes locales sont oubliées quand un autre compte se connecte sur le téléphone.
- La déconnexion envoie d'abord les notes en attente, puis oublie le compte sur le téléphone.

**Impact :** les 8 scénarios navigateur passent (Safari ↔ PWA, stockage vidé, hors ligne, fermeture rapide, données de l'ancienne version). « Marie » et « marie » désignent désormais le même joueur. Testé avec Chromium en émulation iPhone : à vérifier sur un vrai iPhone.

**Fichiers :** `templates/vote/index.html.twig`, `templates/connection/index.html.twig`, `src/Service/VoteService.php`, `src/Controller/ConnectionController.php`

---

## Rechargement de page à la première visite

**Problème :** l'installation du service worker rechargeait la page à la première visite, ce qui effaçait le pseudo en cours de saisie.

**Solution :** la page ne se recharge que lors d'une mise à jour du service worker.

**Fichiers :** `templates/base.html.twig`

---

## Reconnexion par pseudo uniquement

**Problème :** le lien de reconnexion (QR code par joueur dans l'admin) faisait double emploi avec la reconnexion par pseudo. Il permettait aussi de renommer un compte avec le pseudo d'un autre joueur. Inversement, la reconnexion par pseudo créait un nouveau compte si les accents différaient (« Héloïse » / « Heloise »), et changeait l'équipe du joueur s'il se trompait de choix.

**Solution :** le lien `/reconnexion/{userId}` et les QR codes par joueur sont supprimés (le QR code du site reste). Les pseudos sont comparés sans les accents ; les emojis restent distincts. Un compte retrouvé garde son équipe : seul l'admin peut la changer.

**Fichiers :** `src/Controller/ConnectionController.php`, `src/Service/VoteService.php`, `templates/connection/index.html.twig`, `templates/admin/index.html.twig`

---

## Checklist déploiement

- [ ] PHP ≥ 8.4 sur le serveur, puis `composer install`
- [ ] `ADMIN_PASSWORD` défini dans `.env.local`, avec un nouveau mot de passe
- [ ] `chmod 777 public/live` (et `var/storage`)
- [ ] `a2enmod headers` (recommandé)
- [ ] Test sur un vrai iPhone : vote dans Safari, ouverture de la PWA, modification d'une note, retour sur Safari
