<?php
/**
 * @var \Core\Controller\Controller $this
 * @var Categories $item
 */
?>
{{layout(base)}}
<h1>Categories : <?= $item->getId() ? 'modifier' : 'ajouter' ?></h1>
<?php $form = $this->Form->form($item); ?>
<form method="POST" class="card">
    <div class="card-body">
        {{csrf_token}}

        <div class="mb-3">
            <label class="form-label" for="name">Name</label>
            <?= $form->input('name', ['type' => 'text', 'required' => true]) ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="description">Description</label>
            <?= $form->textarea('description', []) ?>
        </div>

        <button class="btn btn-primary">Enregistrer</button>
        <a class="btn btn-link" href="<?= e($this->path('admin.categories.index')) ?>">Annuler</a>
    </div>
</form>
