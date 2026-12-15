<?php
/**
 * @var \Core\Controller\Controller $this
 * @var Articles[] $articles
 */
?>
{{layout(base)}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0">Gérer les articles</h1>
    <a class="btn btn-primary" href="<?= e($this->path( 'admin.articles.add')) ?>">Ajouter un article</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Titre</th>
                    <th>État</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articles as $article) : ?>
                    <tr>
                        <td class="ps-3"><?= e($article->getTitle()) ?></td>
                        <td>
                            <?php if ($article->getPublished()) : ?>
                                <span class="badge text-bg-success">Publié</span>
                            <?php else : ?>
                                <span class="badge text-bg-secondary">Brouillon</span>
                            <?php endif; ?>
                        </td>
                        <td class="pe-3">
                            <div class="d-flex justify-content-end gap-2">
                                <a class="btn btn-outline-primary btn-sm" href="<?= e($this->path( 'admin.articles.edit', [], ['id' => $article->getId()])) ?>">Modifier</a>
                                <form method="POST" action="<?= e($this->path( 'admin.articles.delete', [], ['id' => $article->getId()])) ?>" onsubmit="return confirm('Supprimer cet article ?')">
                                    {{csrf_token}}
                                    <button class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>