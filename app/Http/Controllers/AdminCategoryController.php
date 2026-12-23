<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * US43: Let administrators manage the campaign categories.
 */
class AdminCategoryController extends Controller
{
    public const MAX_NAME_LENGTH = 80;

    public const MAX_DESCRIPTION_LENGTH = 500;

    /**
     * List every category with the number of campaigns that use it.
     */
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('campaigns')
            ->orderBy('name')
            ->paginate(15);

        return view('pages.admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Show the form used to create a category.
     */
    public function create(): View
    {
        return view('pages.admin.categories.create');
    }

    /**
     * Store a new category, recording the acting administrator.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:'.self::MAX_NAME_LENGTH, 'unique:category,name'],
            'description' => ['nullable', 'string', 'max:'.self::MAX_DESCRIPTION_LENGTH],
        ]);

        Category::create([
            'name' => trim($validated['name']),
            'description' => $this->normaliseDescription($validated['description'] ?? null),
            'administrator_id' => Auth::id(),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->withSuccess('Category created successfully.');
    }

    /**
     * Show the form used to edit a category.
     */
    public function edit(Category $category): View
    {
        return view('pages.admin.categories.edit', [
            'category' => $category,
        ]);
    }

    /**
     * Update a category, recording the acting administrator.
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:'.self::MAX_NAME_LENGTH,
                Rule::unique('category', 'name')->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:'.self::MAX_DESCRIPTION_LENGTH],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'description' => $this->normaliseDescription($validated['description'] ?? null),
            'administrator_id' => Auth::id(),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->withSuccess('Category updated successfully.');
    }

    /**
     * Delete an unused category. Categories still referenced by campaigns are
     * never deleted and their campaigns are never cascade-deleted.
     */
    public function destroy(Category $category): RedirectResponse
    {
        $campaignCount = $category->campaigns()->count();

        if ($campaignCount > 0) {
            return redirect()
                ->route('admin.categories.index')
                ->withErrors([
                    'category' => sprintf(
                        'The category "%s" cannot be deleted because %d campaign%s still use%s it. Move those campaigns to another category first.',
                        $category->name,
                        $campaignCount,
                        $campaignCount === 1 ? '' : 's',
                        $campaignCount === 1 ? 's' : '',
                    ),
                ]);
        }

        try {
            $category->delete();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.categories.index')
                ->withErrors([
                    'category' => 'The category could not be deleted because it is still in use. Move its campaigns to another category first.',
                ]);
        }

        return redirect()
            ->route('admin.categories.index')
            ->withSuccess('Category deleted successfully.');
    }

    /**
     * Treat an empty description as null so the schema stores no blank text.
     */
    private function normaliseDescription(?string $description): ?string
    {
        $description = trim((string) $description);

        return $description === '' ? null : $description;
    }
}
