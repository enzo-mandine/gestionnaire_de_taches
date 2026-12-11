<?php

namespace App\Controllers;

use App\Models\TaskModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Tasks extends BaseController
{
    /** Nombre maximal de tâches affichées sur le tableau (les plus récentes). */
    public const BOARD_LIMIT = 200;

    private const PRIORITIES = ['basse', 'moyenne', 'haute'];

    public function taskBoard(): string
    {
        $user = session()->get('user');
        ['q' => $search, 'priority' => $priority] = $this->boardFilters();

        $taskModel = model(TaskModel::class)->where('user_id', $user['id']);
        if ($search !== '') {
            // like() ne neutralise pas les jokers : on les échappe avec '!', le caractère ESCAPE de CodeIgniter.
            $likeSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $taskModel->groupStart()
                ->like('title', $likeSearch)
                ->orLike('description', $likeSearch)
                ->groupEnd();
        }
        if ($priority !== '') {
            $taskModel->where('priority', $priority);
        }

        $total = $taskModel->countAllResults(false);
        // Les plus récentes d'abord pour la limite, puis ordre d'origine pour l'affichage.
        $tasks = array_reverse($taskModel->orderBy('id', 'DESC')->findAll(self::BOARD_LIMIT));

        $groupedTasks = [];
        $editTaskId = (int) session()->getFlashdata('openEditTaskModal');
        $editTask = null;
        foreach ($tasks as $task) {
            $groupedTasks[$task['status']][] = $task;
            if ((int) $task['id'] === $editTaskId) {
                $editTask = $task;
            }
        }
        // La tâche en erreur peut être hors du tableau (filtre ou limite) : on la charge à part.
        if ($editTask === null && $editTaskId > 0) {
            $editTask = model(TaskModel::class)->where('user_id', $user['id'])->find($editTaskId);
        }

        return view('tasks/board', [
            'tasks' => $tasks,
            'total' => $total,
            'limit' => self::BOARD_LIMIT,
            'search' => $search,
            'priority' => $priority,
            'filtered' => $search !== '' || $priority !== '',
            'boardQuery' => $this->boardQuery(),
            'groupedTasks' => $groupedTasks,
            'editTask' => $editTask,
        ]);
    }

    public function create()
    {
        $data = $this->taskInput();

        if (! $this->validateData($data, $this->taskRules())) {
            return $this->redirectToBoard()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('openCreateTaskModal', true);
        }

        $user = session()->get('user');
        $taskModel = model(TaskModel::class);
        $created = $taskModel->insert(array_merge($this->taskFields($data), [
            'status' => 'pending',
            'user_id' => $user['id'],
        ]));

        if ($created === false) {
            return $this->redirectToBoard()
                ->withInput()
                ->with('error', "La tâche n'a pas pu être enregistrée.")
                ->with('openCreateTaskModal', true);
        }

        return $this->redirectToBoard()->with('success', 'La tâche a été créée.');
    }

    public function update(int $id)
    {
        $this->ownedTask($id);
        $data = $this->taskInput();
        $data['status'] = (string) $this->request->getPost('status');
        $rules = $this->taskRules();
        $rules['status'] = $this->statusRule();

        if (! $this->validateData($data, $rules)) {
            return $this->redirectToBoard()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('openEditTaskModal', $id);
        }

        $user = session()->get('user');
        $updated = model(TaskModel::class)
            ->where('user_id', $user['id'])
            ->update($id, array_merge($this->taskFields($data), ['status' => $data['status']]));

        if (! $updated) {
            return $this->redirectToBoard()
                ->withInput()
                ->with('error', "La tâche n'a pas pu être modifiée.")
                ->with('openEditTaskModal', $id);
        }

        return $this->redirectToBoard()->with('success', 'La tâche a été modifiée.');
    }

    public function changeStatus(int $id)
    {
        $this->ownedTask($id);
        $data = ['status' => (string) $this->request->getPost('status')];

        if (! $this->validateData($data, ['status' => $this->statusRule()])) {
            return $this->statusChangeResponse('Le statut de la tâche est invalide.', 422);
        }

        $user = session()->get('user');
        $updated = model(TaskModel::class)
            ->where('user_id', $user['id'])
            ->update($id, $data);

        if (! $updated) {
            return $this->statusChangeResponse("Le statut de la tâche n'a pas pu être modifié.", 500);
        }

        return $this->statusChangeResponse('Le statut de la tâche a été modifié.');
    }

    private function statusChangeResponse(string $message, int $statusCode = 200)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($statusCode)->setJSON([
                'success' => $statusCode === 200,
                'message' => $message,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->redirectToBoard()->with($statusCode === 200 ? 'success' : 'error', $message);
    }

    public function delete(int $id)
    {
        $this->ownedTask($id);
        $user = session()->get('user');
        $deleted = model(TaskModel::class)->where('user_id', $user['id'])->delete($id);

        if (! $deleted) {
            return $this->redirectToBoard()
                ->with('error', "La tâche n'a pas pu être supprimée.");
        }

        return $this->redirectToBoard()->with('success', 'La tâche a été supprimée.');
    }

    /**
     * Filtres du tableau lus dans la query string, y compris sur les POST
     * (les formulaires les y recopient pour revenir au même tableau).
     *
     * @return array{q: string, priority: string}
     */
    private function boardFilters(): array
    {
        $search = $this->request->getGet('q');
        $priority = $this->request->getGet('priority');

        return [
            'q' => is_string($search) ? mb_substr(trim($search), 0, 100) : '',
            'priority' => is_string($priority) && in_array($priority, self::PRIORITIES, true) ? $priority : '',
        ];
    }

    /** Query string (avec « ? ») qui reproduit les filtres actifs, ou chaîne vide. */
    private function boardQuery(): string
    {
        $query = http_build_query(array_filter($this->boardFilters(), static fn (string $value): bool => $value !== ''));

        return $query === '' ? '' : '?' . $query;
    }

    private function redirectToBoard()
    {
        return redirect()->to(site_url('tasks') . $this->boardQuery());
    }

    private function ownedTask(int $id): array
    {
        $user = session()->get('user');
        $task = model(TaskModel::class)->where('user_id', $user['id'])->find($id);

        if ($task === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $task;
    }

    private function taskInput(): array
    {
        return [
            'title' => trim((string) $this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')),
            'priority' => (string) $this->request->getPost('priority'),
            'due_date' => (string) $this->request->getPost('due_date'),
        ];
    }

    private function taskRules(): array
    {
        return [
            'title' => ['label' => 'Titre', 'rules' => 'required|max_length[255]'],
            'description' => ['label' => 'Description', 'rules' => 'permit_empty'],
            'priority' => ['label' => 'Priorité', 'rules' => 'required|in_list[basse,moyenne,haute]'],
            'due_date' => ['label' => 'Échéance', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
        ];
    }

    private function statusRule(): array
    {
        return ['label' => 'Statut', 'rules' => 'required|in_list[pending,in_progress,completed]'];
    }

    private function taskFields(array $data): array
    {
        return [
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'],
            'due_date' => $data['due_date'] !== '' ? $data['due_date'] : null,
        ];
    }
}
