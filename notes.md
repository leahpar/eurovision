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
  - Charge dynamiquement le fichier selon `APP_MODE` (eurovision.json ou missfrance.json)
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
- Variable `.env` : `APP_MODE=eurovision` ou `APP_MODE=missfrance`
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
  "missfrance": {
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
- Créer le fichier `config/data/missfrance.json` avec quelques régions de test
- Personnalisation Tailwind (couleurs, logo selon mode)
- Tests complets en mode Eurovision puis Miss France

## Drapeaux des régions Miss France — sources Wikimedia Commons (relevé du 2026-12-05)

Base d'URL : `https://commons.wikimedia.org/wiki/File:<nom>` (fichiers SVG). Licence entre parenthèses.
Les CC BY / CC BY-SA demandent une attribution (auteur + licence).

### Choix évident (drapeau traditionnel ou de la collectivité)

| Code | Région | Fichier Commons | Licence |
|---|---|---|---|
| ALS | Alsace | `Flag of Alsace.svg` | domaine public |
| AQU | Aquitaine | `Flag of Aquitaine.svg` | CC0 |
| AUV | Auvergne | `Flag of Auvergne.svg` | CC0 |
| BOU | Bourgogne | `Flag of Bourgogne.svg` | CC0 |
| BRE | Bretagne | `Flag of Brittany.svg` (Gwenn ha du) | CC BY-SA 4.0 |
| CVL | Centre-Val-de-Loire | `Flag of Centre-Val de Loire.svg` | domaine public |
| CHA | Champagne-Ardenne | `Flag of Champagne-Ardenne.svg` | CC0 |
| COR | Corse | `Flag of Corsica.svg` | CC0 |
| FCO | Franche-Comté | `Flag of Franche-Comté.svg` | CC BY-SA 3.0 |
| GUY | Guyane | `Flag of French Guiana.svg` | domaine public |
| LAN | Languedoc | `Flag of Languedoc.svg` | CC0 |
| LIM | Limousin | `Flag of Limousin.svg` | CC0 |
| LOR | Lorraine | `Flag of Lorraine.svg` | CC0 |
| MAY | Mayotte | `Flag of Mayotte (local).svg` | domaine public |
| MIP | Midi-Pyrénées | `Flag of Midi-Pyrénées.svg` | domaine public |
| NCA | Nouvelle-Calédonie | `Flag of FLNKS.svg` (drapeau kanak seul, sans le tricolore) | domaine public |
| PDL | Pays de la Loire | `Flag of Pays de la Loire.svg` | CC BY-SA 4.0 |
| PIC | Picardie | `Flag of Picardie.svg` | CC0 |
| PRO | Provence | `Flag of Provence.svg` | CC0 |
| RHA | Rhône-Alpes | `Flag of Rhône-Alpes.svg` | CC0 |
| ROU | Roussillon | `Flag of Roussillon.svg` | CC0 |
| TAH | Tahiti | `Flag of French Polynesia.svg` (officiel) | CC0 |

### Arbitrages retenus (2026-12-05)

| Code | Région | Fichier retenu | Licence |
|---|---|---|---|
| CAZ | Côte d'Azur | `Flag of Provence-Alpes-Côte d'Azur.svg` | CC BY-SA 3.0 |
| IDF | Ile-de-France | `Cultural flag of Île-de-France.svg` | domaine public |
| NPC | Nord-Pas-de-Calais | `Generic flag of Nord-Pas-de-Calais.svg` | CC0 |
| NOR | Normandie | `Flag of Normandie.svg` | domaine public |
| POI | Poitou-Charentes | `Flag of Poitou.svg` | domaine public |
| MAR | Martinique | `Flag-of-Martinique.svg` | domaine public |
| GUA | Guadeloupe | `Unofficial flag of Guadeloupe (local).svg` | domaine public |
| REU | Réunion | `Flag of Réunion (unofficial).svg` | domaine public |
| SMB | Saint-Martin et Saint-Barthélemy | `Flag of Saint Barthélemy (local).svg` | CC BY 2.5 |

Fichiers copiés dans `public/images/missfrance/regions/<CODE>.svg`, affichés via `templates/components/region_flag_missfrance.html.twig`
(carte de vote, tableau et stats des résultats). Le code région = clé de `performances` dans `missfrance.json`.
Commons limite fortement le téléchargement en rafale (HTTP 429) : espacer les requêtes.
