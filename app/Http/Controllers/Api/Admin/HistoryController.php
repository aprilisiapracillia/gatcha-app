<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\GachaLog;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    /**
     * GET /api/admin/history - paginated log of every gacha pull across all users.
     * Supports optional filters: ?user_id=, ?gacha_event_id=
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 20);
        $perPage = min(max($perPage, 1), 100);

        $query = GachaLog::with(['user:id,name,email', 'item', 'event'])
            ->orderByDesc('created_at');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('gacha_event_id')) {
            $query->where('gacha_event_id', $request->integer('gacha_event_id'));
        }

        return response()->json($query->paginate($perPage));
    }
}
