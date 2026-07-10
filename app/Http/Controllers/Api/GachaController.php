<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GachaEventUnavailableException;
use App\Exceptions\InsufficientCoinsException;
use App\Http\Controllers\Controller;
use App\Models\GachaEvent;
use App\Services\GachaService;
use Illuminate\Http\Request;

class GachaController extends Controller
{
    public function __construct(private readonly GachaService $gachaService)
    {
    }

    /**
     * List all events that are currently playable, with their items
     * and drop rates, so the frontend can render the gacha pool.
     */
    public function index()
    {
        $events = GachaEvent::with(['items' => function ($q) {
            $q->orderBy('drop_rate', 'asc');
        }])
            ->where('is_active', true)
            ->get()
            ->filter(fn (GachaEvent $event) => $event->isPlayable())
            ->values();

        return response()->json(['data' => $events]);
    }

    public function show(GachaEvent $event)
    {
        $event->load(['items' => function ($q) {
            $q->orderBy('drop_rate', 'asc');
        }]);

        return response()->json(['data' => $event]);
    }

    /**
     * POST /api/gacha/{event}/pull
     * Executes exactly one weighted-random pull, atomically deducting coins.
     */
    public function pull(Request $request, GachaEvent $event)
    {
        try {
            $log = $this->gachaService->pull($request->user(), $event);
        } catch (InsufficientCoinsException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (GachaEventUnavailableException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Gacha berhasil!',
            'result' => [
                'item' => $log->item,
                'coins_spent' => $log->coins_spent,
                'coins_balance_after' => $log->coins_balance_after,
                'created_at' => $log->created_at,
            ]
        ]);
    }
}
