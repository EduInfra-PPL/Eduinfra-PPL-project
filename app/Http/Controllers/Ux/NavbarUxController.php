<?php

namespace App\Http\Controllers\Ux;

use App\Actions\Ux\GetUserNotificationsAction;
use App\Actions\Ux\SearchOmniCatalogAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ux\OmniSearchRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mengelola fitur UX global pada navbar & footer (Omni Search, Lonceng Notifikasi, Pusat Informasi).
 */
class NavbarUxController extends Controller
{
    public function omniSearch(OmniSearchRequest $request, SearchOmniCatalogAction $action): View|JsonResponse
    {
        $payload = $action->execute($request->keyword(), $request->user());

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($payload);
        }

        return view('ux.search-results', $payload);
    }

    public function notifications(Request $request, GetUserNotificationsAction $action): JsonResponse
    {
        return response()->json($action->execute($request->user()));
    }

    public function markNotificationsRead(Request $request): JsonResponse|RedirectResponse
    {
        session([GetUserNotificationsAction::SESSION_READ_KEY => now()->toIso8601String()]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['unread_count' => 0, 'is_marked_read' => true]);
        }

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function info(string $topic = 'panduan-pengguna'): View
    {
        $topics = ['standar-sarpras', 'pedoman-csr', 'sop-verifikasi', 'kebijakan-privasi', 'helpdesk', 'layanan-auditor', 'panduan-pengguna'];
        $activeTopic = in_array($topic, $topics, true) ? $topic : 'panduan-pengguna';

        return view('ux.info-center', ['activeTopic' => $activeTopic]);
    }
}
