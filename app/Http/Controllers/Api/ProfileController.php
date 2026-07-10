<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }

    /**
     * GET /api/user/history - paginated gacha history of the logged-in user.
     */
    public function history(Request $request)
    {
        $perPage = (int) $request->query('per_page', 15);
        $perPage = min(max($perPage, 1), 100);

        $logs = $request->user()
            ->gachaLogs()
            ->with(['item', 'event'])
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json($logs);
    }
}
