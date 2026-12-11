<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Mes tâches<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$columns = [
    'pending' => [
        'title' => 'À faire',
        'description' => 'À traiter prochainement',
    ],
    'in_progress' => [
        'title' => 'En cours',
        'description' => 'Les tâches sur lesquelles vous avancez',
    ],
    'completed' => [
        'title' => 'Terminées',
        'description' => 'Le travail déjà accompli',
    ],
];
?>

<main class="container task-page min-vh-100 d-flex flex-column">
    <?= $this->include('partials/menu') ?>

    <header class="task-page-heading d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 py-4">
        <div>
            <p class="text-success fw-semibold text-uppercase small mb-2">Espace de travail</p>
            <h1 class="display-6 fw-bold mb-2">Mes tâches</h1>
            <p class="text-secondary mb-0">Organisez votre travail, une étape à la fois.</p>
            <p class="text-secondary small mb-0">Double-cliquez sur une carte pour la modifier.</p>
            <p class="text-secondary small mb-0">Glissez une carte vers une autre colonne pour changer son statut.</p>
        </div>
        <div class="task-total d-inline-flex align-items-center gap-2">
            <button class="btn btn-success rounded-circle p-0 d-inline-flex align-items-center justify-content-center task-add-button"
                type="button" aria-label="Créer une tâche" data-bs-toggle="modal" data-bs-target="#createTaskModal">
                <span class="task-add-icon" aria-hidden="true"></span>
            </button>
            <span>
                <?= count($tasks ?? []) ?> tâche<?= count($tasks ?? []) === 1 ? '' : 's' ?> au total
            </span>
        </div>
    </header>

    <div id="taskMoveError" class="alert alert-danger" role="alert" hidden>
        <span></span>
        <button type="button" class="btn btn-sm btn-outline-danger ms-2" hidden>Actualiser la page</button>
    </div>
    <p id="taskMoveStatus" class="visually-hidden" role="status" aria-live="polite"></p>
    <div id="taskMoveSpinner" class="position-fixed top-50 start-50 translate-middle z-3 pe-none" aria-hidden="true" hidden>
        <div class="d-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-75 shadow-sm p-3">
            <span class="spinner-border spinner-border-sm text-success"></span>
        </div>
    </div>

    <section class="kanban-board pb-5" aria-label="Tableau des tâches">
        <?php foreach ($columns as $status => $column): ?>
            <?php $columnTasks = $groupedTasks[$status] ?? []; ?>
            <section class="kanban-column kanban-column--<?= esc($status, 'attr') ?>" aria-labelledby="column-<?= esc($status, 'attr') ?>"
                data-status="<?= esc($status, 'attr') ?>">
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
                    <div class="kanban-empty text-center text-secondary small" <?= $columnTasks === [] ? '' : 'hidden' ?>>
                        Aucune tâche dans cette colonne.
                    </div>
                    <?php foreach ($columnTasks as $task): ?>
                            <article class="kanban-card" tabindex="0" draggable="true"
                                aria-label="<?= esc($task['title'], 'attr') ?> : double-cliquez ou appuyez sur Entrée pour modifier"
                                data-update-url="<?= esc(site_url('tasks/' . $task['id'] . '/update'), 'attr') ?>"
                                data-status-url="<?= esc(site_url('tasks/' . $task['id'] . '/status'), 'attr') ?>"
                                data-title="<?= esc($task['title'], 'attr') ?>" data-description="<?= esc($task['description'], 'attr') ?>"
                                data-status="<?= esc($task['status'], 'attr') ?>" data-priority="<?= esc($task['priority'] ?? '', 'attr') ?>"
                                data-due-date="<?= esc($task['due_date'] ?? '', 'attr') ?>">
                                <h3 class="kanban-card-title h6 fw-semibold mb-0" title="<?= esc($task['title'], 'attr') ?>"><?= esc($task['title']) ?></h3>
                                <?php if (! empty($task['priority'])): ?>
                                    <span class="kanban-card-priority" title="Priorité : <?= esc($task['priority'], 'attr') ?>">
                                        <span class="visually-hidden">Priorité : </span><?= esc($task['priority']) ?>
                                    </span>
                                <?php endif ?>
                                <?php if (! empty($task['due_date'])): ?>
                                    <p class="kanban-card-due-date small text-secondary mb-0">
                                        <span class="visually-hidden">Échéance : </span><?= esc(date('d/m/Y', strtotime($task['due_date']))) ?>
                                    </p>
                                <?php endif ?>
                                <button type="button" class="btn btn-link link-danger kanban-delete-button"
                                    aria-label="Supprimer <?= esc($task['title'], 'attr') ?>" title="Supprimer la tâche" data-bs-toggle="modal"
                                    data-bs-target="#deleteTaskModal" data-delete-url="<?= esc(site_url('tasks/' . $task['id'] . '/delete'), 'attr') ?>"
                                    data-title="<?= esc($task['title'], 'attr') ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3" />
                                    </svg>
                                </button>
                            </article>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endforeach ?>
    </section>
    <form id="changeTaskStatusForm" method="post" data-csrf-name="<?= esc(csrf_token(), 'attr') ?>" hidden>
        <?= csrf_field() ?>
        <input type="hidden" name="status">
    </form>
</main>

<?= $this->include('tasks/modals/create') ?>
<?= $this->include('tasks/modals/edit') ?>
<?= $this->include('tasks/modals/delete') ?>
<script src="<?= base_url('js/task-board.js') ?>" defer></script>
<?= $this->endSection() ?>
