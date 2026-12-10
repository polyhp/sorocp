# Architecture & Audit de l'existant — SOROC-P

## 1. Constat technique de l'existant

### Versions et stack réelle
- **PHP** : `8.3.6` (extensions PDO actives : `pdo_mysql`, `mysqli`, `mysqlnd` ; `pdo_sqlite` absent).
- **Framework backend** : Laravel `13.45.0` (`laravel/framework`).
- **Couche UI & interactivité** : Monolithe **Blade + Livewire `4.4.11` + Alpine.js `^3.4.2` + Tailwind CSS `^3.1.0`** (`@tailwindcss/forms ^0.5.2`, Vite `^8.0.0`).
- **React / Inertia / shadcn JS** : **non présents** dans le projet (`package.json`). Les tokens shadcn/ui et composants réutilisables (`resources/views/components/ui/*`) sont implémentés en CSS custom properties + composants Blade + Alpine.js.
- **Base de données applicative** : MySQL (`sorocp` configuré dans `.env`).

### Paquets Composer directs installés
- Authentification & dev : `laravel/breeze` (`2.4.2`), `laravel/boost` (`2.11.1`), `laravel/pint` (`1.32.3`), `laravel/tinker` (`3.2.0`), `laravel/pail` (`1.3.0`), `laravel/pao` (`1.1.6`), `phpunit/phpunit` (`12.5.47`), `mockery/mockery` (`1.6.15`), `fakerphp/faker` (`1.24.1`), `nunomaduro/collision` (`8.9.6`).
- Droits & audit : `spatie/laravel-permission` (`8.5.2`), `spatie/laravel-activitylog` (`4.12.3`).
- Exports & documents : `barryvdh/laravel-dompdf` (`3.1.2`), `maatwebsite/excel` (`4.0.7`), `intervention/image` (`4.4.2`).

