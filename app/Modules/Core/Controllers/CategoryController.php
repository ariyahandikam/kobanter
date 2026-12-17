<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\UserCategory;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = UserCategory::withCount('users')->orderBy('name')->get();

        return view('core.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('user_categories', 'code')],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'requires_attendance' => ['nullable', 'boolean'],
            'allow_self_registration' => ['nullable', 'boolean'],
            'required_document_types' => ['nullable', 'array'],
        ]);

        $category = UserCategory::create([
            'code' => Str::lower($validated['code']),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'requires_attendance' => (bool) ($validated['requires_attendance'] ?? false),
            'allow_self_registration' => (bool) ($validated['allow_self_registration'] ?? false),
            'required_document_types' => $validated['required_document_types'] ?? ['ktp'],
            'is_active' => true,
        ]);

        AuditLogger::log('core', 'category.created', $category, null, $category->toArray());

        return back()->with('success', "Kategori {$category->name} berhasil ditambahkan.");
    }

    public function update(Request $request, UserCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'requires_attendance' => ['nullable', 'boolean'],
            'allow_self_registration' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'required_document_types' => ['nullable', 'array'],
        ]);

        $old = $category->only(['name', 'requires_attendance', 'allow_self_registration', 'is_active']);

        $category->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'requires_attendance' => (bool) ($validated['requires_attendance'] ?? false),
            'allow_self_registration' => (bool) ($validated['allow_self_registration'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'required_document_types' => $validated['required_document_types'] ?? $category->required_document_types,
        ]);

        AuditLogger::log('core', 'category.updated', $category, $old, $category->only(['name', 'requires_attendance', 'allow_self_registration', 'is_active']));

        return back()->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }
}
