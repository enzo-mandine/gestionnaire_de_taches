<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Mes tâches<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$columns = [
    'pending' => [
        'title' => 'À faire',
        'description' => 'À traiter prochainement',
        'color' => 'warning',
    ],
    'in_progress' => [
        'title' => 'En cours',
        'description' => 'Les tâches sur lesquelles vous avancez',
        'color' => 'primary',
    ],
    'completed' => [
        'title' => 'Terminées',
        'description' => 'Le travail déjà accompli',
        'color' => 'success',
    ],
];
$groupedTasks = array_fill_keys(array_keys($columns), []);

foreach ($tasks ?? [] as $task) {
    $groupedTasks[$task['status']][] = $task;
}
?>

<main class="container min-vh-100 d-flex flex-column">
    <?= $this->include('partials/menu') ?>

    <header class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-2 py-4">
        <div>
            <p class="text-success fw-semibold text-uppercase mb-2">Espace de travail</p>
            <h1 class="h2 mb-1">Mes tâches</h1>
            <p class="text-secondary mb-0">Gardez une vue claire sur ce qu’il reste à faire.</p>
        </div>
        <span class="text-secondary small">
            <?= count($tasks ?? []) ?> tâche<?= count($tasks ?? []) === 1 ? '' : 's' ?> au total
        </span>
    </header>

    <section class="row g-3 pb-5" aria-label="Tableau des tâches">
        <?php foreach ($columns as $status => $column): ?>
            <?php $columnTasks = $groupedTasks[$status]; ?>
            <div class="col-12 col-lg-4">
                <section class="h-100 rounded-3 bg-light p-3" aria-labelledby="column-<?= esc($status, 'attr') ?>">
                    <header class="d-flex align-items-start justify-content-between gap-2 mb-3">
                        <div>
                            <h2 class="h5 mb-1" id="column-<?= esc($status, 'attr') ?>">
                                <?= esc($column['title']) ?>
                            </h2>
                            <p class="small text-secondary mb-0"><?= esc($column['description']) ?></p>
                        </div>
                        <span class="badge text-bg-<?= esc($column['color'], 'attr') ?> rounded-pill">
                            <?= count($columnTasks) ?>
                        </span>
                    </header>

                    <div class="d-flex flex-column gap-3">
                        <?php if ($columnTasks === []): ?>
                            <div class="card border-0 bg-white">
                                <div class="card-body text-center text-secondary small py-4">
                                    Aucune tâche dans cette colonne.
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($columnTasks as $task): ?>
                                <article class="card border-0 shadow-sm">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start gap-3">
                                            <span class="task-check flex-shrink-0 d-inline-flex align-items-center justify-content-center rounded-circle border border-2 border-<?= esc($column['color'], 'attr') ?> text-<?= esc($column['color'], 'attr') ?>"
                                                aria-hidden="true">
                                                <?= $status === 'completed' ? '✓' : '' ?>
                                            </span>
                                            <div class="min-w-0">
                                                <h3 class="h6 mb-2"><?= esc($task['title']) ?></h3>
                                                <?php if (! empty($task['priority']) || ! empty($task['due_date'])): ?>
                                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                                        <?php if (! empty($task['priority'])): ?>
                                                            <span class="badge text-bg-light border">
                                                                Priorité : <?= esc($task['priority']) ?>
                                                            </span>
                                                        <?php endif ?>
                                                        <?php if (! empty($task['due_date'])): ?>
                                                            <span class="badge text-bg-light border">
                                                                Échéance :
                                                                <?= esc(date('d/m/Y', strtotime($task['due_date']))) ?>
                                                            </span>
                                                        <?php endif ?>
                                                    </div>
                                                <?php endif ?>
                                                <?php if (! empty($task['description'])): ?>
                                                    <p class="small text-secondary mb-3"><?= esc($task['description']) ?></p>
                                                <?php endif ?>
                                                <?php if (! empty($task['created_at'])): ?>
                                                    <p class="small text-secondary mb-0">
                                                        Créée le <?= esc(date('d/m/Y', strtotime($task['created_at']))) ?>
                                                    </p>
                                                <?php endif ?>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach ?>
                        <?php endif ?>
                    </div>
                </section>
            </div>
        <?php endforeach ?>
    </section>
</main>
<?= $this->endSection() ?>
