<?php
// Messages saved with $this->flash() before a redirection, shown once
$messages = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
?>
<?php foreach ($messages as [$type, $message]) : ?>
    <div class="alert alert-<?= e($type) ?> alert-dismissible fade show" role="alert">
        <?= e($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endforeach; ?>