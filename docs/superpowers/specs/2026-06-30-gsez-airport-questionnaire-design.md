# Spec — Questionnaire de satisfaction GSEZ Airport (QualiMoji)

**Date :** 2026-06-30
**Statut :** Validé en brainstorming, en attente de revue puis d'implémentation
**Base :** clone de QualiMoji-laravel, rebrandé pour GSEZ (Gabon Special Economic Zone)

---

## 🎯 Contexte & Objectif

GSEZ Airport veut mesurer en continu la satisfaction des passagers sur 7 cas d'usage :

| # | Cas d'usage | Valeur apportée |
|---|---|---|
| 1 | Satisfaction globale des passagers | Vision temps réel de l'expérience voyageur |
| 2 | Contrôle sûreté | Détection des longues attentes et irritants |
| 3 | Gestion des bagages | Réduction des plaintes liées aux bagages |
| 4 | Accueil et orientation | Évaluation de la qualité de l'assistance |
| 5 | Propreté des installations | Contrôle continu de l'état des infrastructures |
| 6 | Salons VIP | Suivi de la qualité des services premium |
| 7 | Commerces et restaurants | Mesure de la satisfaction des concessions |

Plutôt que 7 bornes séparées, on déploie **une borne unifiée** (en plusieurs exemplaires dans l'aéroport) avec un **parcours guidé (wizard)** où le passager choisit lui-même la zone concernée.

---

## 🧭 Décisions de cadrage (brainstorming)

| Décision | Choix retenu |
|---|---|
| Mode de collecte | **Bornes fixes** (kiosques) réparties dans l'aéroport |
| Format | **1 émoji global + relance conditionnelle** (pattern QualiMoji existant) |
| Langues | **Français + Anglais** (bascule sur la borne) |
| Architecture | **Une borne unifiée** en mode wizard, pas 7 bornes distinctes |
| Sélection de zone | **Une seule zone par passage** (parcours le plus rapide) |
| Échelle émoji | **4 niveaux** : 😡 😐 🙂 😍 |

---

## 🪜 Parcours unifié (wizard)

```
ÉTAPE 1 — Émoji global
  FR : « Comment s'est passée votre expérience aujourd'hui ? »
  EN : « How was your experience today? »
        😡    😐    🙂    😍
            ↓
ÉTAPE 2 — Choix de la zone (sélection unique)
  FR : « Quel espace concerne votre avis ? »
  EN : « Which area is your feedback about? »
  [Sûreté] [Bagages] [Accueil] [Propreté]
  [Salon VIP] [Commerces] [Expérience générale]
            ↓
ÉTAPE 3 — Précision (adaptée à la zone + au signe de l'émoji)
  Si 😡/😐 → « Qu'est-ce qui n'a pas été ? »  (irritants)
  Si 🙂/😍 → « Qu'avez-vous le plus apprécié ? » (points forts)
            ↓
ÉTAPE 4 — Coordonnées (optionnel)
  FR : « Souhaitez-vous être recontacté ? »
  [Non merci]   [Oui → nom / téléphone / email]
            ↓
  Écran de remerciement
            ↓
  ⏱️ Auto-reset (« rembobine ») après délai d'inactivité
     ou bouton « Recommencer » → retour à l'étape 1
```

**Rembobine / reset :** la borne revient automatiquement à l'étape 1 après un délai d'inactivité configurable, ou via un bouton « Recommencer ». Un abandon en cours de parcours ne bloque pas la borne.

---

## 🗂️ Banque de questions — Étape 3 par zone

Question affichée à l'étape 3 :
- Émoji négatif (😡/😐) → *« Qu'est-ce qui n'a pas été ? »* / *« What went wrong? »*
- Émoji positif (🙂/😍) → *« Qu'avez-vous le plus apprécié ? »* / *« What did you appreciate most? »*

| Zone | 😡/😐 Irritants | 🙂/😍 Points forts |
|---|---|---|
| **Sûreté** | Attente trop longue · File mal organisée · Attitude des agents · Manque d'explications · Procédure trop intrusive | Passage rapide · File bien organisée · Agents courtois · Explications claires · Procédure fluide |
| **Bagages** | Attente trop longue · Bagage abîmé · Bagage manquant · Tapis mal indiqué · Chariots indisponibles | Récupération rapide · Bagages en bon état · Tapis bien indiqué · Chariots disponibles |
| **Accueil & orientation** | Signalétique insuffisante · Personnel introuvable · Information erronée · Barrière de langue · Comptoir fermé | Signalétique claire · Personnel disponible · Infos utiles · Accueil multilingue |
| **Propreté** | Toilettes sales · Sols/sièges sales · Poubelles pleines · Mauvaise odeur · Savon/papier manquant | Toilettes propres · Espaces impeccables · Bonne odeur · Sanitaires bien équipés |
| **Salon VIP** | Accueil décevant · Restauration médiocre · Inconfort/saleté · Wifi défaillant · Personnel absent · Attente | Accueil chaleureux · Bonne restauration · Confort/propreté · Bon wifi · Personnel attentionné |
| **Commerces & restaurants** | Prix trop élevés · Choix limité · Qualité des produits · Attente en caisse · Accueil du personnel · Horaires | Bon rapport qualité-prix · Large choix · Bons produits · Service rapide · Personnel agréable |
| **Expérience générale** | Temps d'attente · Accueil du personnel · Propreté · Orientation · Bagages · Confort des espaces | Personnel accueillant · Lieux propres · Orientation facile · Espaces confortables · Service efficace |

### Traductions anglaises des libellés de zone

| FR | EN |
|---|---|
| Sûreté | Security |
| Bagages | Baggage |
| Accueil & orientation | Welcome & wayfinding |
| Propreté | Cleanliness |
| Salon VIP | VIP lounge |
| Commerces & restaurants | Shops & restaurants |
| Expérience générale | Overall experience |

---

## 🔌 Mapping sur le modèle QualiMoji existant (corrigé après audit du code)

> **Audit du 2026-06-30 :** `Department`/`Campaign` n'existent **pas** dans le code (le doc `BRAINSTORM_CAMPAGNES.md` est resté à l'état de brainstorm). En revanche, le **mode `quadrimoji` existant fournit déjà** : sélection d'émoji → question de relance (options + texte libre) → coordonnées → écran de remerciement → **auto-reset**. Soit les étapes 1, 3, 4 et le « rembobine ». Le seul ajout réel est l'**étape 2 (choix de zone)** et le fait que les options de relance dépendent de la zone.

