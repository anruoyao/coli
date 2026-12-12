<?php

namespace App\Http\Controllers\Api\Search;

use App\Http\Controllers\Controller;
use App\Http\Resources\Search\SearchResultResource;
use App\Services\Search\SearchService;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SearchController extends Controller
{
    use SupportsApiResponses;

    public function __construct(private readonly SearchService $searchService)
    {
    }

    public function index(Request $request)
    {
        $query = trim(normalize_nls((string) $request->query('q', '')));
        $data = Validator::make([
            'q' => $query === '' ? null : $query,
            'type' => $request->query('type', 'all'),
            'sort' => $request->query('sort', 'relevance'),
            'page' => $request->query('page', 1),
            'time' => $request->query('time', 'any'),
            'engagement' => $request->query('engagement', 'any'),
            'nsfw' => $request->query('nsfw', false),
        ], [
            'q' => [$query === '' ? 'nullable' : 'required', 'string', 'min:2', 'max:255'],
            'type' => ['required', 'in:all,posts,users,tags,collections'],
            'sort' => ['required', 'in:relevance,latest'],
            'page' => ['required', 'integer', 'between:1,50'],
            'time' => ['required', 'in:any,day,week,month,year'],
            'engagement' => ['required', 'in:any,10,50,100'],
            'nsfw' => ['required', 'boolean'],
        ])->validate();
        $data['q'] = $query;
        $data['page'] = (int) $data['page'];
        $data['nsfw'] = filter_var($data['nsfw'], FILTER_VALIDATE_BOOLEAN);

        $results = $this->searchService->search($request, $data);

        return $this->responseSuccess([
            'data' => $results['items']->map(fn (array $item) => SearchResultResource::make($item)->resolve($request))->all(),
            'meta' => $results['meta'],
        ]);
    }

    public function suggest(Request $request)
    {
        $query = trim(normalize_nls((string) $request->query('q', '')));
        $validator = Validator::make(['q' => $query], [
            'q' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $items = $this->searchService->suggest($request, $query);

        return $this->responseSuccess([
            'data' => $items->map(fn (array $item) => SearchResultResource::make($item)->resolve($request))->all(),
        ]);
    }
}
