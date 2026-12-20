<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreScholarshipRequest;
use App\Http\Requests\Admin\UpdateScholarshipRequest;
use App\Models\Scholarship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScholarshipController extends AdminResourceController
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Scholarship::class);

        $filteredQuery = $this->applySoftDeletableFilters(Scholarship::adminListingQuery(), $request);

        return view('admin.scholarships.index', [
            'scholarships' => $this->paginateWithQuery($filteredQuery),
            ...Scholarship::adminSummaryMetrics(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Scholarship::class);

        return view('admin.scholarships.create');
    }

    public function store(StoreScholarshipRequest $request): RedirectResponse
    {
        return $this->storeResource(
            Scholarship::class,
            $request->validated(),
            $request,
            'admin.scholarships.show',
            'Scholarship published successfully.'
        );
    }

    public function show(Scholarship $scholarship): View
    {
        Gate::authorize('view', $scholarship);

        $scholarship->loadAdminDetailCounts();

        return view('admin.scholarships.show', compact('scholarship'));
    }

    public function edit(Scholarship $scholarship): View
    {
        Gate::authorize('update', $scholarship);

        return view('admin.scholarships.edit', compact('scholarship'));
    }

    public function update(UpdateScholarshipRequest $request, Scholarship $scholarship): RedirectResponse
    {
        return $this->updateResource(
            $scholarship,
            $request->validated(),
            'admin.scholarships.show',
            'Scholarship updated successfully.'
        );
    }

    public function destroy(Scholarship $scholarship): RedirectResponse
    {
        return $this->deleteResource($scholarship, 'admin.scholarships.index', 'Scholarship deleted successfully.');
    }

    public function restore(int|string $id): RedirectResponse
    {
        return $this->restoreResource(Scholarship::class, $id, 'admin.scholarships.index', 'Scholarship restored successfully.');
    }
}
