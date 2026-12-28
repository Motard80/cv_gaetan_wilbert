# CV — Gaëtan Wilbert

Application web de CV développée en **PHP 8 orienté objet** selon le patron
**MVC strict**. Le projet ne dépend d'**aucune** bibliothèque externe et ne
nécessite **ni Composer ni framework** : il fournit son propre autoloader
PSR-4, son moteur de rendu, son micro-framework de tests et sa couche d'accès
aux données.

L'application se compose de deux ensembles :

1. **Le site public** : accueil, CV complet, version imprimable (export PDF),
   API JSON et formulaire de contact.
2. **L'espace d'administration** (`/admin`) : interface complète, sécurisée et
   autonome permettant de gérer tout le contenu éditable (identité,
   compétences, expériences, formations, projets, langues, loisirs, catégories)
   **sans intervention technique**.

---

## 1. Fonctionnalités

### Site public

- Page d'accueil avec aperçu (identité, compétences, projets, expériences).
- CV complet en HTML.
- Version imprimable (export PDF propre).
- API JSON du CV (`GET /api/cv`).
- Formulaire de contact sécurisé (CSRF, validation serveur, anti-spam).
- Thème clair/sombre persistant, menu responsive, animations au défilement.
- Gestion propre des erreurs (404/500) et journalisation.

### Espace d'administration

- **Authentification** par e-mail/mot de passe (`password_hash` /
  `password_verify`), session sûre, changement de mot de passe forcé à la
  première connexion.
- **Tableau de bord** présentant les compteurs par module.
- **CRUD complet** sur :
  - **Compétences** : nom, catégorie, sous-catégorie, niveau (Notions →
    Expert), informations complémentaires.
  - **Expériences professionnelles** : poste, entreprise, localisation,
    missions, date de début, date de fin, case « **en cours** » qui désactive
    la date de fin.
  - **Formation** : diplôme, établissement, localisation, période (dates
    libres), détails.
  - **Projets** : nom, description, technologies (une par ligne), lien.
  - **Langues** : langue, niveau.
  - **Loisirs** : nom, description, catégorie, sous-catégorie.
  - **Catégories / sous-catégories** : arborescence **partagée** entre
    compétences et loisirs ; suppression interdite tant que des éléments y
    sont rattachés (contrainte `ON DELETE RESTRICT`).
  - **Identité** : nom, titre, adresse, téléphone, e-mail, résumé — avec
    validation d'adresse e-mail et de téléphone côté serveur.
- **Tri, filtrage et recherche** sur chaque module.
- **Ergonomie** : menu latéral par module, entièrement responsive, thème sombre
  / glassmorphism, confirmations de suppression rappelant les éléments
  affectés.
- **Base de données auto-initialisée** : tables, contraintes et index créés
  automatiquement au premier lancement, puis migrations appliquées
  automatiquement.

---

## 2. Architecture (MVC strict)

```
public/        (seule racine web exposée)
├── index.php      Front Controller : unique point d'entrée
├── router.php     Routeur du serveur de développement PHP
├── .htaccess      Réécriture d'URL vers index.php
└── assets/        CSS et JS (aucun style/script inline dans les vues)
config/          Configuration (app, routes)
src/             Code applicatif (namespace racine App\)
data/            Logs applicatifs
tests/           Micro-framework de tests et tests unitaires
```

### Rôle de chaque couche

| Couche | Dossier | Responsabilité |
|---|---|---|
| **Core** | `src/Core` | Amorçage, routage, requête/réponse de base, contrôleur et modèle abstraits, moteur de vue. |
| **Contracts** | `src/Contracts` | Interfaces (contrats) : contrôleur, dépôt, réponse, règle de validation. |
| **Http** | `src/Http` | Réponses concrètes : HTML, JSON, redirection. |
| **Database** | `src/Database` | Connexion PDO (MySQL) et migrations versionnées. |
| **Models** | `src/Models` | Entités : elles **portent les données** uniquement (getters typés). |
| **Repositories** | `src/Repositories` | Accès aux données (MySQL) : **aucune logique métier**. |
| **Validation** | `src/Validation` | Règles de validation et orchestrateur. |
| **Services** | `src/Services` | Logique métier (CV, contact, authentification, CRUD admin). |
| **Controllers** | `src/Controllers` | Orchestration **Requête → Service → Réponse** uniquement. |
| **Views** | `src/Views` | Affichage **seul** (layouts, partials, pages publiques et admin). |
| **Utils** | `src/Utils` | Outils transverses (config, échappement, CSRF, flash, journal, chaînes). |

