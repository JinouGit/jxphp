<?php
/**
 * @var \Core\Controller\Controller $this
 * @var Users $user
 * @var bool $isNew
 * @var bool $isSelf
 */
?>
{{layout(base)}}
<h1><?= $isNew ? 'Nouvel utilisateur' : "Modifier l'utilisateur" ?></h1>
<?php $form = $this->Form->form($user); ?>
<form method="POST" class="card">
    <div class="card-body">
        {{csrf_token}}

        <div class="mb-3">
            <label class="form-label" for="username">Nom</label>
            <?= $form->input('username', ['required' => true]) ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <?= $form->input('email', ['type' => 'email', 'required' => true]) ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Mot de passe</label>
            <?= $form->input('password', ['type' => 'password', 'required' => $isNew]) ?>
            <div class="form-text"><?= $isNew ? '12 caractères minimum.' : 'Laisse vide pour garder le mot de passe actuel.' ?></div>
        </div>

        <?php if ($isSelf) : ?>
            <p class="text-body-secondary">Tu ne peux pas modifier ton propre rôle ni désactiver ton compte.</p>
        <?php else : ?>
            <div class="mb-3">
                <label class="form-label" for="role">Rôle</label>
                <?= $form->select('role', ['class' => 'form-control form-select', 'options' => ['values' => config('roles')]]) ?>
            </div>
            <div class="mb-4">
                <label class="form-label" for="active">État</label>
                <?= $form->select('active', ['class' => 'form-control form-select', 'options' => ['values' => [1 => 'Actif', 0 => 'Désactivé']]]) ?>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary">Enregistrer</button>
        <a class="btn btn-link" href="<?= e($this->path('admin.users.index')) ?>">Annuler</a>
    </div>
</form>