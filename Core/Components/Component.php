<?php

class Component
{

    public function __construct()
    {
    }
    public function slugify($string)
    {
        $string = preg_replace('/[^\p{L}\p{N}\s]/u', '-', $string);
        $string = preg_replace('/\s+/', '-', $string);
        $string = preg_replace('/\-\-+/', '-', $string);
        $string = strtolower($string);

        // Ajoute un tiret avant chaque lettre majuscule
        $string = preg_replace('/([a-z])([A-Z])/', '$1-$2', $string);

        // Supprime les caractères non alphanumériques
        $string = preg_replace('/[^a-z0-9-]/', '', $string);

        // Supprime les tirets multiples
        $string = preg_replace('/-+/', '-', $string);

        // Supprime les tirets au début et à la fin de la chaîne
        $string = trim($string, '-');

        return $string;
    }
}
