# Notes Claude - Évolution Eurovision → Multi-modes

## ✅ État actuel (2025-11-26)

### Commits réalisés
1. **46104ce** - Configuration de base pour le mode multi-événements
2. **44a6323** - Adaptation des templates et services pour la structure metadata

### Stockage
- **JSON file-based** : `/config/data/eurovision.json`
- Pas de base de données (Doctrine configuré mais non utilisé)
- **Structure MISE À JOUR ✅** :
  ```json
  {
    "eurovision": {
      "edition": "Eurovision 2025",
      "teams": [...],
      "performances": {
        "CODE_PAYS": {
          "name": "Nom pays",
          "flagType": "emoji",
          "flag": "🇫🇷",
          "metadata": {
            "artist": "Artiste",
            "song": "Chanson"
          }
        }
      }
    }
  }
  ```

### Services ✅ ADAPTÉS
- **ConfigService** :
  - Charge dynamiquement le fichier selon `APP_MODE` (eurovision.json ou miss_france.json)
  - Gère la nouvelle structure avec `flagType` et `metadata`
- **VoteService** :
  - Extrait `artist` et `song` depuis `metadata` pour les rankings
  - Validation PHPStan niveau 6 passée

### Drapeaux actuels
- Utilise des emojis UTF-8 (ex: 🇫🇷, 🇩🇪, 🇮🇹...)
- Pratique et propre pour les pays
- **Problème** : Pas d'emojis UTF-8 pour les régions françaises

## Décisions architecturales

### 1. Déploiement
- **2 instances séparées** du même code
- Chaque instance a sa propre base de données
- Pas de complexité multi-événements dans une seule base

### 2. Configuration par mode ✅ IMPLÉMENTÉE
- Variable `.env` : `APP_MODE=eurovision` ou `APP_MODE=miss_france`
- Paramètre Symfony `app.mode` configuré dans `config/services.yaml`
- Variable globale Twig `app_mode` disponible dans tous les templates
- Pas de service AppModeConfig dédié (gestion simple avec des `if` en Twig)

### 3. Structure des données
- Garder le nom `Prestation` (pas de refactoring inutile)
- **Nouveau champ JSON `metadata`** pour données variables :
  - Eurovision : `{"artist": "...", "song": "..."}`
  - Miss France : `{"nom": "...", "age": 18, "taille": 175, ...}`
- Champs communs restent en dur : `name`, `flag`/`region`, `image`

### 4. Gestion des drapeaux/régions
- **Pays (Eurovision)** : UTF-8 emoji (actuel, à conserver)
- **Régions (Miss France)** : Images SVG/PNG
  - Besoin d'un champ `flagType` : `"emoji"` ou `"image"`
  - Si `"image"` : `flag` contient le path vers l'image

### 5. CSS/Thème
- **Tailwind** avec personnalisation par mode
- Utiliser `@theme` pour définir les variables selon `APP_MODE`
- Couleurs, logo adaptables

### 6. Phases de vote
- **À REPORTER** : on y reviendra plus tard
- Idée : table `Phase` simple si nécessaire

## Données Miss France - Exemple structure

```json
{
  "miss_france": {
    "edition": "Miss France 2026",
    "teams": ["Les Langlois", "Les Ribet", ...],
    "performances": {
      "IDF": {
        "name": "Île-de-France",
        "flagType": "image",
        "flag": "/images/regions/idf.svg",
        "metadata": {
          "nom": "Sophie Dupont",
          "age": 24,
          "taille": 178
        }
      }
    }
  }
}
```

## Points d'attention

1. **Données jetables** : Les données sont commitées et peuvent être réécrites sans migration (historique git)
2. **Pas de backward compatibility nécessaire** : On modifie directement la structure
3. **Images régions** : À gérer séparément (recherche manuelle)
4. **Votes par instance** : Chaque instance a son propre fichier de votes

## 📋 Prochaines étapes

### Prioritaire - Session dédiée flags
- Gérer l'affichage conditionnel des flags (emoji vs image) dans les templates
- Créer le dossier `/public/images/regions/`
- Trouver/créer les images des régions françaises

### Ensuite
- Créer le fichier `config/data/miss_france.json` avec quelques régions de test
- Personnalisation Tailwind (couleurs, logo selon mode)
- Tests complets en mode Eurovision puis Miss France
