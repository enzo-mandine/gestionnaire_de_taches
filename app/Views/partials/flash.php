<?php
$alertTypes = [
    'error'   => ['class' => 'danger', 'label' => 'Erreur'],
    'warning' => ['class' => 'warning', 'label' => 'Attention'],
];
$toastTypes = [
    'success' => ['class' => 'success', 'label' => 'Succès', 'close' => 'btn-close-white'],
    'info'    => ['class' => 'info', 'label' => 'Information', 'close' => ''],
];

$alerts = [];
foreach ($alertTypes as $key => $type) {
    $message = session()->getFlashdata($key);
    if (is_string($message) && $message !== '') {
        $alerts[$key] = ['type' => $type, 'message' => $message];
    }
}

$toasts = [];
foreach ($toastTypes as $key => $type) {
    $message = session()->getFlashdata($key);
    if (is_string($message) && $message !== '') {
        $toasts[$key] = ['type' => $type, 'message' => $message];
    }
}

$formErrors = session()->getFlashdata('errors');
?>

<?php if ($alerts !== [] || (is_array($formErrors) && $formErrors !== [])): ?>
    <div class="container pt-3" aria-live="assertive">
        <?php foreach ($alerts as $alert): ?>
            <div class="alert alert-<?= esc($alert['type']['class'], 'attr') ?> alert-dismissible fade show" role="alert">
                <strong><?= esc($alert['type']['label']) ?> :</strong> <?= esc($alert['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        <?php endforeach ?>

        <?php if (is_array($formErrors) && $formErrors !== []): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Le formulaire contient des erreurs :</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($formErrors as $message): ?>
                        <li><?= esc($message) ?></li>
                    <?php endforeach ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        <?php endif ?>
    </div>
<?php endif ?>

<?php if ($toasts !== []): ?>
    <div class="toast-container position-fixed bottom-0 end-0 p-3" aria-live="polite" aria-atomic="true">
        <?php foreach ($toasts as $toast): ?>
            <div class="toast align-items-center text-bg-<?= esc($toast['type']['class'], 'attr') ?> border-0"
                role="status" data-bs-delay="5000">
                <div class="d-flex">
                    <div class="toast-body">
                        <strong><?= esc($toast['type']['label']) ?> :</strong> <?= esc($toast['message']) ?>
                    </div>
                    <button type="button" class="btn-close <?= esc($toast['type']['close'], 'attr') ?> me-2 m-auto"
                        data-bs-dismiss="toast" aria-label="Fermer"></button>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
