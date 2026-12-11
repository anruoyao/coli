<?php

namespace App\Http\Controllers\Api\Cosplay;

use App\Actions\Cosplay\ManageEntries;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cosplay\MergeEntriesRequest;
use App\Http\Requests\Cosplay\SaveEntryRequest;
use App\Http\Resources\Cosplay\CharacterResource;
use App\Http\Resources\Cosplay\SeriesResource;
use App\Models\Character;
use App\Models\Series;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminCatalogController extends Controller
{
    use SupportsApiResponses;

    public function __construct(private ManageEntries $entries) {}

    public function store(SaveEntryRequest $request): JsonResponse
    {
        return $this->save($request, null, 201);
    }

    public function update(SaveEntryRequest $request, int $id): JsonResponse
    {
        return $this->save($request, $id, 200);
    }

    public function merge(MergeEntriesRequest $request, int $id): JsonResponse
    {
        try {
            $target = $this->entries->merge($this->model($request), $id, (int) $request->validated('target_id'));
        } catch (ValidationException $exception) {
            return $this->validationError($exception);
        }

        return $this->entryResponse($target, 200);
    }

    private function save(SaveEntryRequest $request, ?int $id, int $status): JsonResponse
    {
        try {
            $entry = $this->entries->save($this->model($request), $id, $request->validated());
        } catch (ValidationException $exception) {
            return $this->validationError($exception);
        }

        return $this->entryResponse($entry, $status);
    }

    private function model(Request $request): string
    {
        return $request->routeIs('api.v1.admin.characters.*') ? Character::class : Series::class;
    }

    private function entryResponse(Character|Series $entry, int $status): JsonResponse
    {
        $resource = $entry instanceof Character
            ? CharacterResource::make($entry->load(['avatar', 'series'])->loadCount('followers'))
            : SeriesResource::make($entry->load('cover'));

        return $this->responseSuccess(['data' => $resource], $status);
    }

    private function validationError(ValidationException $exception): JsonResponse
    {
        return $this->responseValidationError(['message' => $exception->getMessage(), 'errors' => $exception->errors()]);
    }
}
