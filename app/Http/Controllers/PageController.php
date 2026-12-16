<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $workspace = $user->workspaces()->firstOrFail();

        $validated = $request->validate([
            'parent_id' => ['nullable', 'uuid', Rule::exists('pages', 'uuid')->whereNull('deleted_at')],
            'type' => ['sometimes', Rule::in([Page::TYPE_PAGE, Page::TYPE_DATABASE])],
        ]);

        $parent = isset($validated['parent_id'])
            ? Page::where('uuid', $validated['parent_id'])->firstOrFail()
            : null;

        $position = (int) Page::query()
            ->where('workspace_id', $workspace->id)
            ->where('parent_id', $parent?->id)
            ->max('position') + 1;

        $page = Page::create([
            'workspace_id' => $workspace->id,
            'parent_id' => $parent?->id,
            'type' => $validated['type'] ?? Page::TYPE_PAGE,
            'title' => '',
            'position' => $position,
            'properties' => [],
        ]);

        return redirect()->route('pages.show', $page->uuid);
    }

    public function show(Page $page): Response
    {
        Gate::authorize('view', $page);

        return Inertia::render('pages/show', [
            'page' => [
                'uuid' => $page->uuid,
                'type' => $page->type,
                'title' => $page->title,
                'icon' => $page->icon,
                'content' => $page->content()->value('content_json'),
            ],
        ]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        Gate::authorize('update', $page);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:64'],
            'content' => ['sometimes', 'array'],
        ]);

        $page->update($validated);

        if (array_key_exists('content', $validated)) {
            $page->content()->updateOrCreate([], ['content_json' => $validated['content']]);
        }

        return back();
    }

    public function tree(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $workspace = $user->workspaces()->firstOrFail();

        $pages = $workspace->pages()
            ->withTrashed()
            ->orderBy('position')
            ->get(['uuid', 'id', 'parent_id', 'type', 'title', 'icon', 'position', 'deleted_at']);

        return response()->json($pages);
    }

    public function reorder(Request $request, Page $page): RedirectResponse
    {
        Gate::authorize('update', $page);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'uuid', Rule::exists('pages', 'uuid')->whereNull('deleted_at')],
            'position' => ['required', 'integer', 'min:0'],
        ]);

        $parentId = isset($validated['parent_id'])
            ? Page::where('uuid', $validated['parent_id'])->value('id')
            : null;

        $page->update([
            'parent_id' => $parentId,
            'position' => $validated['position'],
        ]);

        return back();
    }

    public function destroy(Page $page): RedirectResponse
    {
        Gate::authorize('delete', $page);

        $page->delete();

        return back();
    }

    public function restore(string $uuid): RedirectResponse
    {
        $page = Page::onlyTrashed()->where('uuid', $uuid)->firstOrFail();

        Gate::authorize('restore', $page);

        $page->restore();
        $page->descendants()->each->restore();

        return back();
    }
}
