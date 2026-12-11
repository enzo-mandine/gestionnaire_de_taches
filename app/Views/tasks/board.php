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
$priorityClasses = [
    'basse' => 'bg-success-subtle text-success-emphasis',
    'moyenne' => 'bg-warning-subtle text-warning-emphasis',
    'haute' => 'bg-danger-subtle text-danger-emphasis',
];
?>

<main class="container task-page min-vh-100 d-flex flex-column">
    <?= $this->include('partials/menu') ?>

    <header class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 py-4">
        <div>
            <p class="text-success fw-semibold text-uppercase small mb-2">Espace de travail</p>
            <h1 class="display-6 fw-bold mb-2">Mes tâches</h1>
            <p class="text-secondary mb-0">Organisez votre travail, une étape à la fois.</p>
            <p class="text-secondary small mb-0">Pour modifier une tâche, double-cliquez sur sa carte ou sélectionnez-la au clavier puis appuyez sur Entrée.</p>
            <p class="text-secondary small mb-0">Glissez une carte vers une autre colonne pour changer son statut, ou modifiez-le dans la fenêtre de modification, notamment sur mobile.</p>
        </div>
        <div class="d-inline-flex align-self-start align-self-md-end align-items-center gap-2 p-2 pe-3 border rounded-pill bg-white bg-opacity-75 text-secondary small fw-semibold text-nowrap">
            <button class="btn btn-success rounded-circle p-0 d-inline-flex align-items-center justify-content-center flex-shrink-0 task-add-button"
                type="button" aria-label="Créer une tâche" data-bs-toggle="modal" data-bs-target="#createTaskModal">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" viewBox="0 0 12 12" aria-hidden="true">
                    <path d="M6 1v10M1 6h10" />
                </svg>
            </button>
            <span>
                <?php $total = (int) ($total ?? count($tasks ?? [])); ?>
                <?= $total ?> tâche<?= $total === 1 ? '' : 's' ?> <?= ! empty($filtered) ? 'trouvée' . ($total === 1 ? '' : 's') : 'au total' ?>
            </span>
        </div>
    </header>

    <form class="row g-2 align-items-end mb-3" method="get" action="<?= site_url('tasks') ?>" role="search" aria-label="Rechercher des tâches">
        <div class="col-12 col-md">
            <label class="form-label small text-secondary mb-1" for="taskSearch">Rechercher</label>
            <input type="search" class="form-control" id="taskSearch" name="q" maxlength="100"
                value="<?= esc($search ?? '', 'attr') ?>" placeholder="Titre ou description">
        </div>
        <div class="col-8 col-md-3">
            <label class="form-label small text-secondary mb-1" for="taskPriorityFilter">Priorité</label>
            <select class="form-select" id="taskPriorityFilter" name="priority">
                <option value="">Toutes</option>
                <?php foreach (['basse' => 'Basse', 'moyenne' => 'Moyenne', 'haute' => 'Haute'] as $value => $label): ?>
                    <option value="<?= esc($value, 'attr') ?>" <?= ($priority ?? '') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-4 col-md-auto d-flex gap-2">
            <button class="btn btn-outline-success" type="submit">Filtrer</button>
            <?php if (! empty($filtered)): ?>
                <a class="btn btn-link link-secondary" href="<?= site_url('tasks') ?>">Réinitialiser</a>
            <?php endif ?>
        </div>
    </form>

    <?php if (($total ?? 0) > count($tasks ?? [])): ?>
        <div class="alert alert-info" role="status" id="taskLimitNotice">
            Affichage limité aux <?= (int) ($limit ?? 0) ?> tâches les plus récentes sur <?= (int) $total ?>.
            Affinez la recherche pour voir les autres.
        </div>
    <?php endif ?>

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

    <section class="kanban-board d-grid gap-3 w-100 pb-5" aria-label="Tableau des tâches">
        <?php foreach ($columns as $status => $column): ?>
            <?php $columnTasks = $groupedTasks[$status] ?? []; ?>
            <section class="kanban-column kanban-column--<?= esc($status, 'attr') ?> p-3 rounded-4" aria-labelledby="column-<?= esc($status, 'attr') ?>"
                data-status="<?= esc($status, 'attr') ?>">
                <header class="kanban-column-heading d-flex align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1" id="column-<?= esc($status, 'attr') ?>">
                            <?= esc($column['title']) ?>
                        </h2>
                        <p class="small text-secondary mb-0"><?= esc($column['description']) ?></p>
                    </div>
                    <span class="kanban-count d-inline-flex align-items-center justify-content-center px-2 rounded-pill bg-success-subtle text-success-emphasis fw-bold">
                        <?= count($columnTasks) ?>
                    </span>
                </header>

                <div class="kanban-cards d-flex flex-column">
                    <div class="kanban-empty py-4 px-3 border rounded-3 bg-white bg-opacity-50 text-center text-secondary small" <?= $columnTasks === [] ? '' : 'hidden' ?>>
                        Aucune tâche dans cette colonne.
                    </div>
                    <?php foreach ($columnTasks as $task): ?>
                        <?= view('tasks/card', ['task' => $task, 'priorityClasses' => $priorityClasses, 'boardQuery' => $boardQuery ?? '']) ?>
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
<script type="module" src="<?= base_url('js/task-board.js') ?>" defer></script>
<?= $this->endSection() ?>