### Structure applicative existante
- **Modèles** (`app/Models/`) : `User`, `Client`, `Garant`, `MotoBajaj`, `Dossier` (+ Enum `App\Enums\DossierStatut`).
- **Contrôleurs** (`app/Http/Controllers/`) : `ProfileController`, `Auth/*` (Breeze), `Admin\UserController`, `Admin\DossierController`.
- **Composant Livewire** (`app/Livewire/`) : `ClientRegistrationWizard` (formulaire public d'inscription en 5 étapes).
- **Routes actives** (`routes/web.php` + `routes/auth.php`) :
  - `/` (`welcome.blade.php`), `/connexion` (`connexion`), `/login`, `/inscription` (`public.inscription.etape1`), `/dashboard`, `/profile`.
  - `/admin/users*` (protégé par `Super Admin|manage_users|admin`).
  - `/admin/dossiers*` et `/admin/dossiers/{dossier}/carte-grise/{index}` (protégé par `Super Admin|clients.voir|validate_dossier`, actions `valider`/`refuser` protégées par `can:validate_dossier`).
- **Thème central** : variables CSS déclarées une seule fois dans `resources/css/app.css` et mappées dans `tailwind.config.js`. Composants réutilisables sous `resources/views/components/ui/` (`button`, `card`, `badge`, `input`, `select`, `dialog`, `table`, `stat-card`).

---

## 2. Comparatif Page d'accueil existante vs Maquette

| Zone | État constaté avant alignement | Maquette cible | Action réalisée |
| --- | --- | --- | --- |
| **Header** | Fond vert `emerald-800`, libellé sans « SOROC-P Plateforme de gestion », liens `Accueil / Suivre mon dossier`, deux boutons (`Connexion`, `Demander un contrat`), faute de frappe (`œœœœ`) | Fond blanc, logo **SOROC** (*Rouler autrement*) \| **SOROC-P** (*Plateforme de gestion*), liens icônés `Accueil \| À propos \| Aide \| Contact`, bouton pilule vert foncé **Se connecter →** | Aligné sur la maquette dans `resources/views/layouts/guest.blade.php` avec tokens uniquement et route `/connexion` |
| **Hero** | Fond à blobs multicolores (`emerald`, `blue`, `purple`), titre sans « de motos électriques », bouton « Se connecter » pointant vers `/inscription`, image dans une carte encadrée | Badge `SOROC-P`, titre **Gérez facilement vos contrats de leasing de motos électriques** (groupe vert), sous-titre Bénin, bouton pilule **Se connecter →**, photo moto à droite avec grande courbe verte et label `Moto électrique SPIRO` | Aligné dans `resources/views/welcome.blade.php` avec `images/spiro.jpg`, courbe `brand`, bouton vers `/connexion` |
| **4 Atouts** | Cartes multicolores (vert, bleu, orange, violet) et libellé *Paiements suivis* | 4 cartes homogènes : *Mobilité verte*, *Gestion sécurisée*, *Leasing flexible (9, 12 ou 15 mois)*, *Assistance dédiée* dans cercles `primary-soft` | Uniformisé avec `<x-ui.card>` et cercles `bg-primary-soft text-brand` |
| **Footer** | Skyline générique sur fond `emerald-950` + texte copyright latéral | Vagues verte claire (`accent`) et vert foncé (`primary-dark`), silhouettes de monuments béninois, slogan centré *« SOROC, rouler autrement... »* | Aligné dans `resources/views/layouts/guest.blade.php` |

---

## 3. Tables existantes et colonnes

### Tables système & authentification
- **`users`** : `id`, `name`, `nom` (nullable), `prenom` (nullable), `email` (unique), `email_verified_at` (nullable), `password`, `remember_token`, `created_at`, `updated_at`.
- **`password_reset_tokens`** : `email` (PK), `token`, `created_at`.
- **`sessions`** : `id` (PK), `user_id` (index), `ip_address`, `user_agent`, `payload`, `last_activity` (index).
- **`cache`** / **`cache_locks`** : (`key` PK, `value`, `expiration`) / (`key` PK, `owner`, `expiration`).
- **`jobs`** / **`job_batches`** / **`failed_jobs`** : file d'attente Laravel standard.

### Tables Spatie Permission & ActivityLog
- **`permissions`** : `id`, `name`, `guard_name`, `created_at`, `updated_at` (unique `name, guard_name`).
- **`roles`** : `id`, `name`, `guard_name`, `created_at`, `updated_at` (unique `name, guard_name`).
- **`model_has_permissions`** : `permission_id` (FK), `model_type`, `model_id` (PK composite).
- **`model_has_roles`** : `role_id` (FK), `model_type`, `model_id` (PK composite).
- **`role_has_permissions`** : `permission_id` (FK), `role_id` (FK) (PK composite).
- **`activity_log`** : `id`, `log_name` (index), `description`, `subject_type`, `subject_id`, `event`, `causer_type`, `causer_id`, `properties` (JSON), `batch_uuid`, `created_at`, `updated_at`.

### Tables métier SOROC-P
- **`clients`** : `id`, `nom`, `prenom`, `date_naissance` (date), `telephone` (index), `cip` (index), `created_at`, `updated_at`.
- **`garants`** : `id`, `client_id` (FK -> `clients.id` cascade), `nom`, `prenom`, `telephone`, `cip` (index), `created_at`, `updated_at`.
- **`motos_bajaj`** : `id`, `client_id` (FK -> `clients.id` cascade), `modele`, `immatriculation` (index), `etat_acquisition` (`premiere_main` / `deuxieme_main`), `carte_grise_images` (JSON, chemins privés sur disque `local`), `created_at`, `updated_at`.
- **`dossiers`** : `id`, `numero` (unique, ex: `SP-2026-0001`), `client_id` (FK -> `clients.id` cascade), `garant_id` (FK nullable -> `garants.id`), `moto_bajaj_id` (FK nullable -> `motos_bajaj.id`), `possede_moto_bajaj` (bool), `a_droit_taxi` (bool), `statut` (`brouillon`, `soumis`, `valide`, `refuse`), `soumis_at`, `valide_at`, `valide_par` (FK nullable -> `users.id`), `motif_refus`, `created_at`, `updated_at`.

---

## 4. Écarts avec le besoin cible

1. **Comptes secrétaires & droits par menu / sous-menu** :
   - *Existant* : rôle `Gestionnaire`, `UserController` avec cases à cocher par module (`config/soroc.php`), sidebar `@can`/`@canany` dans `layouts/admin.blade.php`.
   - *Écart* : `/dashboard` utilise encore `<x-app-layout>` (Breeze) au lieu de `<x-admin-layout>` ; les permissions de sous-menus fins (ex: consulter vs créer vs valider vs exporter par sous-section) et les rôles explicites « Secrétaire » doivent être harmonisés et tous les écrans admin doivent utiliser les composants `x-ui.*`.
2. **Inscription & gestion des clients / contrats** :
   - *Existant* : `Client`, `Garant`, `MotoBajaj` (avec images de carte grise privées), `Dossier` et `ClientRegistrationWizard`.
   - *Écart* : pas encore de table/modèle **`contrats`** ni **`tarifs`**, pas de sélection du **type de contrat (`9`, `12` ou `15` mois)**, ni de champs **`date_signature`** et **`date_debut`**, ni d'échéancier de paiements, ni d'upload d'autres pièces (ex: photo CIP client/garant si demandé). De plus, l'inscription client côté back-office (création directe par secrétaire) n'a pas encore de route admin dédiée.
3. **Audit complet de toutes les actions** :
   - *Existant* : `LogsActivity` sur `User`, `Client`, `Garant`, `MotoBajaj`, `Dossier` et logs manuels sur création utilisateur et validation/refus de dossier.
   - *Écart* : aucune journalisation des événements de connexion/déconnexion/échec d'authentification, et aucune interface de consultation/filtrage du journal (`AuditController` / `/admin/audit`).

---

## 5. Plan d'étapes proposé

1. **Étape 1 (Présente)** : Audit de l'existant, design system centralisé, 8 composants UI de base, alignement fidèle de la page d'accueil + route `/connexion`, `docs/ARCHITECTURE.md`.
2. **Étape 2 — Dashboard & Permissions granulaires** : Basculer `/dashboard` sur `<x-admin-layout>`, structurer les permissions par menu/sous-menu (rôles Admin / Secrétaire / Gestionnaire) et harmoniser `admin/users` sur les composants `x-ui.*`.
3. **Étape 3 — Contrats de leasing (9, 12, 15 mois) & Dossiers** : Créer `tarifs` et `contrats` (`duree_mois` 9/12/15, `date_signature`, `date_debut`, `montant_total`, `statut`), relier aux dossiers validés et permettre la création/édition côté back-office.
4. **Étape 4 — Paiements, échéanciers & impayés** : Générer les échéances à l'activation du contrat, encaissement quotidien, annulation/clôture tracées, exports PDF/Excel (Dompdf & Maatwebsite Excel).
5. **Étape 5 — Audit complet & durcissement** : Journaliser les connexions/déconnexions/échecs (`EventServiceProvider` / listeners), créer `/admin/audit` filtrable, et configurer une base MySQL de test pour exécuter toute la suite PHPUnit.

---

## 6. Risques identifiés & mesures d'atténuation

- **Environnement de test PHPUnit** : `phpunit.xml` pointe vers `sqlite :memory:`, mais le pilote `pdo_sqlite` n'est pas installé (`pdo_mysql` uniquement). *Mesure* : installer `php8.3-sqlite3` ou configurer une base MySQL de test dédiée (`sorocp_test`) dans `phpunit.xml` / `.env.testing`.
- **Documents sensibles (carte grise / CIP)** : un stockage dans `public/` exposerait les pièces sans authentification. *Mesure* : conserver exclusivement le disque `local` (`storage/app/private`) et servir via des contrôleurs protégés par `auth` + permissions Spatie.
- **Concurrence sur la numérotation `SP-YYYY-XXXX`** : risque de doublon sous charge. *Mesure* : conserver `DB::transaction` + `lockForUpdate()` dans `Dossier::generateNumero()` et contrainte `UNIQUE` en base.
- **Cohérence visuelle** : risque de divergence si des couleurs restent codées en dur dans les vues. *Mesure* : imposer l'usage exclusif des tokens du Design System et des composants `<x-ui.*>`.
