<?php
$modalErrors = session()->getFlashdata('errors');
$modalError = session()->getFlashdata('error');
?>
<?php if ((is_array($modalErrors) && $modalErrors !== []) || (is_string($modalError) && $modalError !== '')): ?>
    <div class="alert alert-danger" role="alert" data-modal-errors>
        <?php if (is_string($modalError) && $modalError !== ''): ?>
            <p class="mb-0"><?= esc($modalError) ?></p>
        <?php endif ?>
        <?php if (is_array($modalErrors) && $modalErrors !== []): ?>
            <p class="mb-1">Le formulaire contient des erreurs :</p>
            <ul class="mb-0">
                <?php foreach ($modalErrors as $message): ?>
                    <li><?= esc($message) ?></li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>
    </div>
<?php endif ?>
