<?php
/** @var \Core\Controller\Controller $this */

// $this->setTitlePage('Contact') in a controller => "Contact - My website"
$title = ($this->titlePage ? $this->titlePage . ' - ' : '') . config('app')['name'];
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <?= $this->Html->css('bootstrap.min') ?>
    <?= $this->Html->css('style') ?>
    {{styles}}
</head>
<body>
    <?= $this->template('Layout/includes/menu') ?>
    <main class="container py-4">
        {{flash}}
        {{content}}
    </main>
    <?= $this->Html->js('bootstrap.bundle.min') ?>
    {{scripts}}
</body>
</html>
