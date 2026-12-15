<?php

spl_autoload_register(function ($class) {
    // Convertir le nom de la classe en chemin du fichier
    $classPath = strtr($class, '\\', '/');
    // Liste des répertoires où chercher les classes
    $directories = [
        __DIR__ . '/Src/Controller/Admin/',
        __DIR__ . '/Src/Controller/',
        __DIR__ . '/Core/',
        __DIR__ . '/Core/Interfaces',
        __DIR__ . '/Core/Components/',
        __DIR__ . '/Src/Components/',
        __DIR__ . '/Src/Entity/',
        __DIR__ . '/Core/Auth/',
        __DIR__ . '/Core/Console/',
        __DIR__ . '/Src/Validation/',
        __DIR__ . '/Core/Validation/',
        __DIR__ . '/Core/Validation/Rules/',
        // Ajoutez d'autres répertoires au besoin
    ];

    // Essayer de trouver et inclure la classe dans chacun des répertoires
    foreach ($directories as $dir) {
        $file = $dir . $classPath . '.php';

        // Vérifier si le fichier existe avant de l'inclure
        if (file_exists($file)) {
            include $file;
            return; // Arrêter la recherche une fois la classe trouvée et incluse
        }
    }
});
