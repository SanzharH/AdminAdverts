<?php

namespace App\Http\Controllers;

use App\Http\Requests\Advert\AdvertIndexRequest;
use App\Models\Advert;
use App\Models\Category;
use App\Queries\AdvertListQuery;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdvertController extends Controller
{
    public function index(AdvertIndexRequest $request, AdvertListQuery $listQuery): View
    {
        Gate::authorize('viewAny', Advert::class);

        $filters = $request->filters();

        return view('adverts.index', [
            'adverts' => $listQuery->build($filters)
                ->paginate(config('adverts.per_page'))
                ->withQueryString(),
            'filters' => $filters,
            'invalidFilters' => $request->invalidFilters(),
            // Все категории одним запросом; дерево собирается в шаблоне.
            'categories' => Category::query()->orderBy('name')->get(['id', 'parent_id', 'name']),
        ]);
    }
}
