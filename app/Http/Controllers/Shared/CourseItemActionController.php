<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CourseItemActionController extends Controller
{
    /**
     * Validate and update the publication state of a course item (Module, Chapter, Assignment).
     */
    public function togglePublish(Request $request, Model $item, string $label): RedirectResponse
    {
        $validated = $request->validate([
            'is_published' => ['required', 'boolean'],
        ]);

        $item->is_published = (bool) $validated['is_published'];
        $item->save();

        $statusText = $item->is_published ? 'published' : 'unpublished';

        return redirect()->back()->with('success', "{$label} {$statusText} successfully.");
    }

    /**
     * Validate and reorder the position of a course item (Module, Chapter).
     */
    public function movePosition(Request $request, Model $item, string $label): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $item->move($validated['direction']);

        return redirect()->back()->with('success', "{$label} order updated.");
    }
}
