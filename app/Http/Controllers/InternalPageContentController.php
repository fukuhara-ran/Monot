<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Service-to-service endpoints used by Hocuspocus to load and persist
 * the raw Yjs document state (see docs/architecture.md D5).
 */
class InternalPageContentController extends Controller
{
    public function show(Request $request, string $page): JsonResponse
    {
        abort_unless($this->authorized($request), 401);

        /** @var Page|null $pageModel */
        $pageModel = Page::query()->find($page);

        if ($pageModel === null) {
            return response()->json(['ydoc_base64' => null]);
        }

        $ydoc = $pageModel->content()->value('ydoc');

        return response()->json([
            'ydoc_base64' => $ydoc === null ? null : base64_encode($ydoc),
        ]);
    }

    public function update(Request $request, string $page): JsonResponse
    {
        abort_unless($this->authorized($request), 401);

        $validated = $request->validate([
            'ydoc_base64' => ['required', 'string'],
        ]);

        /** @var Page|null $pageModel */
        $pageModel = Page::query()->find($page);

        if ($pageModel === null) {
            // The page may have been deleted while Hocuspocus was flushing;
            // dropping the update keeps this endpoint idempotent.
            return response()->json(['stored' => false]);
        }

        $pageModel->content()->updateOrCreate([], [
            'ydoc' => base64_decode($validated['ydoc_base64'], true),
        ]);

        return response()->json(['stored' => true]);
    }

    private function authorized(Request $request): bool
    {
        $expected = (string) config('services.ws.shared_secret');

        return $expected !== ''
            && $request->bearerToken() === $expected;
    }
}
