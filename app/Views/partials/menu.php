<?php $user = session()->get('user'); ?>

<header class="d-flex align-items-center gap-3 py-4">
    <a class="d-inline-flex align-items-center gap-2 text-decoration-none text-dark fw-semibold" href="/" aria-label="Gestionnaire de tâches, accueil">
        <span class="brand-mark" aria-hidden="true">✓</span>
        <span>Gestionnaire de tâches</span>
    </a>
    <nav class="ms-auto d-flex flex-wrap gap-2" aria-label="Navigation principale">
        <?php if (is_array($user)): ?>
            <span class="navbar-text">Bonjour, <?= esc($user['nom'] ?? '') ?></span>
            <a class="btn btn-outline-success" href="/tasks">Mes tâches</a>
            <form action="/logout" method="post" class="m-0">
                <?= csrf_field() ?>
                <button class="btn btn-outline-success" type="submit">Déconnexion</button>
            </form>
        <?php else: ?>
            <a class="btn btn-outline-success" href="/login">Se connecter</a>
            <a class="btn btn-success" href="/signup">Créer un compte</a>
        <?php endif ?>
    </nav>
</header>