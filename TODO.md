# Tâches de développement - Évolution multi-modes

## Phase 1 : Préparation et infrastructure

### 1.1 Configuration de base
- [ ] Ajouter la variable `APP_MODE` dans `.env` (valeurs possibles : `eurovision`, `miss_france`)
- [ ] Rendre `APP_MODE` accessible en tant que paramètre Symfony
- [ ] Passer `APP_MODE` comme variable globale Twig
- [ ] Tester que la variable est bien accessible partout

### 1.2 Restructuration données Eurovision
- [ ] Modifier la structure JSON `eurovision.json` :
  - [ ] Ajouter l'attribut' `flagType: "emoji"` à la racine
  - [ ] Créer le champ `metadata` et y déplacer `artist` et `song`
  - [ ] Valider la structure JSON
- [ ] Commiter les nouvelles données

### 1.3 Adaptation ConfigService
- [ ] Modifier `ConfigService::getPerformances()` pour gérer `flagType` et `metadata`
- [ ] Ajouter des méthodes helper pour extraire les métadonnées selon le mode
- [ ] Écrire/adapter les tests unitaires
- [ ] Linter le code PHP

## Phase 2 : Templates et affichage

### 2.1 Adaptation templates Twig
- [ ] Modifier `templates/vote/index.html.twig` pour gérer les deux modes
  - [ ] Ajouter conditions `{% if app_mode == 'eurovision' %}`
  - [ ] Adapter affichage flag (emoji vs image)
  - [ ] Adapter affichage métadonnées selon le mode
- [ ] Modifier `templates/results/index.html.twig` de la même manière
- [ ] Modifier `templates/connection/index.html.twig` si nécessaire
- [ ] Linter les templates Twig

### 2.2 Ressources images régions
- [ ] Créer le dossier `/public/images/regions/`
- [ ] *(Images à fournir séparément)*
- [ ] Documenter la nomenclature des fichiers attendus

## Phase 3 : Thème et styling

### 3.1 Personnalisation Tailwind par mode
- [ ] Définir les variables CSS par mode avec `@theme`
- [ ] Adapter les couleurs selon le mode (dégradé Eurovision vs couleurs Miss France)
- [ ] Gérer le logo selon le mode
- [ ] Tester le rendu sur mobile et desktop
- [ ] Valider l'accessibilité (contraste, etc.)

## Phase 4 : Configuration Miss France

### 4.1 Données Miss France
- [ ] Créer le fichier `config/data/miss_france.json` avec structure complète
- [ ] Ajouter des données de test (quelques régions)
- [ ] Valider la structure JSON
- [ ] Tester le chargement via ConfigService

### 4.2 Adaptation ConfigService pour multi-fichiers
- [ ] Modifier le chemin du fichier config selon `APP_MODE`
  - Eurovision : `config/data/eurovision.json`
  - Miss France : `config/data/miss_france.json`
- [ ] Adapter les tests unitaires
- [ ] Linter le code

## Phase 5 : Tests et validation

### 5.1 Tests mode Eurovision
- [ ] Déployer en mode `APP_MODE=eurovision`
- [ ] Vérifier que tout fonctionne comme avant
- [ ] Tester votes, résultats, admin
- [ ] Valider sur mobile et desktop

### 5.2 Tests mode Miss France
- [ ] Déployer en mode `APP_MODE=miss_france`
- [ ] Tester toutes les pages
- [ ] Vérifier affichage des images régions
- [ ] Vérifier les métadonnées Miss France
- [ ] Valider sur mobile et desktop

### 5.3 Documentation
- [ ] Mettre à jour le README avec instructions multi-modes
- [ ] Documenter la structure des fichiers JSON
- [ ] Documenter les variables d'environnement
- [ ] Ajouter exemples de configuration

## Phase 6 : Gestion des phases (À REPORTER)

*Cette phase sera traitée ultérieurement, seulement si nécessaire et si elle peut rester simple.*

- [ ] Conception table/structure `Phase`
- [ ] Liaison votes ↔ phases
- [ ] Interface admin pour créer/activer phases
- [ ] Marqueur entries actives par phase
- [ ] Tests et validation

---

## Règles de travail

Pour chaque tâche :
- Implémenter la fonctionnalité
- Linter le code et/ou yaml et/ou twig
- Écrire quelques tests unitaires (si pertinent)
- Proposer un commit avec message en français commençant par 🤖
- Attendre validation avant de continuer
