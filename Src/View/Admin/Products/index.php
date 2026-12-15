<?php
/**
 * @var \Core\Controller\Controller $this
 * @var Products[] $items
 * @var array $categoryOptions
 */
?>
{{layout(base)}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0">Products</h1>
    <a class="btn btn-primary" href="<?= e($this->path('admin.products.add')) ?>">Ajouter</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Release date</th>
                    <th>Category</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item) : ?>
                    <tr>
                        <td><?= e($item->getName()) ?></td>
                        <td><?= e($item->getPrice()) ?></td>
                        <td><?= e($item->getStatus()) ?></td>
                        <td><?= e($item->getReleaseDate()?->format('d/m/Y')) ?></td>
                        <td><?= e($categoryOptions[$item->getCategoryId() ?? 0] ?? '') ?></td>
                        <td class="pe-3">
                            <div class="d-flex justify-content-end gap-2">
                                <a class="btn btn-outline-primary btn-sm" href="<?= e($this->path('admin.products.edit', [], ['id' => $item->getId()])) ?>">Modifier</a>
                                <form method="POST" action="<?= e($this->path('admin.products.delete', [], ['id' => $item->getId()])) ?>" onsubmit="return confirm('Supprimer cet élément ?')">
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
