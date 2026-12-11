const taskHasDueDate = document.getElementById('taskHasDueDate');
const taskDueDateFields = document.getElementById('taskDueDateFields');
const taskDueDate = document.getElementById('taskDueDate');
const createTaskModal = document.getElementById('createTaskModal');
const editTaskModal = document.getElementById('editTaskModal');
const deleteTaskModal = document.getElementById('deleteTaskModal');
const changeTaskStatusForm = document.getElementById('changeTaskStatusForm');
let editingCard = null;
let draggedCard = null;

document.querySelectorAll('.kanban-card').forEach((card) => {
    card.addEventListener('dragstart', (event) => {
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

        changeTaskStatusForm.action = draggedCard.dataset.statusUrl;
        changeTaskStatusForm.elements.status.value = column.dataset.status;
        changeTaskStatusForm.requestSubmit();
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
