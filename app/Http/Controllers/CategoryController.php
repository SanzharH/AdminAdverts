<?php

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Category::class);

        return view('categories.index', ['roots' => $this->categories->tree()]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Category::class);

        return view('categories.form', [
            // ?parent_id=5 — кнопка «+ подкатегория» в строке корня.
            'category' => new Category(['parent_id' => $request->integer('parent_id') ?: null]),
            'parents' => $this->categories->rootOptions(),
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = $this->categories->create($request->validated());

        return redirect()->route('categories.index')
            ->with('success', "Категория «{$category->name}» создана, slug: {$category->slug}");
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('categories.form', [
            'category' => $category,
            'parents' => $this->categories->rootOptions(except: $category),
            'hasChildren' => $category->children()->exists(),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->update($category, $request->validated());

        return redirect()->route('categories.index')
            ->with('success', "Категория «{$category->name}» сохранена");
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        try {
            $this->categories->delete($category);
        } catch (ValidationException $e) {
            return back()->with('error', "«{$category->name}»: ".$e->getMessage());
        }

        return back()->with('success', "Категория «{$category->name}» удалена");
    }
}
