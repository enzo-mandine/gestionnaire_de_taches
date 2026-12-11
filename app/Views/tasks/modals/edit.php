<div class="modal fade" id="editTaskModal" tabindex="-1" aria-labelledby="editTaskModalLabel" aria-hidden="true"
    data-reopen="<?= $editTask !== null ? 'true' : 'false' ?>">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="post" action="<?= $editTask !== null ? esc(site_url('tasks/' . $editTask['id'] . '/update') . ($boardQuery ?? ''), 'attr') : '' ?>">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="editTaskModalLabel">Modifier la tâche</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <?php if ($editTask !== null): ?>
                        <?= $this->include('partials/modal_errors') ?>
                    <?php endif ?>
                    <div class="mb-3">
                        <label class="form-label" for="editTaskTitle">Titre</label>
                        <input class="form-control" id="editTaskTitle" name="title" type="text" maxlength="255" required
                            value="<?= esc($editTask !== null ? old('title', $editTask['title'], false) : '', 'attr') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="editTaskDescription">Description <span class="text-secondary">(facultative)</span></label>
                        <textarea class="form-control" id="editTaskDescription" name="description" rows="3"><?= esc($editTask !== null ? old('description', $editTask['description'], false) : '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="editTaskStatus">Statut</label>
                        <?php $currentStatus = $editTask !== null ? old('status', $editTask['status'], false) : ''; ?>
                        <select class="form-select" id="editTaskStatus" name="status" required>
                            <?php foreach (['pending' => 'À faire', 'in_progress' => 'En cours', 'completed' => 'Terminée'] as $value => $label): ?>
                                <option value="<?= esc($value, 'attr') ?>" <?= $currentStatus === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="editTaskPriority">Priorité</label>
                        <?php $currentPriority = $editTask !== null ? old('priority', $editTask['priority'], false) : ''; ?>
                        <select class="form-select" id="editTaskPriority" name="priority" required>
                            <?php foreach (['' => 'Choisir une priorité', 'basse' => 'Basse', 'moyenne' => 'Moyenne', 'haute' => 'Haute'] as $value => $label): ?>
                                <option value="<?= esc($value, 'attr') ?>" <?= $currentPriority === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="editTaskDueDate">Échéance <span class="text-secondary">(facultative)</span></label>
                        <input class="form-control" id="editTaskDueDate" name="due_date" type="date"
                            value="<?= esc($editTask !== null ? old('due_date', $editTask['due_date'] ?? '', false) : '', 'attr') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
