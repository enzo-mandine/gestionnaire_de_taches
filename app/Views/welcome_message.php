<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Accueil<?= $this->endSection() ?>

<?= $this->section('content') ?>
<main class="container min-vh-100 d-flex flex-column">
    <?= $this->include('partials/menu') ?>

    <section class="row flex-grow-1 align-items-center py-5">
        <div class="col-12 col-lg-8 col-xl-7">
            <p class="text-success fw-semibold text-uppercase mb-2">Votre espace de travail</p>
            <h1 class="display-4 fw-semibold">Gardez vos tâches sur la bonne voie.</h1>
            <p class="fs-5 text-secondary mt-3 mb-4">Planifiez votre travail et suivez ce qu’il vous reste à faire.</p>
            <a class="btn btn-success btn-lg" href="/signup">Commencer</a>
        </div>
    </section>
</main>
<?= $this->endSection() ?>