### Principes POO mis en œuvre

- **Encapsulation** : propriétés `private`/`protected`/`readonly`, accès par
  getters typés, aucun état public mutable.
- **Héritage** : `AbstractController` ← contrôleurs publics **et**
  `AbstractAdminController` ; `AbstractModel` ← toutes les entités ;
  `AbstractPdoRepository` ← dépôts ;
  `AbstractRule` ← règles de validation ; `AbstractResponse` ← réponses.
- **Polymorphisme** : le `Router` manipule des `ControllerInterface` ; le
  `Validator` parcourt des `ValidationRuleInterface` ; les services reçoivent
  des dépôts par injection de dépendances.
- **Abstraction** : classes abstraites et interfaces ci-dessus.
- **Responsabilité unique** : chaque couche a une mission unique et isolée.

---

## 3. Prérequis

- **PHP 8.1 ou supérieur** (développé et testé avec PHP 8.5).
- **MySQL 8.0 ou supérieur** (ou MariaDB équivalent), administré via **phpMyAdmin**.
- Extensions PHP activées :
  - `pdo_mysql` (stockage des contenus éditables et des comptes admin) ;
  - `mbstring` (manipulation des chaînes UTF-8).
- Aucun Composer : la couche d'accès aux données s'appuie sur PDO/MySQL.

---

## 4. Installation

```bash
git clone https://github.com/Motard80/cv_gaetan_wilbert.git cv_gaetan_wilbert
cd cv_gaetan_wilbert
```

Aucune installation de dépendance n'est nécessaire. Le dossier `data/logs/`
est créé automatiquement à l'exécution. La base MySQL `cv_gaetan_wilbert` doit
exister (elle est créée et administrée via **phpMyAdmin**) : ses tables,
contraintes et index sont créés automatiquement au premier lancement par les
migrations.

---

## 5. Lancement local

Serveur de développement intégré de PHP (depuis la racine du projet) :

```bash
php -S 127.0.0.1:8000 -t public public/router.php
```

Puis ouvrez <http://127.0.0.1:8000>.

> La racine web exposée est toujours `public/`. Les fichiers statiques sont
> servis directement par `router.php`.

### Première connexion à l'administration

Au **tout premier lancement**, l'application crée automatiquement un compte
administrateur à partir de l'adresse définie dans `config/app.php`
(clé `admin.email`) et génère un **mot de passe temporaire**, consigné une
seule fois dans `data/logs/app.log` :

```
INFO: Compte administrateur initial créé {"email":"...","mot_de_passe_temporaire":"..."}
```

