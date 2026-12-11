<?php $user = session()->get('user'); ?>

<header class="d-flex flex-column flex-md-row align-items-start align-items-md-center gap-3 py-4">
    <a class="d-inline-flex align-items-center gap-2 text-decoration-none text-dark fw-semibold" href="/" aria-label="Gestionnaire de tâches, accueil">
        <span class="brand-mark d-inline-flex align-items-center justify-content-center rounded-2 text-white fs-5 lh-1" aria-hidden="true">✓</span>
        <span>Gestionnaire de tâches</span>
    </a>
    <nav class="main-navigation d-flex flex-grow-1 align-self-stretch align-items-center justify-content-md-end gap-2" aria-label="Navigation principale">
        <?php if (is_array($user)): ?>
            <span class="navbar-text text-truncate" title="<?= esc($user['nom'] ?? '', 'attr') ?>">Bonjour, <?= esc($user['nom'] ?? '') ?></span>
            <a class="btn btn-outline-success flex-shrink-0" href="/tasks">Mes tâches</a>
            <form action="/logout" method="post" class="m-0 flex-shrink-0">
                <?= csrf_field() ?>
                <button class="btn btn-outline-success" type="submit">Déconnexion</button>
            </form>
        <?php else: ?>
            <a class="btn btn-outline-success flex-shrink-0" href="/login">Se connecter</a>
            <a class="btn btn-success flex-shrink-0" href="/signup">Créer un compte</a>
        <?php endif ?>
    </nav>
</header>