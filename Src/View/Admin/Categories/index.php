<?php
/**
 * @var \Core\Controller\Controller $this
 * @var Categories[] $items
 */
?>
{{layout(base)}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0">Categories</h1>
    <a class="btn btn-primary" href="<?= e($this->path('admin.categories.add')) ?>">Ajouter</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Created at</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item) : ?>
                    <tr>
                        <td><?= e($item->getName()) ?></td>
                        <td><?= e($item->getCreatedAt()?->format('d/m/Y H:i')) ?></td>
                        <td class="pe-3">
                            <div class="d-flex justify-content-end gap-2">
                                <a class="btn btn-outline-primary btn-sm" href="<?= e($this->path('admin.categories.edit', [], ['id' => $item->getId()])) ?>">Modifier</a>
                                <form method="POST" action="<?= e($this->path('admin.categories.delete', [], ['id' => $item->getId()])) ?>" onsubmit="return confirm('Supprimer cet élément ?')">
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
