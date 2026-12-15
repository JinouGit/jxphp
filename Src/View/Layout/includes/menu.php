<?php
/** @var \Core\Controller\Controller $this */

$links = [
    'home.index' => 'Accueil',
    'articles.index' => 'Articles',
];
if ($this->isRole('admin')) {
    $links[ 'admin.articles.index'] = 'Gérer les articles';
    $links['admin.users.index'] = 'Utilisateurs';
    $links['admin.products.index'] = 'Products';
    $links['admin.categories.index'] = 'Categories';
}
$current = $this->currentRoute['name'] ?? '';
?>
<nav class="navbar navbar-expand-md bg-body-tertiary border-bottom">
    <div class="container">
        <a class="navbar-brand" href="<?= e($this->path('home.index')) ?>">Jxphp</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <?php foreach ($links as $name => $label) : ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $name === $current ? 'active' : '' ?>" <?= $name === $current ? 'aria-current="page"' : '' ?> href="<?= e($this->path($name)) ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($this->isLogged()) : ?>
                <span class="navbar-text me-3"><?= e((new Auth())->user()['username']) ?></span>
                <form method="POST" action="<?= e($this->path('users.logout')) ?>">
                    {{csrf_token}}
                    <button class="btn btn-outline-secondary btn-sm">Se déconnecter</button>
                </form>
            <?php else : ?>
                <a class="btn btn-primary btn-sm" href="<?= e($this->path('users.login')) ?>">Se connecter</a>
            <?php endif; ?>
        </div>
    </div>
</nav>