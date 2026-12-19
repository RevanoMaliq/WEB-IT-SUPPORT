<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\KbCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KbCategoryController extends Controller
{
    public function index()
    {
        return view('settings.kb-categories.index', ['categories' => KbCategory::withCount('articles')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('settings.kb-categories.form', ['category' => new KbCategory(['sort_order' => 0])]);
    }

    public function store(Request $request)
    {
        KbCategory::create($this->validated($request));

        return redirect()->route('settings.kb-categories.index')->with('success', 'Kategori KB ditambahkan.');
    }

    public function edit(KbCategory $category)
    {
        return view('settings.kb-categories.form', compact('category'));
    }

    public function update(Request $request, KbCategory $category)
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('settings.kb-categories.index')->with('success', 'Kategori KB diperbarui.');
    }

    public function destroy(KbCategory $category)
    {
        if ($category->articles()->exists()) {
            return back()->with('error', 'Kategori masih memiliki artikel.');
        }
        $category->delete();

        return redirect()->route('settings.kb-categories.index')->with('success', 'Kategori KB dipindahkan ke Sampah.');
    }

    private function validated(Request $request, ?KbCategory $c = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['name' => 'nama kategori']);
        $data['slug'] = Str::slug($data['name']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        validator($data, ['slug' => [Rule::unique('kb_categories')->ignore($c?->id)]], ['slug.unique' => 'Nama kategori sudah dipakai.'])->validate();

        return $data;
    }
}
