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
