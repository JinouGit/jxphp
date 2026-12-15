<?php
/**
 * @var \Core\Controller\Controller $this
 * @var Articles $article
 */
?>

{{layout(base)}}
<h1><?= $article->getId() ? "Modifier l'article" : 'Nouvel article' ?></h1>
{{error}}
<?php $form = $this->Form->form($article); ?>
<form method="POST" class="card">
    <div class="card-body">
        {{csrf_token}}

        <div class="mb-3">
            <label class="form-label" for="title">Titre</label>
            <?= $form->input('title', ['required' => true]) ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="content">Contenu</label>
            <?= $form->textarea('content', []) ?>
        </div>
        <div class="mb-4">
            <label class="form-label" for="published">État</label>
            <?= $form->select('published', ['class' => 'form-control form-select', 'options' => ['values' => [0 => 'Brouillon', 1 => 'Publié']]]) ?>
        </div>

        <button class="btn btn-primary">Enregistrer</button>
        <a class="btn btn-link" href="<?= e($this->path( 'admin.articles.index')) ?>">Annuler</a>
    </div>
</form>