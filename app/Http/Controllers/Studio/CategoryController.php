<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('studio.categories.index', ['categories' => Category::withCount('courses', 'batches')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Category::create($request->validate(['name' => ['required', 'string', 'max:100', 'unique:categories,name']]));

        return back()->with('success', __('Category created.'));
    }

    public function update(Request $request, Category $category)
    {
        $category->update($request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($category->id)]]));

        return back()->with('success', __('Category saved.'));
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return back()->with('success', __('Category deleted.'));
    }
}
