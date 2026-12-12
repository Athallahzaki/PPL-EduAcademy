<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpCenterController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
        ]);

        $query = Faq::published();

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

        $faqs = $query->orderBy('order_number')->latest()->paginate(10)->withQueryString();
        $categories = Faq::published()->distinct()->orderBy('category')->pluck('category');

        return view('help-center.index', compact('faqs', 'categories', 'filters'));
    }
}
