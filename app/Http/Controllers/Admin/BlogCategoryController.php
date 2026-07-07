<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Manage blog categories (central DB). Guarded by the `Content` group via the
 * route middleware. Deleting a category leaves its posts uncategorised.
 */
class BlogCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $category = BlogCategory::create($data);

        Audit::record('blog.category.created', 'blog', $category->name);

        return back()->with('status', "Category \"{$category->name}\" added.");
    }

    public function update(Request $request, BlogCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash', Rule::unique('blog_categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $category->update($data);

        Audit::record('blog.category.updated', 'blog', $category->name);

        return back()->with('status', 'Category updated.');
    }

    public function destroy(BlogCategory $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        Audit::record('blog.category.deleted', 'blog', $name);

        return back()->with('status', 'Category deleted.');
    }
}
