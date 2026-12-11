<?php
$reopenCreate = (bool) session()->getFlashdata('openCreateTaskModal');
$showDueDate = $reopenCreate && (old('has_due_date') === '1' || old('due_date', '') !== '');
?>
<div class="modal fade" id="createTaskModal" tabindex="-1" aria-labelledby="createTaskModalLabel" aria-hidden="true"
    data-reopen="<?= $reopenCreate ? 'true' : 'false' ?>">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="<?= esc(site_url('tasks/create') . ($boardQuery ?? ''), 'attr') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <div>
                        <p class="text-success text-uppercase small fw-semibold mb-1">Nouvelle tâche</p>
                        <h2 class="modal-title fs-5" id="createTaskModalLabel">Ajouter une tâche</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <?php if ($reopenCreate): ?>
                        <?= $this->include('partials/modal_errors') ?>
                    <?php endif ?>
                    <div class="mb-3">
                        <label for="taskTitle" class="form-label">Titre</label>
                        <input type="text" class="form-control" id="taskTitle" name="title"
                            value="<?= esc($reopenCreate ? old('title', '', false) : '', 'attr') ?>" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label for="taskDescription" class="form-label">Description <span class="text-secondary">(facultative)</span></label>
                        <textarea class="form-control" id="taskDescription" name="description" rows="3"><?= esc($reopenCreate ? old('description', '', false) : '') ?></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="taskPriority" class="form-label">Priorité</label>
                            <select class="form-select" id="taskPriority" name="priority" required>
                                <option value="">Choisir une priorité</option>
                                <option value="basse" <?= $reopenCreate && old('priority') === 'basse' ? 'selected' : '' ?>>Basse</option>
                                <option value="moyenne" <?= $reopenCreate && old('priority') === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
                                <option value="haute" <?= $reopenCreate && old('priority') === 'haute' ? 'selected' : '' ?>>Haute</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="taskHasDueDate"
                                    name="has_due_date" value="1" aria-controls="taskDueDateFields"
                                    <?= $showDueDate ? 'checked' : '' ?>>
                                <label class="form-check-label" for="taskHasDueDate">Ajouter une échéance</label>
                            </div>
                            <div id="taskDueDateFields" <?= $showDueDate ? '' : 'hidden' ?>>
                                <label for="taskDueDate" class="form-label">Échéance</label>
                                <input type="date" class="form-control" id="taskDueDate" name="due_date"
                                    value="<?= esc($reopenCreate ? old('due_date', '', false) : '', 'attr') ?>" <?= $showDueDate ? '' : 'disabled' ?>>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">Créer la tâche</button>
                </div>
            </form>
        </div>
    </div>
</div>