- **Organisation** : GSEZ → **Agence/Branch** : GSEZ Airport (le kiosque est identifié par `branchId`).
- **Émoji global (étape 1)** : `sentiment` du feedback. 5 clés en base (`very_happy, happy, neutral, unhappy, very_unhappy`) ; le quadrimoji n'affiche que les **4** non-neutres.
- **Zone (étape 2)** : **NOUVEAU**. Champ `zone_area` (string) sur `feedbacks` + table de config `zone_configs` (org/branch, comme `open_questions`) listant les 7 zones et leurs options.
- **Précision (étape 3)** : `follow_up_responses` (JSON `{question, selectedOptions, freeText}`), mais options issues de la **zone choisie × signe de l'émoji** (négatif → irritants, positif → points forts).
- **Coordonnées (étape 4)** : flux existant en 2 temps — `POST /kiosk/feedback` puis `PUT /kiosk/feedback/{id}/contact` (nom / genre / email / téléphone).
- **Auto-reset** : déjà présent sur l'écran de remerciement ; à régler sur **5 s**.
- **Bilingue FR/EN** : **reporté en phase 2** (aucune i18n n'existe ; tout le texte du kiosque est en français en dur). Le MVP reste **français**.

---

## 🛠️ Setup parallèle — Clone & rebranding GSEZ

1. Cloner le repo QualiMoji-laravel vers un projet GSEZ.
2. Rebranding : logo GSEZ (vert/bleu, voir `Calque_1.png`), couleurs, nom de l'app.
3. Seed initial : organisation GSEZ + agence GSEZ Airport + 7 zones.
4. Configurer la borne en mode wizard bilingue.

---

## ✅ Décisions arrêtées (validées)

- **Zone (étape 2)** = **champ léger `zone_area`** sur `feedbacks` + table `zone_configs` (org/branch) pour la liste des 7 zones et leurs options. **Pas** de `Department` (inexistant dans le code).
- **i18n FR/EN** = **reportée en phase 2**. Le MVP est **en français** (comme l'app actuelle).
- **Délai d'auto-reset** = **5 secondes** d'inactivité (configurable par borne, défaut 5 s).
- **Coordonnées (étape 4)** = **toujours proposées**, quel que soit l'émoji.
- **Sélection unique stricte** au MVP — bouton « Ajouter un autre avis » écarté (YAGNI).

---

## 📊 Métriques cibles

- Volume de feedbacks par zone et par borne
- Taux de satisfaction (% 🙂/😍) global et par zone
- Top irritants par zone (classement des `follow_up_responses` négatifs)
- Évolution dans le temps (jour / semaine / mois)
- Taux de recontact demandé (étape 4)
