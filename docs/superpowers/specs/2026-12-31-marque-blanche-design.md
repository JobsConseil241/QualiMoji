# QualiMoji en marque blanche : conception

**Date :** 2026-12-31
**Statut :** à valider
**Projet :** `QualiMoji-laravel` (Laravel 11, React/TypeScript, MySQL)

Les points marqués **[choix proposé]** n'ont pas été demandés explicitement : ils sont à confirmer ou à corriger.

## 1. Intention

JOBS Conseil refait aujourd'hui une version de l'application pour chaque client à qui elle la présente (`GSEZ-laravel` en est une copie). Le but est d'avoir **une seule base, configurable et présentable** : un nouveau client se configure, il ne se redéveloppe pas.

**Demandé :**
- un espace pour BGFI et un pour GSEZ, chacun avec son utilisateur ;
- une page d'accueil sur le thème de la gestion de la satisfaction client ;
- une redirection après connexion selon l'entreprise et le profil ;
- un superadmin de la solution : JOBS Conseil.

## 2. Objectifs

1. Créer un client présentable depuis l'interface, sans toucher au code ni redéployer.
2. Montrer BGFI et GSEZ depuis la même application, chacun à ses couleurs.
3. Garantir qu'aucun utilisateur ne voit ni ne modifie les données d'une autre entreprise.

**Usage visé [choix proposé] :** présentation, avec données fictives. La livraison est vérifiée en local. La mise en ligne et l'ouverture à de vrais clients finaux feront l'objet d'une étape séparée : sauvegarde et migration de production, comptes sans mot de passe connu, effacement des données de démo, accord du client sur l'accès de JOBS Conseil à ses données.

**Hors périmètre :** mise en production ; campagnes, directions, cycles et 2FA (`docs/BRAINSTORM_CAMPAGNES.md`) ; facturation ; sous-domaines par client ; identifiants WhatsApp par client ; envoi réel de l'e-mail « mot de passe oublié » ; migration des données de la base `GSEZ` ; toute modification de `GSEZ-laravel` ou de `bgfi_bsc_v2`.

**Serait un échec :** devoir écrire `if (client === 'bgfi')` quelque part ; un tableau de bord vide en présentation ; une donnée d'un client visible chez un autre.

## 3. Approches

| Approche | Compromis |
|---|---|
| **A. Une application, une base, un espace par client (retenue)** | Pas de déploiement par client, une seule version. Exige une séparation irréprochable. |
| B. Même code, une installation par client | Données physiquement séparées, mais un déploiement par client et pas de superadmin central. |
| C. Comme A, avec un sous-domaine par client | Connexion aux couleurs du client, mais DNS et certificats à gérer. Reste possible plus tard. |

A a été choisie le 2026-12-31 : elle répond directement à « une seule base configurable » et s'appuie sur `organizations`, déjà présent.

## 4. Existant

- `users`, `branches`, `zones`, `alerts` et les configurations de kiosque, de questions et de KPI portent `organization_id`. `feedbacks` se rattache par l'agence ; `notification_configs`, `report_schedules` et `audit_logs` par l'utilisateur. `organizations` a déjà `logo_url`, `primary_color` et `questionnaire_mode`.
- Un utilisateur a un seul rôle (`user_roles`) : `admin`, `quality_director`, `zone_director`, `branch_director`, `it_admin`, `viewer`.
- `primary_color` ne sert qu'au kiosque. Le back-office utilise des couleurs fixes dans `resources/css/app.css`.
- `/` est le tableau de bord protégé. `GET /api/branding` est public et ne connaît pas le client visé.
- « Agence » est écrit en dur dans environ 25 fichiers du front.
- `GSEZ-laravel`, branche `feat/gsez-airport-wizard`, a 17 commits de plus que `feat/questionnaire-modes`, qui n'en a aucun de son côté.

## 5. Conception

### 5.1 Rapatrier GSEZ

Avancer QualiMoji jusqu'à `feat/gsez-airport-wizard`, sur une nouvelle branche `feat/marque-blanche`. Les espaces (`zone_configs`), leurs icônes, leurs réglages, le logo et les tests arrivent ainsi. Les modifications locales non commitées sont préservées.

À défaire ensuite, car propres à GSEZ : le vert global de `app.css`, le mode sombre désactivé dans `main.tsx`, le compte de démo en dur dans `Login.tsx`.

