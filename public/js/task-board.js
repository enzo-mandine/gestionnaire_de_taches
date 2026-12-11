const changeTaskStatusForm = document.getElementById('changeTaskStatusForm');
const taskMoveError = document.getElementById('taskMoveError');
const taskMoveStatus = document.getElementById('taskMoveStatus');
const taskMoveSpinner = document.getElementById('taskMoveSpinner');
const taskMoveReload = taskMoveError.querySelector('button');
let draggedCard = null;
let statusUpdatePending = false;
let boardNeedsReload = false;

function showMoveError(message, needsReload = false) {
    taskMoveError.querySelector('span').textContent = message;
    taskMoveReload.hidden = !needsReload;
    taskMoveError.hidden = false;
}

function updateColumn(column) {
    const count = column.querySelectorAll('.kanban-card').length;
    column.querySelector('.kanban-count').textContent = count;
    column.querySelector('.kanban-empty').hidden = count !== 0;
}

async function moveTask(card, targetColumn) {
    const sourceColumn = card.closest('.kanban-column');
    const sourceCards = card.parentElement;
    const nextCard = card.nextElementSibling;
    const originalStatus = card.dataset.status;
    const csrfInput = changeTaskStatusForm.elements.namedItem(changeTaskStatusForm.dataset.csrfName);
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 15000);

    statusUpdatePending = true;
    taskMoveError.hidden = true;
    taskMoveStatus.textContent = 'Enregistrement du déplacement en cours.';
    taskMoveSpinner.hidden = false;
    targetColumn.querySelector('.kanban-cards').append(card);
    card.dataset.status = targetColumn.dataset.status;
    updateColumn(sourceColumn);
    updateColumn(targetColumn);
    changeTaskStatusForm.elements.status.value = targetColumn.dataset.status;

    const restoreCard = () => {
        sourceCards.insertBefore(card, nextCard);
        card.dataset.status = originalStatus;
        updateColumn(sourceColumn);
        updateColumn(targetColumn);
    };

    try {
        const response = await fetch(card.dataset.statusUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(changeTaskStatusForm),
            credentials: 'same-origin',
            redirect: 'error',
            signal: controller.signal,
        });
        const result = await response.json();
        if (typeof result.csrfHash !== 'string' || result.csrfHash === '') {
            throw new Error('Jeton CSRF manquant dans la réponse.');
        }

        if (!((response.ok && result.success === true) || (response.status === 422 && result.success === false))) {
            throw new Error('Réponse inattendue du serveur.');
        }

        document.querySelectorAll('input[type="hidden"]').forEach((input) => {
            if (input.name === csrfInput.name) {
                input.value = result.csrfHash;
            }
        });

        if (result.success) {
            taskMoveError.hidden = true;
            taskMoveStatus.textContent = 'Déplacement enregistré.';
        } else {
            restoreCard();
            taskMoveStatus.textContent = '';
            showMoveError(result.message || 'Le déplacement a été refusé.');
        }
    } catch (error) {
        restoreCard();
        boardNeedsReload = true;
        taskMoveStatus.textContent = '';
        showMoveError('Impossible de confirmer le déplacement. Actualisez la page pour synchroniser le tableau.', true);
    } finally {
        window.clearTimeout(timeout);
        statusUpdatePending = false;
        taskMoveSpinner.hidden = true;
    }
}

function blockWhileUpdating(event) {
    if (statusUpdatePending || boardNeedsReload) {
        event.preventDefault();
    }
}

document.addEventListener('submit', blockWhileUpdating, true);
document.addEventListener('show.bs.modal', blockWhileUpdating);
taskMoveReload.addEventListener('click', () => window.location.reload());

