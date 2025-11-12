<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderTasksRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(): Response
    {
        $tasks = Task::query()->ordered()->get();

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks,
            'statusOptions' => Task::STATUSES,
        ]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $position = (int) Task::query()->max('position');

        Task::query()->create([
            'title' => $data['title'],
            'notes' => $data['notes'] ?? null,
            'status' => $data['status'] ?? Task::STATUS_PENDING,
            'position' => $position + 1,
        ]);

        return redirect()->route('tasks.index');
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $task->fill($request->validated());
        $task->save();

        return redirect()->route('tasks.index');
    }

    public function destroy(Task $task): RedirectResponse
    {
        DB::transaction(function () use ($task): void {
            $task->delete();
            $this->reindexPositions();
        });

        return redirect()->route('tasks.index');
    }

    public function reorder(ReorderTasksRequest $request): RedirectResponse
    {
        $order = $request->validated('order');

        DB::transaction(function () use ($order): void {
            foreach ($order as $index => $taskId) {
                Task::query()->whereKey($taskId)->update(['position' => $index + 1]);
            }
        });

        return redirect()->route('tasks.index');
    }

    private function reindexPositions(): void
    {
        $ids = Task::query()
            ->orderBy('position')
            ->orderByDesc('id')
            ->pluck('id');

        foreach ($ids as $index => $id) {
            Task::query()->whereKey($id)->update(['position' => $index + 1]);
        }
    }
}
