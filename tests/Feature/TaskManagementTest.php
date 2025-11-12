<?php

use App\Models\Task;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Inertia\Inertia;

it('renders tasks ordered by position', function () {
    Task::factory()->create([
        'title' => 'Поздняя задача',
        'position' => 2,
    ]);

    Task::factory()->create([
        'title' => 'Ранняя задача',
        'position' => 1,
    ]);

    $this->withoutMiddleware(HandleInertiaRequests::class);

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => Inertia::getVersion() ?? '',
    ])->get(route('tasks.index'))
        ->assertOk()
        ->assertJson(fn (Assert $json) => $json
            ->where('component', 'Tasks/Index')
            ->where('props.tasks.0.title', 'Ранняя задача')
            ->where('props.tasks.1.title', 'Поздняя задача')
            ->where('props.statusOptions', Task::STATUSES)
            ->etc());
});

it('creates a task with the next position and default status', function () {
    Task::factory()->create(['position' => 5]);

    $this->post(route('tasks.store'), [
        'title' => 'Новая задача',
        'notes' => 'Описание',
    ])->assertRedirect(route('tasks.index'));

    $task = Task::query()->latest('id')->firstOrFail();

    expect($task->title)->toBe('Новая задача')
        ->and($task->notes)->toBe('Описание')
        ->and($task->status)->toBe(Task::STATUS_PENDING)
        ->and($task->position)->toBe(6);
});

it('updates task details and status', function () {
    $task = Task::factory()->create([
        'title' => 'Старая задача',
        'notes' => 'Старая заметка',
        'status' => Task::STATUS_PENDING,
    ]);

    $this->patch(route('tasks.update', $task), [
        'title' => 'Обновлённая задача',
        'notes' => 'Новая заметка',
        'status' => Task::STATUS_SNOOZED,
    ])->assertRedirect(route('tasks.index'));

    $task->refresh();

    expect($task->title)->toBe('Обновлённая задача')
        ->and($task->notes)->toBe('Новая заметка')
        ->and($task->status)->toBe(Task::STATUS_SNOOZED);
});

it('deletes a task and reindexes positions', function () {
    $tasks = Task::factory()
        ->count(3)
        ->sequence(
            ['title' => 'Первая', 'position' => 1],
            ['title' => 'Вторая', 'position' => 2],
            ['title' => 'Третья', 'position' => 3],
        )
        ->create();

    $this->delete(route('tasks.destroy', $tasks[1]))
        ->assertRedirect(route('tasks.index'));

    $remainingPositions = Task::query()
        ->orderBy('position')
        ->pluck('position')
        ->toArray();

    expect($remainingPositions)->toBe([1, 2]);
});

it('reorders tasks based on the provided order', function () {
    $tasks = Task::factory()
        ->count(3)
        ->sequence(
            ['title' => 'A', 'position' => 1],
            ['title' => 'B', 'position' => 2],
            ['title' => 'C', 'position' => 3],
        )
        ->create();

    $desiredOrder = $tasks->pluck('id')->reverse()->values()->all();

    $this->patch(route('tasks.reorder'), [
        'order' => $desiredOrder,
    ])->assertRedirect(route('tasks.index'));

    $actualOrder = Task::query()
        ->orderBy('position')
        ->pluck('id')
        ->toArray();

    expect($actualOrder)->toBe($desiredOrder);
});
