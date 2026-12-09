<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['published', 'draft'])],
        ]);

        $query = Faq::query()->with('admin:id,name');

        if (! empty($filters['search'])) {
            $term = '%'.trim($filters['search']).'%';
            $query->where(function ($query) use ($term) {
                $query->where('question', 'like', $term)
                    ->orWhere('answer', 'like', $term);
            });
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (isset($filters['status'])) {
            $query->where('is_published', $filters['status'] === 'published');
        }

        $faqs = $query->orderBy('order_number')->latest()->paginate(10)->withQueryString();
        $categories = Faq::query()->distinct()->orderBy('category')->pluck('category');

        return view('admin.faqs.index', compact('faqs', 'categories', 'filters'));
    }

    public function create(): View
    {
        return view('admin.faqs.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_published' => ['sometimes', 'boolean'],
            'order_number' => ['sometimes', 'integer', 'min:0'],
        ]);

        Faq::create([
            ...$validated,
            'admin_id' => $request->user()->id,
            'category' => ($validated['category'] ?? null) ?: 'General',
            'is_published' => $validated['is_published'] ?? true,
            'order_number' => $validated['order_number'] ?? 0,
        ]);

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'FAQ created successfully.');
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faqs.edit', compact('faq'));
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_published' => ['sometimes', 'boolean'],
            'order_number' => ['sometimes', 'integer', 'min:0'],
        ]);

        $faq->update([
            ...$validated,
            'category' => ($validated['category'] ?? $faq->category) ?: 'General',
            'is_published' => $validated['is_published'] ?? $faq->is_published,
            'order_number' => $validated['order_number'] ?? $faq->order_number,
        ]);

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'FAQ updated successfully.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'FAQ deleted successfully.');
    }
}
