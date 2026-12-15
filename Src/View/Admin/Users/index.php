<?php
/**
 * @var \Core\Controller\Controller $this
 * @var Users[] $users
 */
?>
{{layout(base)}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0">Utilisateurs</h1>
    <a class="btn btn-primary" href="<?= e($this->path('admin.users.add')) ?>">Ajouter un utilisateur</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3">Nom</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>État</th>
                    <th class="text-end pe-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user) : ?>
                    <tr>
                        <td class="ps-3"><?= e($user->getUsername()) ?></td>
                        <td><?= e($user->getEmail()) ?></td>
                        <td><?= e(config('roles')[$user->getRole()] ?? $user->getRole()) ?></td>
                        <td>
                            <?php if ($user->getActive()) : ?>
                                <span class="badge text-bg-success">Actif</span>
                            <?php else : ?>
                                <span class="badge text-bg-secondary">Désactivé</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-3">
                            <a class="btn btn-outline-primary btn-sm" href="<?= e($this->path('admin.users.edit', [], ['id' => $user->getId()])) ?>">Modifier</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>