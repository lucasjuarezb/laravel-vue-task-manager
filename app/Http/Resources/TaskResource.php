<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Symfony\Component\HttpFoundation\Response;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var CarbonInterface|null $dueDate */
        $dueDate = $this->due_date;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'due_date' => $dueDate?->toIso8601String(),
            'due_soon' => $dueDate !== null && $dueDate->between(now(), now()->addHours(48)),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    public function withResponse(Request $request, Response $response): void
    {
        if ($request->routeIs('tasks.store')) {
            $response->setStatusCode(201);
        }
    }
}
