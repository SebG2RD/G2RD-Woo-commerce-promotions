# Changelog

## 1.2.0 — promotions sur les commandes manuelles

- Écran de commande : choix d'une campagne par ligne (« Appliquer ») ou pour toute la commande (« Appliquer à tous »), et retrait de la promotion. La promotion déjà posée sur une ligne est présélectionnée.
- Toutes les campagnes sont proposées (brouillon, programmée, active, expirée), sans tenir compte du profil ciblé ; les règles d'articles, les exclusions et l'option « déjà en promotion » restent appliquées.
- Réservé aux commandes modifiables et à la permission manage_woocommerce ; une note de commande trace chaque application.

## 1.1.2 — libellés client et facture PDF

- Panier, commande, e-mails et factures : « Total Savings » remplace « Économie G2RD (déjà déduite) ».
- Lignes de commande : « Promotion » et « Savings (excl. VAT) » remplacent « Promotion G2RD » et « Économie G2RD HT ». Les clés enregistrées ne changent pas : les anciennes commandes affichent aussi les nouveaux libellés.
- Facture WP Overnight Premium Templates : fonction `g2rd_promotions_total_savings` pour un bloc « Custom function » dans les lignes de totaux (le Customizer ne reprend pas les totaux WooCommerce).
- TVA inchangée : elle est déjà calculée sur le prix remisé ; la ligne Total Savings est informative.

## 1.1.1 — corrections de l’éditeur de campagne

- Labels et catégories : cases à cocher avec recherche au lieu de listes à sélection multiple (Ctrl inutile, sélection visible). Concerne aussi les exclusions et les Paramètres.
- Articles déjà en promotion : un seul interrupteur « Exclure » (activé par défaut). Les deux boutons radio étaient déformés par le style des champs et ne réagissaient pas visuellement.

## 1.1.0 — conformité au cahier des charges Drakkar

- Plusieurs règles par campagne ; types pourcentage, montant déduit et prix fixe, calculés sur le prix normal.
- Sélection d'articles spécifiques ; règle générale (sans label ni catégorie) pour tous les autres articles.
- Priorité par spécificité (articles > label + catégorie > label ou catégorie > générale) et priorité manuelle, au lieu de « la plus forte remise ».
- Option par campagne : exclure ou inclure les articles déjà en promotion. Les dates des promos WooCommerce sont respectées.
- Coupons : seuls les codes « Utilisation individuelle uniquement » sont refusés à côté d'un article en promotion ; l'interrupteur par campagne est supprimé.
- Liste « On sale » / section Discount calculée en arrière-plan (Action Scheduler) au lieu de parcourir le catalogue à chaque visite.
- Mode cache sécurisé limité aux campagnes actives (plus aux campagnes programmées).
- Prévisualisation : règle appliquée par article et comptage exact par règle sur tout le catalogue.
- Les campagnes 1.0.x sont lues comme une règle unique, sans migration.

## 1.0.4 — padding bandeau admin

- Marge interne du bandeau Verre (titre, CTA, tuiles) pour éviter le collage aux bords.

## 1.0.3 — version de déploiement

- ZIP de référence pour les boutiques : notifications de mise à jour GitHub, admin Verre, onglets sans reload.
- Inclut le correctif Plugin Check post-1.0.2.

## 1.0.2 — admin Verre + onglets sans reload

- Shell admin aligné Facturation / Geo (bandeau navy, tuiles, tokens `--g2rd-*`).
- Polices Instrument Sans et IBM Plex Mono embarquées (OFL).
- Navigation des onglets en hash (`#campaigns`, …) sans recharger la page.

## 1.0.1 — notifications de mise à jour

- Updater intégré : WordPress interroge les GitHub Releases et propose le ZIP officiel.
- Les sites doivent d’abord installer 1.0.1 manuellement ; les versions suivantes arriveront en notification dans Extensions.

## 1.0.0 — première version de recette

- Gestion des campagnes par label, catégorie, profil et dates.
- Tarifs dynamiques WooCommerce, exclusions et règles de non-cumul.
- Configuration Wholesale, séparation des profils et compatibilité de principe HPOS.
- Prévisualisation paginée, tableau de bord, calendrier, historique, statistiques et CSV.
- Métadonnées de commande, économies informatives, hooks de facture PDF.
- Contrôles PHP et JavaScript, tests autonomes du moteur.
- Chaîne CI/CD GitHub Actions (tests, Plugin Check, sécurité, release ZIP + SBOM).
- Les tests d'intégration, le filtre de prix dynamique et l'historique légal des prix restent à réaliser.
