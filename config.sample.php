<?php
// Copie ce fichier en « config.php » à la racine du site et remplis les valeurs
// affichées par OVH dans l'onglet « Bases de données » de l'hébergement.
// config.php n'est pas versionné : il reste uniquement sur le serveur.
return [
    'db' => [
        'driver' => 'mysql',
        'host'   => 'xxxxxxx.mysql.db',   // adresse du serveur
        'name'   => 'xxxxxxx',            // nom de la base
        'user'   => 'xxxxxxx',            // nom d'utilisateur
        'pass'   => 'mot-de-passe',       // mot de passe choisi à la création
    ],
];
