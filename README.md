# Foody

Carnet de recettes partagé entre amis. PHP 8 + MySQL, sans framework ni dépendance.

## Fonctions
- Comptes sur invitation (le premier compte créé est l'administrateur), espace personnel par cuisinier
- Recettes avec photo, catégories, ingrédients, étapes, minuteurs, astuce, brouillons
- Recherche dans les titres, les ingrédients et les catégories ; filtres par catégorie et par cuisinier
- Sélection de plats, nombre de personnes par plat, liste de courses calculée et rangée par rayon
- « Lire la recette » : une étape par écran, écran maintenu allumé, minuteurs
- Paramètres : profil, compte, réglages de cuisine, visibilité, export, suppression du compte

## Mise en ligne sur un hébergement OVH
1. Associer ce dépôt au sous-domaine dans l'onglet Multisite (déploiement Git), dossier racine `foody`.
2. Créer une base MySQL dans l'onglet « Bases de données ».
3. Copier `config.sample.php` en `config.php` à la racine du site (par FTP ou le gestionnaire de fichiers) et y mettre les identifiants de la base. Ce fichier n'est pas versionné.
4. Ouvrir le site : les tables se créent toutes seules, puis la page de création du premier compte s'affiche.

PHP 8.0 minimum, avec les extensions pdo_mysql, gd et fileinfo. Le dossier `uploads/` doit rester accessible en écriture.

## Développement local
`php -S 127.0.0.1:8088 index.php` : sans `config.php`, une base SQLite est créée dans `data/`.
