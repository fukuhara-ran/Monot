<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\User;
use App\Support\WsTokenIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PageTokenController extends Controller
{
    public function store(Request $request, Page $page): JsonResponse
    {
        Gate::authorize('view', $page);

        /** @var User $user */
        $user = $request->user();

        $payload = WsTokenIssuer::issue(
            (string) $user->id,
            (string) $page->workspace->id,
            (string) $page->id,
        );

        return response()->json($payload);
    }
}
