<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

abstract class AdminResourceController extends Controller
{
    /**
     * Apply common soft-deletable listing filters (trashed, search, status).
     */
    protected function applySoftDeletableFilters(Builder $query, Request $request): Builder
    {
        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->filled('status')) {
            $query->withStatus($request->input('status'));
        }

        return $query;
    }

    /**
     * Paginate a query or relation while preserving active query string parameters.
     */
    protected function paginateWithQuery(Builder|Relation $query, int $perPage = 10): LengthAwarePaginator
    {
        $paginator = $query->paginate($perPage);

        return $paginator->withQueryString();
    }

    /**
     * Authorize, create a resource owned by the current admin, and redirect.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $attributes
     */
    protected function storeResource(string $modelClass, array $attributes, Request $request, string $showRoute, string $message): RedirectResponse
    {
        Gate::authorize('create', $modelClass);

        $resource = $modelClass::create([
            ...$attributes,
            'admin_id' => $request->user()->id,
        ]);

        return redirect()->route($showRoute, $resource)->with('success', $message);
    }

    /**
     * Authorize, update a resource, and redirect to its detail page.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function updateResource(Model $resource, array $attributes, string $showRoute, string $message): RedirectResponse
    {
        Gate::authorize('update', $resource);

        $resource->update($attributes);

        return redirect()->route($showRoute, $resource)->with('success', $message);
    }

    /**
     * Authorize and soft-delete a resource, then redirect with a flash message.
     */
    protected function deleteResource(Model $resource, string $redirectRoute, string $message): RedirectResponse
    {
        Gate::authorize('delete', $resource);

        $resource->delete();

        return redirect()->route($redirectRoute)->with('success', $message);
    }

    /**
     * Authorize and restore a soft-deleted resource, then redirect with a flash message.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function restoreResource(string $modelClass, int|string $id, string $redirectRoute, string $message): RedirectResponse
    {
        $resource = $modelClass::onlyTrashed()->findOrFail($id);

        Gate::authorize('restore', $resource);

        $resource->restore();

        return redirect()->route($redirectRoute)->with('success', $message);
    }
}
