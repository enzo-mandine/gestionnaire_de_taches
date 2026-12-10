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

<main class="container task-page min-vh-100 d-flex flex-column">
    <?= $this->include('partials/menu') ?>

    <header class="task-page-heading d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 py-4">
        <div>
            <p class="text-success fw-semibold text-uppercase small mb-2">Espace de travail</p>
            <h1 class="display-6 fw-bold mb-2">Mes tâches</h1>
            <p class="text-secondary mb-0">Organisez votre travail, une étape à la fois.</p>
        </div>
        <span class="task-total">
            <?= count($tasks ?? []) ?> tâche<?= count($tasks ?? []) === 1 ? '' : 's' ?> au total
        </span>
    </header>

    <section class="kanban-board pb-5" aria-label="Tableau des tâches">
        <?php foreach ($columns as $status => $column): ?>
            <?php $columnTasks = $groupedTasks[$status]; ?>
            <section class="kanban-column kanban-column--<?= esc($status, 'attr') ?>" aria-labelledby="column-<?= esc($status, 'attr') ?>">
                <header class="kanban-column-heading d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-1" id="column-<?= esc($status, 'attr') ?>">
                            <?= esc($column['title']) ?>
                        </h2>
                        <p class="small text-secondary mb-0"><?= esc($column['description']) ?></p>
                    </div>
                    <span class="kanban-count">
                        <?= count($columnTasks) ?>
                    </span>
                </header>

                <div class="kanban-cards">
                    <?php if ($columnTasks === []): ?>
                        <div class="kanban-empty text-center text-secondary small">
                            Aucune tâche dans cette colonne.
                        </div>
                    <?php else: ?>
                        <?php foreach ($columnTasks as $task): ?>
                            <article class="kanban-card">
                                <div class="d-flex align-items-start gap-3">
                                    <span class="task-check flex-shrink-0 d-inline-flex align-items-center justify-content-center rounded-circle border border-2 border-<?= esc($column['color'], 'attr') ?> text-<?= esc($column['color'], 'attr') ?>"
                                        aria-hidden="true">
                                        <?= $status === 'completed' ? '✓' : '' ?>
                                    </span>
                                    <div class="min-w-0 flex-grow-1">
                                        <h3 class="h6 fw-semibold mb-3"><?= esc($task['title']) ?></h3>
                                        <?php if (! empty($task['priority']) || ! empty($task['due_date'])): ?>
                                            <div class="d-flex flex-wrap gap-2 mb-3">
                                                <?php if (! empty($task['priority'])): ?>
                                                    <span class="task-detail">
                                                        Priorité : <?= esc($task['priority']) ?>
                                                    </span>
                                                <?php endif ?>
                                                <?php if (! empty($task['due_date'])): ?>
                                                    <span class="task-detail">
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
                                            <p class="task-created small text-secondary mb-0">
                                                Créée le <?= esc(date('d/m/Y', strtotime($task['created_at']))) ?>
                                            </p>
                                        <?php endif ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach ?>
                    <?php endif ?>
                </div>
            </section>
        <?php endforeach ?>
    </section>
</main>
<?= $this->endSection() ?>
