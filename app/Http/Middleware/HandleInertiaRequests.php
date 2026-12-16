<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'tree' => fn (): array => $this->tree($request),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function tree(Request $request): array
    {
        $user = $request->user();

        if ($user === null) {
            return [];
        }

        $workspace = $user->workspaces()->first();

        if ($workspace === null) {
            return [];
        }

        return $workspace->pages()
            ->orderBy('position')
            ->get(['uuid', 'id', 'parent_id', 'type', 'title', 'icon', 'position', 'deleted_at'])
            ->toArray();
    }
}
