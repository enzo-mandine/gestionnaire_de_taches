<article class="kanban-card d-flex align-items-center gap-1 p-2 ps-3 border rounded-3 bg-white shadow-sm" tabindex="0" draggable="true"
    aria-label="<?= esc($task['title'], 'attr') ?> : double-cliquez ou appuyez sur Entrée pour modifier"
    data-update-url="<?= esc(site_url('tasks/' . $task['id'] . '/update') . ($boardQuery ?? ''), 'attr') ?>"
    data-status-url="<?= esc(site_url('tasks/' . $task['id'] . '/status') . ($boardQuery ?? ''), 'attr') ?>"
    data-title="<?= esc($task['title'], 'attr') ?>" data-description="<?= esc($task['description'], 'attr') ?>"
    data-status="<?= esc($task['status'], 'attr') ?>" data-priority="<?= esc($task['priority'], 'attr') ?>"
    data-due-date="<?= esc($task['due_date'] ?? '', 'attr') ?>">
    <h3 class="kanban-card-title flex-grow-1 text-truncate h6 fw-semibold mb-0" title="<?= esc($task['title'], 'attr') ?>"><?= esc($task['title']) ?></h3>
    <span class="kanban-card-priority badge flex-shrink-0 fw-normal text-capitalize <?= esc($priorityClasses[$task['priority']] ?? 'bg-secondary-subtle text-secondary-emphasis', 'attr') ?>" title="Priorité : <?= esc($task['priority'], 'attr') ?>">
        <span class="visually-hidden">Priorité : </span><?= esc($task['priority']) ?>
    </span>
    <?php if (! empty($task['due_date'])): ?>
        <p class="flex-shrink-0 text-nowrap small text-secondary mb-0">
            <span class="visually-hidden">Échéance : </span><?= esc(date('d/m/Y', strtotime($task['due_date']))) ?>
        </p>
    <?php endif ?>
    <button type="button" class="btn btn-link link-danger d-inline-flex align-items-center justify-content-center flex-shrink-0 p-0 kanban-delete-button"
        aria-label="Supprimer <?= esc($task['title'], 'attr') ?>" title="Supprimer la tâche" data-bs-toggle="modal"
        data-bs-target="#deleteTaskModal" data-delete-url="<?= esc(site_url('tasks/' . $task['id'] . '/delete') . ($boardQuery ?? ''), 'attr') ?>"
        data-title="<?= esc($task['title'], 'attr') ?>">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor"
            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3" />
        </svg>
    </button>
</article>