document.querySelectorAll('.kanban-card').forEach((card) => {
    card.addEventListener('dragstart', (event) => {
        if (statusUpdatePending || boardNeedsReload) {
            blockWhileUpdating(event);
            return;
        }
        draggedCard = card;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', 'task');
        card.classList.add('kanban-card--dragging');
    });

    card.addEventListener('dragend', () => {
        card.classList.remove('kanban-card--dragging');
        document.querySelectorAll('.kanban-column--drop-target').forEach((column) => {
            column.classList.remove('kanban-column--drop-target');
        });
        draggedCard = null;
    });

});

document.querySelectorAll('.kanban-column').forEach((column) => {
    column.addEventListener('dragover', (event) => {
        if (draggedCard && draggedCard.dataset.status !== column.dataset.status) {
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            column.classList.add('kanban-column--drop-target');
        }
    });

    column.addEventListener('dragleave', (event) => {
        if (!column.contains(event.relatedTarget)) {
            column.classList.remove('kanban-column--drop-target');
        }
    });

    column.addEventListener('drop', (event) => {
        event.preventDefault();
        column.classList.remove('kanban-column--drop-target');
        if (!draggedCard || draggedCard.dataset.status === column.dataset.status) {
            return;
        }

        const card = draggedCard;
        draggedCard = null;
        card.classList.remove('kanban-card--dragging');
        document.querySelectorAll('.kanban-column--drop-target').forEach((target) => {
            target.classList.remove('kanban-column--drop-target');
        });
        moveTask(card, column);
    });
});

const taskHasDueDate = document.getElementById('taskHasDueDate');
const taskDueDateFields = document.getElementById('taskDueDateFields');
const taskDueDate = document.getElementById('taskDueDate');
const createTaskModal = document.getElementById('createTaskModal');
const editTaskModal = document.getElementById('editTaskModal');
const deleteTaskModal = document.getElementById('deleteTaskModal');
let editingCard = null;

document.querySelectorAll('.kanban-card').forEach((card) => {
    card.addEventListener('dblclick', (event) => {
        if (!event.target.closest('button')) {
            bootstrap.Modal.getOrCreateInstance(editTaskModal).show(card);
        }
    });

    card.addEventListener('keydown', (event) => {
        if (event.target === card && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            bootstrap.Modal.getOrCreateInstance(editTaskModal).show(card);
        }
    });
});

taskHasDueDate.addEventListener('change', () => {
    taskDueDateFields.hidden = !taskHasDueDate.checked;
    taskDueDate.disabled = !taskHasDueDate.checked;
});

createTaskModal.addEventListener('hidden.bs.modal', () => {
    taskHasDueDate.checked = false;
    taskDueDateFields.hidden = true;
    taskDueDate.disabled = true;
    createTaskModal.querySelector('[data-modal-errors]')?.remove();
});

editTaskModal.addEventListener('show.bs.modal', (event) => {
    const card = event.relatedTarget;
    editingCard = card || null;
    if (!card) {
        return;
    }

    editTaskModal.querySelector('form').action = card.dataset.updateUrl;
    document.getElementById('editTaskTitle').value = card.dataset.title;
    document.getElementById('editTaskDescription').value = card.dataset.description;
    document.getElementById('editTaskStatus').value = card.dataset.status;
    document.getElementById('editTaskPriority').value = card.dataset.priority;
    document.getElementById('editTaskDueDate').value = card.dataset.dueDate;
});

editTaskModal.addEventListener('hidden.bs.modal', () => {
    editTaskModal.querySelector('[data-modal-errors]')?.remove();
    editingCard?.focus();
    editingCard = null;
});

deleteTaskModal.addEventListener('show.bs.modal', (event) => {
    const button = event.relatedTarget;
    deleteTaskModal.querySelector('form').action = button.dataset.deleteUrl;
    document.getElementById('deleteTaskTitle').textContent = button.dataset.title;
});

if (createTaskModal.dataset.reopen === 'true') {
    bootstrap.Modal.getOrCreateInstance(createTaskModal).show();
}

if (editTaskModal.dataset.reopen === 'true') {
    bootstrap.Modal.getOrCreateInstance(editTaskModal).show();
}
