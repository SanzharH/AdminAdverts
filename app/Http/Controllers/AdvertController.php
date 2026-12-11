<?php

namespace App\Http\Controllers;

use App\Http\Requests\Advert\AdvertIndexRequest;
use App\Http\Requests\Advert\ChangeStatusRequest;
use App\Models\Advert;
use App\Models\Category;
use App\Queries\AdvertListQuery;
use App\Services\AdvertExporter;
use App\Services\AdvertStatusService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    /** CSV с теми же фильтрами и сортировкой, что и список. */
    public function export(AdvertIndexRequest $request, AdvertExporter $exporter): StreamedResponse
    {
        Gate::authorize('export', Advert::class);

        return $exporter->download($request->filters(), $request->user());
    }

    public function show(Advert $advert, UserService $users): View
    {
        Gate::authorize('view', $advert);

        $advert->load([
            'category.parent',
            'author',
            'photos',
            'statusHistory.moderator',
            'services' => fn ($q) => $q->orderByDesc('starts_at')->orderByDesc('id'),
            'services.creator',
            'services.canceller',
        ]);

        return view('adverts.show', [
            'advert' => $advert,
            'authorCounts' => $users->advertCountsByStatus($advert->author),
            'statusDecision' => Gate::inspect('changeStatus', $advert),
        ]);
    }

    public function changeStatus(ChangeStatusRequest $request, Advert $advert, AdvertStatusService $statuses): RedirectResponse
    {
        $updated = $statuses->change(
            $advert,
            $request->targetStatus(),
            $request->expectedStatus(),
            $request->validated('reason'),
            $request->user(),
        );

        return redirect()->route('adverts.show', $advert)
            ->with('success', "Статус изменён: {$updated->status->label()}");
    }
}