Ne pas confondre `zones` (regroupement géographique d'agences) et `zone_configs` (espaces évalués sur le kiosque, par exemple « Bagages »).

### 5.2 Séparation entre entreprises

À faire avant toute nouvelle fonctionnalité. Failles constatées :

| Où | Problème |
|---|---|
| `PUT /settings/users/{user}` | Aucun contrôle de rôle ni d'entreprise : mot de passe et rôle modifiables |
| `UserManagementController` show, update, destroy | Pas de contrôle d'entreprise |
| Feedbacks show, update ; alertes show, read, resolve | Idem |
| Agences show ; zones update, destroy, assignBranches | Idem |
| Planifications de rapports update, destroy | Pas de contrôle du propriétaire |
| `GET /whatsapp/logs` | Journal de toutes les entreprises |
| `branch_ids`, `zone_id`, `branch_id` reçus | Appartenance non vérifiée |
| `POST /settings/kiosk` et `/settings/kpi` | `branch_id` accepté sans aucun contrôle : A peut changer l'affichage du kiosque de B |
| `POST /settings/kpi` | Ligne retrouvée par utilisateur, pas par entreprise : un superadmin déplacerait les seuils d'un client vers un autre |
| Exports de `Reports.tsx` | Nom d'entreprise lu dans `/branding`, qui renvoie la première organisation : un export peut porter le nom d'un autre client |
| Alertes (liste, compteurs, tout marquer lu) et `/kpis/organization` | Toute l'entreprise, même pour un directeur de zone ou d'agence |
| `/kpis/branches/{id}` | Refusé à tort à `quality_director`, `it_admin` et `zone_director` |
| `viewer` créé dans l'interface | Aucune agence affectée, donc tableau de bord vide |
| `POST /auth/register` | Crée publiquement un administrateur |
| Connexion | `is_active` non vérifié |

Règles attendues :
- Une ressource d'une autre entreprise répond **404**. La règle est centralisée, pas recopiée dans chaque contrôleur ; le mécanisme est laissé au développeur.
- Les droits suivent aussi le périmètre d'un directeur de zone ou d'agence.
- Les droits sont vérifiés côté serveur, et l'interface masque ce qui est refusé **[choix proposé]** :

| Action | Rôles |
|---|---|
| Organisation, utilisateurs, agences, zones, espaces du kiosque | `admin`, `it_admin` |
| Questionnaire et kiosque de toute l'entreprise, objectifs KPI | `admin`, `it_admin`, `quality_director` |
| Questionnaire et objectifs d'une agence | les mêmes, `zone_director` dans sa zone, `branch_director` dans son agence |
| Traiter une alerte ou un avis | tous sauf `viewer`, dans leur périmètre |
| Consulter | tous, dans leur périmètre ; `viewer` voit toute l'entreprise |

- Seul un `admin` peut créer, modifier ou supprimer un compte `admin`, ou attribuer ce rôle.
- `zone_director` perd donc l'écriture à l'échelle de l'entreprise. `branch_director` règle son agence depuis la fiche de celle-ci.
- `whatsapp_logs` reçoit `organization_id`. Les anciennes lignes non rattachables ne sont visibles que du superadmin.
- L'inscription publique (route et page) est supprimée.
- Un compte ou une entreprise inactifs ne peuvent plus se connecter, et une session ouverte est refusée à la requête suivante. Le kiosque d'une entreprise suspendue est indisponible.
- Les routes du kiosque restent publiques.

### 5.3 Superadmin JOBS Conseil

Nouveau rôle `super_admin`, sans entreprise (`organization_id` nul). Il ne peut être attribué ni par un admin client ni par l'API de gestion des utilisateurs. Le premier compte est créé par une commande artisan.

Espace `/admin`, avec sa propre mise en page :
- **Clients :** liste avec logo, statut, nombre d'agences, d'utilisateurs et d'avis, dernier avis reçu.
- **Fiche client :** identité, vocabulaire, statut actif ou suspendu, administrateurs, liens de connexion et de kiosque, données de démo.
- **Nouveau client :** voir 5.4.
- **Ouvrir l'espace :** entrer chez un client avec les droits d'admin, bandeau permanent « Vous êtes dans l'espace BGFI, revenir à JOBS Conseil ». L'entrée et les modifications sont journalisées au nom du superadmin et visibles par l'admin du client : `audit_logs` reçoit `organization_id`. **[choix proposé]**

Pas de suppression de client dans cette version, seulement la suspension. **[choix proposé]**

### 5.4 Nouveau client

```
1. Identité      nom, identifiant d'adresse (slug), logo, couleur
2. Modèle        Banque | Aéroport | Vierge
3. Vocabulaire   singulier et pluriel : Agence/Agences, Site/Sites...
4. Démo          [x] remplir avec des avis fictifs
5. Admin         nom, e-mail
→ espace prêt, mot de passe temporaire affiché une fois, lien du kiosque
```

La création est tout ou rien. **[choix proposé]** Le mot de passe est affiché plutôt qu'envoyé, pour ne pas dépendre de la messagerie.

**Modèles :** définis dans le code et copiés à la création ; les modifier ensuite n'affecte pas les clients existants. Chacun fournit sentiments et relances, messages du kiosque, espaces éventuels, vocabulaire et agences fictives.
- *Aéroport :* le contenu de `GsezAirportSeeder`, 7 espaces.
- *Banque :* sans espaces, relances sur l'accueil, l'attente, le conseil et les guichets automatiques.
- *Vierge :* les 4 sentiments avec des textes neutres et une première agence.

**Vocabulaire :** seul le mot désignant un lieu est configurable (`branch_label_singular`, `branch_label_plural`). Il remplace « agence » dans l'interface, les exports et les e-mails, avec des tournures neutres en genre. **[choix proposé]**

**Données de démo :** environ 90 jours d'avis plausibles et quelques alertes, assez pour remplir les graphiques. Elles sont marquées `is_demo`, ne déclenchent ni notification ni WhatsApp, et ne contiennent aucune coordonnée joignable. Le superadmin peut les effacer ou les régénérer sans toucher aux vrais avis. La fiche client affiche la date du dernier avis de démo et un bouton « Actualiser la démo », qui les recale jusqu'au jour même : le tableau de bord s'ouvre sur 7 jours et serait sinon vide deux semaines plus tard. **[choix proposé]**

### 5.5 Accueil, connexion et redirection

| Adresse | Contenu |
|---|---|
| `/` | Accueil public QualiMoji, édité par JOBS Conseil |
| `/login` | Connexion neutre |
| `/c/{slug}` | Connexion aux couleurs du client **[choix proposé]** |
| `/dashboard` | Ancien `/` |
| `/admin` | Superadmin |

```
┌───────────────────────────────────────────────┐
│ QualiMoji                      [Se connecter] │
│ Mesurez la satisfaction de vos clients,       │
│ sur place et en temps réel.                   │
│ [Accéder à mon espace]      (emojis kiosque)  │
├───────────────────────────────────────────────┤
│ Recueillir   →   Comprendre   →   Agir        │
│ kiosque, QR      tableaux         alertes     │
├───────────────────────────────────────────────┤
│ Une solution JOBS Conseil                     │
└───────────────────────────────────────────────┘
```

L'accueil ne cite aucun client et n'affiche ni témoignage ni chiffre inventé. **[choix proposé]**

Après connexion :

| Profil | Arrivée |
|---|---|
| `super_admin` | `/admin` |
| `admin`, `quality_director`, `zone_director`, `viewer` | `/dashboard`, limité à leur périmètre |
| `branch_director` | La fiche de son agence, sinon `/dashboard` |
| `it_admin` | `/settings` |

L'entreprise vient toujours du compte, jamais de l'adresse : se connecter sur `/c/bgfi` avec un compte GSEZ mène à l'espace GSEZ. Une personne connectée qui ouvre `/` voit « Accéder à mon espace ». La déconnexion ramène à `/c/{slug}` pour un client et à `/login` pour le superadmin.

### 5.6 Habillage

La couleur du client s'applique au back-office, à `/c/{slug}` et au kiosque, y compris survols et focus. La couleur du texte posé dessus est calculée pour rester lisible, et la teinte ajustée en mode sombre. Les couleurs d'état (alerte, succès) ne changent pas. La barre latérale affiche déjà le nom et le logo ; le repli « QualityHub » devient « QualiMoji » et le titre de l'onglet suit le client. Sans logo, on affiche les initiales.

### 5.7 BGFI et GSEZ

Un seeder rejouable crée les deux espaces en passant par le même service que « Nouveau client » :

| | BGFI | GSEZ |
|---|---|---|
| Modèle | Banque | Aéroport |
| Lieux | Agences | Sites |
| Logo | copie de `bgfi_bsc_v2/public/logo-bgfi.jpg` | `gsez-logo.png` |
| Couleur | relevée sur le logo | `#009B3E` |
| Compte | `admin@bgfi.test` | `admin@gsez.test` |

Les agences BGFI portent des noms fictifs neutres, à remplacer par les vrais. Les comptes de démo ne s'affichent sur la page de connexion que si un réglage d'environnement, éteint par défaut, l'active. Le seeder refuse de créer des comptes à mot de passe connu en production.

L'organisation « QualiMoji Demo » reste en place. La base locale est sauvegardée avant migration ; aucune commande ne la réinitialise.

## 6. Vérification

- Tests automatisés : pour chaque route recevant un identifiant, un utilisateur de A n'accède pas à une ressource de B ; droits par rôle ; suspension ; création de client pour chaque modèle ; effacement de la démo sans perte de vrais avis.
- Les tests existants, GSEZ compris, passent.
- Parcours dans le navigateur : accueil, connexion BGFI, GSEZ et superadmin, puis création d'un troisième client jusqu'à un avis déposé au kiosque et visible dans son tableau de bord.

## 7. Ordre

1. Rapatriement GSEZ
2. Séparation entre entreprises
3. Habillage et vocabulaire
4. Superadmin, modèles, démo, « Nouveau client »
5. Accueil, connexion, redirections
6. Espaces BGFI et GSEZ, parcours complet

## 8. Laissé au développeur

Mécanisme de cloisonnement, structure des classes et composants, format des modèles, répartition des avis fictifs, textes courts et détails visuels dans le style existant.
