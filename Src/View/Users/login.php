<?php
/** @var \Core\Controller\Controller $this */
?>
{{layout(base)}}
<div class="row justify-content-center pt-md-5">
    <div class="col-sm-10 col-md-7 col-lg-5">
        <div class="card">
            <div class="card-body p-4">
                <h1 class="text-center">Connexion</h1>
                {{error}}
                <form method="POST">
                    {{csrf_token}}

                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <?= $this->Form->input('email', ['type' => 'email', 'required' => true]) ?>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password">Mot de passe</label>
                        <?= $this->Form->input('password', ['type' => 'password', 'required' => true]) ?>
                    </div>

                    <button class="btn btn-primary w-100">Se connecter</button>
                </form>
            </div>
        </div>
    </div>
</div>