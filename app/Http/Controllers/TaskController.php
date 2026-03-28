<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskCollection;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request): TaskCollection
    {
        $tasks = $request->user()
            ->tasks()
            ->with('tags')
            ->when($request->string('status')->value(), fn ($query, string $status) => $query->byStatus($status))
            ->when($request->integer('tag_id'), fn ($query, int $tagId) => $query->byTag($tagId))
            ->when($request->string('search')->value(), fn ($query, string $search) => $query->search($search))
            ->when($request->boolean('due_soon'), fn ($query) => $query->dueSoon())
            ->latest()
            ->paginate(15);

        return new TaskCollection($tasks);
    }

    public function store(StoreTaskRequest $request): TaskResource
    {
        $task = $request->user()->tasks()->create($request->safe()->except('tag_ids'));
        $task->tags()->sync($request->validated('tag_ids', []));

        return new TaskResource($task->load('tags'));
    }

    public function show(Task $task): TaskResource
    {
        $this->authorize('view', $task);

        return new TaskResource($task->load('tags'));
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $this->authorize('update', $task);

        $task->update($request->safe()->except('tag_ids'));

        if ($request->has('tag_ids')) {
            $task->tags()->sync($request->validated('tag_ids', []));
        }

        return new TaskResource($task->load('tags'));
    }

    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return response()->json([
            'message' => 'Tarea eliminada correctamente',
        ]);
    }

    public function trashed(Request $request): TaskCollection
    {
        $tasks = $request->user()
            ->tasks()
            ->onlyTrashed()
            ->with('tags')
            ->latest()
            ->paginate(15);

        return new TaskCollection($tasks);
    }

    public function restore(Request $request, Task $task): TaskResource
    {
        $this->authorize('restore', $task);

        $task->restore();

        return new TaskResource($task->load('tags'));
    }
}
