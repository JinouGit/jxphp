<?php
/**
 * @var \Core\Controller\Controller $this
 * @var Products $item
 * @var array $categoryOptions
 */
?>
{{layout(base)}}
<h1>Products : <?= $item->getId() ? 'modifier' : 'ajouter' ?></h1>
<?php $form = $this->Form->form($item); ?>
<form method="POST" class="card">
    <div class="card-body">
        {{csrf_token}}

        <div class="mb-3">
            <label class="form-label" for="name">Name</label>
            <?= $form->input('name', ['type' => 'text', 'required' => true]) ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="price">Price</label>
            <?= $form->input('price', ['type' => 'number', 'data' => ['step' => 'any'], 'required' => true]) ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="status">Status</label>
            <?= $form->select('status', ['class' => 'form-control form-select', 'options' => ['values' => ['draft' => 'Draft', 'published' => 'Published']]]) ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="description">Description</label>
            <?= $form->textarea('description', []) ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="release_date">Release date</label>
            <?= $form->input('release_date', ['type' => 'date', 'value' => $item->getReleaseDate()?->format('Y-m-d')]) ?>
        </div>

        <div class="mb-3">
            <label class="form-label" for="category_id">Category</label>
            <?= $form->select('category_id', ['class' => 'form-control form-select', 'options' => ['placeholder' => 'Choisir...', 'values' => $categoryOptions]]) ?>
        </div>

        <button class="btn btn-primary">Enregistrer</button>
        <a class="btn btn-link" href="<?= e($this->path('admin.products.index')) ?>">Annuler</a>
    </div>
</form>
