<?php
/**
 * Must work alone: no layout, no database, the error may come from them
 * @var string $reference
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Une erreur est survenue</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-content: center; padding: 1rem; text-align: center; background: #15171c; color: #d5d8df; font: 16px/1.5 system-ui, sans-serif; }
        a { color: #8ab4f8; }
        small { color: #9aa0ac; }
    </style>
</head>
<body>
    <h1>Une erreur est survenue</h1>
    <p>Le problème a été enregistré. Réessayez dans quelques minutes.</p>
    <p><a href="/">Retour à l'accueil</a></p>
    <small>Référence : <?= $reference ?></small>
</body>
</html>