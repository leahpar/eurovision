# Tâches de développement - Évolution multi-modes

[TERMINÉE]

## Phase 1 : Préparation et infrastructure ✅ TERMINÉE

### 1.1 Configuration de base ✅
- [x] Ajouter la variable `APP_MODE` dans `.env` (valeurs possibles : `eurovision`, `missfrance`)
- [x] Rendre `APP_MODE` accessible en tant que paramètre Symfony
- [x] Passer `APP_MODE` comme variable globale Twig
- [x] ConfigService adapté pour charger le fichier selon APP_MODE

### 1.2 Restructuration données Eurovision ✅
- [x] Modifier la structure JSON `eurovision.json` :
  - [x] Ajouter le champ `flagType: "emoji"` à chaque performance
  - [x] Créer le champ `metadata` et y déplacer `artist` et `song`
  - [x] Valider la structure JSON
- [x] Commit : 46104ce

### 1.3 Adaptation Services et Templates ✅
- [x] Adapter `ConfigService` pour gérer `flagType` et `metadata`
- [x] Adapter `VoteService` pour extraire artist/song depuis metadata
- [x] Adapter templates `vote/index.html.twig` pour utiliser metadata
- [x] Linter le code PHP (PHPStan niveau 6)
- [x] Linter les templates Twig
- [x] Commit : 44a6323

## Phase 2 : Templates et affichage ✅ TERMINÉE

### 2.1 Gestion des cartes de contestants ✅
- [x] Créer template `templates/components/contestant_card_eurovision.html.twig`
  - Utiliser emoji flags depuis metadata
  - Afficher artist et song depuis metadata
- [x] Créer template `templates/components/contestant_card_missfrance.html.twig`
  - Construire URL image depuis regionCode : ex `https://flagcdn.com/w80/{{ regionCode|lower }}.png`
  - Afficher les metadata spécifiques Miss France
- [x] Créer templates pour les cellules de résultats
  - `contestant_cell_eurovision.html.twig`
  - `contestant_cell_missfrance.html.twig`
- [x] Adapter `templates/vote/index.html.twig` :
  - Inclure le bon template selon APP_MODE
  - `{% if app_mode == 'eurovision' %}{% include 'components/contestant_card_eurovision.html.twig' %}`
  - `{% elseif app_mode == 'missfrance' %}{% include 'components/contestant_card_missfrance.html.twig' %}`
- [x] Adapter `templates/results/index.html.twig` de la même manière
- [x] Adapter les statistiques pour gérer les deux modes
- [x] Linter les templates Twig
- [x] Commit : 37e129d

**Note :**
- Plus besoin de stocker `flagType` dans les données
- Chaque template gère sa propre logique d'affichage
- Pour Eurovision : utiliser directement les emoji flags
- Pour Miss France : stocker uniquement `regionCode`, l'URL sera construite dans le template

## Phase 3 : Thème et styling ✅ TERMINÉE

### 3.1 Personnalisation CSS par mode ✅
- [x] Définir les variables CSS par mode (Eurovision: violet/indigo, Miss France: bleu/rose)
- [x] Créer classes utilitaires réutilisables (.bg-gradient-primary, etc.)
- [x] Surcharger automatiquement les classes Tailwind indigo-* avec les couleurs du mode
- [x] Adapter les couleurs dans les templates (vote, results)
- [x] Ajouter data-mode="{{ app_mode }}" au body
- [x] Logo : conservé en l'état pour les deux modes
- [x] Commit : 763204c

**Note :**
- Le système utilise les variables CSS et l'attribut data-mode pour changer automatiquement les couleurs
- Mode Eurovision : conserve les couleurs violet/indigo actuelles
- Mode Miss France : utilise un dégradé bleu/rose
- Accessibilité : les contrastes sont maintenus

## Phase 4 : Configuration Miss France ✅ TERMINÉE

### 4.1 Données Miss France ✅
- [x] Fichier `config/data/missfrance.json` créé avec 30 candidates
- [x] Structure complète avec edition, teams, performances
- [x] Metadata : candidate, age, height, city, photo
- [x] Validation de la structure JSON
- [x] Pas de regionCode ni d'images de régions (choix de simplification)

### 4.2 Adaptation templates Miss France ✅
- [x] Templates Miss France simplifiés sans drapeaux/images
- [x] contestant_card_missfrance.html.twig : affichage simple
- [x] contestant_cell_missfrance.html.twig : nom uniquement
- [x] Adaptation du template results pour Miss France
- [x] Tous les templates lintés
- [x] Commit : 53ca865

### 4.3 ConfigService ✅
- [x] ConfigService charge déjà le bon fichier selon `APP_MODE`
  - Eurovision : `config/data/eurovision.json`
  - Miss France : `config/data/missfrance.json`
- [x] Code linté

**Note :**
- APP_MODE = `missfrance` (sans underscore)
- Pas d'images de régions, affichage simplifié
- Les données sont prêtes avec 30 candidates complètes

## Phase 5 : Tests et validation

### 5.1 Tests mode Eurovision
- [X] Déployer en mode `APP_MODE=eurovision`
- [X] Vérifier que tout fonctionne comme avant
- [X] Tester votes, résultats, admin
- [X] Valider sur mobile et desktop

### 5.2 Tests mode Miss France
- [X] Déployer en mode `APP_MODE=missfrance`
- [X] Tester toutes les pages
- [X] ~~Vérifier affichage des images régions~~
- [X] Vérifier les métadonnées Miss France
- [X] Valider sur mobile et desktop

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
