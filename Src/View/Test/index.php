{{layout(base)}}
<h1>Bonjour <?= e($nom) ?></h1>
<form method="POST">
    {{csrf_token}}
    <?= $this->Form->input('nom', ['value' => $nom]) ?>
</form>