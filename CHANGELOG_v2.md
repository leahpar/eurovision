# Changelog v2 - Eurovision 2026

## Suivi auto : polling HTTP → SSE

**Problème :** le polling toutes les 2,5s était bloqué/limité par le serveur.

**Solution :** remplacement par Server-Sent Events (une seule connexion longue durée, reconnexion automatique côté navigateur).

- Nouvel endpoint `GET /api/sse/current-contestant` (`ResultsController`)
- Boucle serveur de 25s max (évite les timeouts proxy), puis reconnexion transparente
- Côté client : `EventSource` remplace `setInterval` + `fetch`

**Fichiers :** `src/Controller/ResultsController.php`, `templates/vote/index.html.twig`

---

## Votes : synchronisation asynchrone

**Problème :** votes envoyés immédiatement au serveur → perdus en cas de coupure réseau. Sur iOS, le localStorage est parfois vidé par le système.

**Solution :** localStorage comme source de vérité, sync différée vers le serveur.

### Comportement

- **Clic sur un score** → localStorage mis à jour immédiatement, badge "À synchroniser" affiché
- **2s après le dernier clic** → envoi en batch de tous les scores au serveur (debounce)
- **Retour en ligne** → sync automatique via événement `online`
- **Chargement de page** → si des votes locaux attendent, sync immédiate

### Cas iOS (localStorage vidé)

Si `eurovisionVotes` est absent du localStorage au chargement, les votes sont restaurés depuis le serveur (l'utilisateur doit s'être reconnecté avec le même pseudo).

### Indicateur de sync (header de la page vote)

| Badge | Signification |
|---|---|
| *(rien)* | Synchronisé |
| `À synchroniser` (orange) | Votes locaux non encore envoyés |
| `Sync…` (bleu) | Envoi en cours |
| `Hors ligne` (rouge) | Pas de réseau |

**Fichiers :** `templates/vote/index.html.twig`

---

## Points à tester

- [ ] Voter en ligne → badge orange → disparaît après ~2s
- [ ] Passer en mode avion, voter → badge "Hors ligne" → repasser en ligne → sync automatique
- [ ] Suivi auto activé → vérifier dans DevTools (Network) qu'une seule connexion SSE est ouverte
- [ ] Admin clique "📍" sur un candidat → page vote scroll automatiquement
- [ ] Sur iOS : vider le localStorage manuellement, se reconnecter avec le même pseudo → votes restaurés
