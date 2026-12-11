<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Créer un compte<?= $this->endSection() ?>

<?= $this->section('content') ?>
<main class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <section class="card border-0 shadow-sm w-100 auth-panel-wide">
        <div class="card-body p-4 p-md-5">
            <a class="d-inline-flex align-items-center gap-2 text-decoration-none text-dark fw-semibold" href="/" aria-label="Gestionnaire de tâches, accueil">
                <span class="brand-mark d-inline-flex align-items-center justify-content-center rounded-2 text-white fs-5 lh-1" aria-hidden="true">✓</span>
                <span>Gestionnaire de tâches</span>
            </a>

            <h1 class="h2 mt-4 mb-2">Créer un compte</h1>
            <p class="text-secondary mb-4">Créez votre espace de travail.</p>

            <?php if (! empty($error)): ?>
                <div class="alert alert-danger py-2" role="alert"><?= esc($error) ?></div>
            <?php endif ?>

            <form action="/signup" method="post" class="vstack gap-3">
                <?php csrf_field() ?>
                <div>
                    <label class="form-label fw-semibold" for="nom">Nom</label>
                    <input
                        id="nom"
                        name="nom"
                        type="text"
                        class="form-control"
                        value="<?= old('nom', '') ?>"
                        autocomplete="name"
                        required>
                    <?php if (! empty($errors['nom'])): ?>
                        <div class="invalid-feedback d-block" id="nom-error" role="alert"><?= esc($errors['nom']) ?></div>
                    <?php endif ?>
                </div>

                <div>
                    <label class="form-label fw-semibold" for="email">Adresse e-mail</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        class="form-control"
                        value="<?= old('email', '') ?>"
                        autocomplete="email"
                        inputmode="email"
                        required>
                    <?php if (! empty($errors['email'])): ?>
                        <div class="invalid-feedback d-block" id="email-error" role="alert"><?= esc($errors['email']) ?></div>
                    <?php endif ?>
                </div>

                <div>
                    <label class="form-label fw-semibold" for="password">Mot de passe</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="form-control"
                        autocomplete="new-password"
                        minlength="8"
                        required>
                    <?php if (! empty($errors['password'])): ?>
                        <div class="invalid-feedback d-block" id="password-error" role="alert"><?= esc($errors['password']) ?></div>
                    <?php endif ?>
                </div>

                <div>
                    <label class="form-label fw-semibold" for="password_confirmation">Confirmer le mot de passe</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        class="form-control"
                        autocomplete="new-password"
                        minlength="8"
                        required>
                    <?php if (! empty($errors['password_confirmation'])): ?>
                        <div class="invalid-feedback d-block" id="password-confirmation-error" role="alert"><?= esc($errors['password_confirmation']) ?></div>
                    <?php endif ?>
                </div>

                <button class="btn btn-success w-100" type="submit">Créer mon compte</button>
            </form>

            <p class="text-secondary text-center mt-4 mb-0">
                Déjà inscrit ? <a href="/login" class="link-success fw-semibold">Se connecter</a>
            </p>
        </div>
    </section>
</main>
<?= $this->endSection() ?>