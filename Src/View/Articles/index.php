<?php
/**
 * @var \Core\Controller\Controller $this
 * @var Articles[] $articles
 */
$isAdmin = $this->isRole('admin');
?>
{{layout(base)}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0">Articles</h1>
    <?php if ($isAdmin) : ?>
        <a class="btn btn-primary" href="<?= e($this->path( 'admin.articles.add')) ?>">Ajouter un article</a>
    <?php endif; ?>
</div>

<?php foreach ($articles as $article) : ?>
    <article class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-1"><?= e($article->getTitle()) ?></h2>
            <small class="text-body-secondary"><?= e($article->getCreatedAt()->format('d/m/Y')) ?></small>
            <p class="mt-3 mb-0"><?= nl2br(e($article->getContent())) ?></p>

            <?php if ($isAdmin) : ?>
                <div class="d-flex gap-2 mt-3">
                    <a class="btn btn-outline-primary btn-sm" href="<?= e($this->path( 'admin.articles.edit', [], ['id' => $article->getId()])) ?>">Modifier</a>
                    <form method="POST" action="<?= e($this->path( 'admin.articles.delete', [], ['id' => $article->getId()])) ?>" onsubmit="return confirm('Supprimer cet article ?')">
                        {{csrf_token}}
                        <button class="btn btn-outline-danger btn-sm">Supprimer</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>