Rendez-vous sur <http://127.0.0.1:8000/admin/login>, connectez-vous avec ce mot
de passe temporaire, puis **définissez immédiatement un nouveau mot de passe**
(le changement est imposé avant tout accès à l'administration).

---

## 6. Aperçu des routes

### Site public

| Méthode | URL | Description |
|---|---|---|
| GET | `/` | Accueil avec aperçu |
| GET | `/cv` | CV complet (HTML) |
| GET | `/cv/print` | Version imprimable |
| GET | `/api/cv` | Réponse JSON du CV (`JsonResponse`) |
| GET | `/contact` | Formulaire de contact |
| POST | `/contact` | Traitement du formulaire |
| * | autre | Page 404 |

### Espace d'administration

| Méthode | URL | Description |
|---|---|---|
| GET / POST | `/admin/login` | Connexion |
| POST | `/admin/logout` | Déconnexion |
| GET / POST | `/admin/password` | Changement de mot de passe |
| GET | `/admin` | Tableau de bord |
| GET / POST | `/admin/competences[/…]` | Compétences (liste, création, édition, suppression) |
| GET / POST | `/admin/experiences[/…]` | Expériences professionnelles |
| GET / POST | `/admin/formations[/…]` | Formation (diplômes, cursus) |
| GET / POST | `/admin/projets[/…]` | Projets (réalisations) |
| GET / POST | `/admin/langues[/…]` | Langues |
| GET / POST | `/admin/loisirs[/…]` | Loisirs |
| GET / POST | `/admin/categories[/…]` | Catégories et sous-catégories |
| GET / POST | `/admin/identite` | Informations d'identité |

---

## 7. Sécurité

- **Mots de passe** : jamais stockés ni comparés en clair
  (`password_hash` / `password_verify`), session régénérée à la connexion
  (anti-fixation), changement imposé à la première connexion.
- **Contrôle d'accès** : toute action d'administration exige une session
  authentifiée et un mot de passe à jour (`AbstractAdminController::guard()`).
- **CSRF** : jeton aléatoire (`random_bytes`) en session, intégré à chaque
  formulaire et vérifié en POST (`hash_equals`).
- **Injections SQL** : **uniquement** des requêtes préparées ; les tris
  s'appuient sur des listes blanches de colonnes.
- **Échappement de sortie** : `Sanitizer::escape()` (`htmlspecialchars` UTF-8,
  `ENT_QUOTES`) sur chaque donnée affichée.
- **Validation** : côté client **et** côté serveur (règles dédiées : e-mail,
  téléphone, longueur, date, plage d'entiers, liste).
- **Cohérence des données** : contraintes `CHECK` et clés étrangères
  `ON DELETE RESTRICT` empêchant les suppressions incohérentes.
- **Anti-spam** : champ « pot de miel » masqué sur le formulaire de contact.
- **Aucune fuite d'erreur en production** : `debug = false` masque les erreurs
  et sert une page 500 générique ; tout est journalisé dans `data/logs/app.log`.
- **Messages de contact** : enregistrés dans la base de données
  (table `contact_messages`) ; aucun envoi d'e-mail n'est réalisé (aucun SMTP
  n'est configuré).

---

## 8. Exécution des tests

```bash
php tests/run.php
```

Le lanceur affiche le nombre de cas réussis et retourne un **code de sortie 0**
si tous les tests passent, **1** sinon. Les tests couvrent notamment :

- `ValidatorTest` : cas valide et cas invalides (obligatoire, e-mail, longueur).
- `CvServiceTest` : lecture et mise en forme des données du CV (identité,
  compétences groupées par catégorie, expérience « en cours », loisirs,
  formations, projets, langues) depuis la base de données.

---

## 9. Déploiement sur un serveur Plesk

1. **Transférez** le projet sur le serveur (hors du répertoire web public).
2. Dans Plesk, **définissez la racine du document du domaine sur le dossier
   `public/`** (Domaines → Paramètres → Document root : `cv_gaetan_wilbert/public`).
   - Alternative sans changer la racine : protégez l'accès aux dossiers
     `src/`, `config/` et `data/` et adaptez les règles de réécriture.
3. Assurez-vous que `mod_rewrite` est activé : le fichier `public/.htaccess`
   redirige toutes les requêtes vers `index.php`.
4. **Extensions** : activez `pdo_mysql` et `mbstring` dans PHP.
5. **Base de données** : créez une base MySQL (par exemple
   `cv_gaetan_wilbert`) via **phpMyAdmin** et renseignez ses identifiants dans
   `config/app.php` (clé `database`). Les tables sont créées automatiquement
   au premier lancement. Le dossier `data/` doit être inscriptible par PHP (le
   sous-dossier `logs/` est créé automatiquement).
6. Passez en production dans `config/app.php` :
   - `'env' => 'production'`
   - `'debug' => false`
7. (Recommandé) Activez HTTPS via Plesk.

---

## 10. Mise à jour du contenu

L'intégralité du contenu (identité, compétences, expériences, formations,
projets, langues, loisirs, catégories) se gère **exclusivement depuis l'espace
d'administration** (`/admin`), sans aucune modification de code : les
changements sont immédiatement répercutés sur le site public. Toutes les
données sont stockées dans la base MySQL `cv_gaetan_wilbert` (administrable via
phpMyAdmin) ; aucun fichier statique (JSON) n'est utilisé par l'application.

Remplacez les éventuelles valeurs `[À COMPLÉTER]` par les informations réelles
depuis les modules correspondants de l'administration.

---

## 11. Configuration

Le fichier `config/app.php` regroupe les réglages globaux :

| Clé | Rôle |
|---|---|
| `name` | Nom affiché de l'application. |
| `env` | Environnement : `development` ou `production`. |
| `debug` | Affichage des erreurs (à passer à `false` en production). |
| `timezone` / `locale` / `charset` | Fuseau, locale et encodage. |
| `paths` | Chemins internes (vues, logs). |
| `database` | Connexion MySQL (`host`, `port`, `name`, `user`, `password`, `charset`). |
| `admin.email` | E-mail du compte administrateur provisionné au premier lancement. |
