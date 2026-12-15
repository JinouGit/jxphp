<?php
/**
 * Error page shown only when APP_ENV=dev
 * @var Throwable $error
 */
$lines = is_file($error->getFile()) ? file($error->getFile()) : [];
$first = max(0, $error->getLine() - 6);
$short = fn(string $text) => str_replace(ROOT, '', $text);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= e($error::class) ?></title>
    <style>
        body { margin: 0; padding: 2rem; background: #15171c; color: #d5d8df; font: 16px/1.5 system-ui, sans-serif; }
        main { max-width: 1000px; margin: auto; }
        h1 { margin: .25rem 0 1rem; font-size: 1.5rem; color: #f2a1a1; overflow-wrap: anywhere; }
        pre { padding: 1rem 0; background: #1e2128; border: 1px solid #2f343e; border-radius: .75rem; overflow-x: auto; font-size: 14px; }
        pre span { display: block; padding: 0 1rem; }
        .current { background: #4a2a2e; }
        .muted { color: #9aa0ac; }
    </style>
</head>
<body>
<main>
    <div class="muted"><?= e($error::class) ?></div>
    <h1><?= e($short($error->getMessage())) ?></h1>
    <p><?= e($short($error->getFile())) ?>, ligne <?= $error->getLine() ?></p>
    <pre><?php foreach (array_slice($lines, $first, 11, true) as $i => $line) : ?><span class="<?= $i + 1 === $error->getLine() ? 'current' : '' ?>"><?= sprintf('%4d', $i + 1) ?>  <?= e(rtrim($line)) ?></span><?php endforeach; ?></pre>
    <h2>Chemin parcouru</h2>
    <pre><?php foreach (explode("\n", $error->getTraceAsString()) as $step) : ?><span><?= e($short($step)) ?></span><?php endforeach; ?></pre>
</main>
</body>
</html>