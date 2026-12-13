<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\GetDashboardDataAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller halaman utama /dashboard (SCRUM-44 CRIT-02).
 * Mematuhi Strict Thin Controller: seluruh agregasi KPI, Top 10 Prioritas, dan payload peta berada di Action.
 */
class DashboardController extends Controller
{
    public function index(Request $request, GetDashboardDataAction $action): View|JsonResponse
    {
        $data = $action->execute($request->query('level'));

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        return view('dashboard', $data);
    }
}
