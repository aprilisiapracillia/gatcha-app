<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\GachaEvent;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index()
    {
        $events = GachaEvent::withCount('items')->with('items')->latest()->get()
            ->map(function (GachaEvent $event) {
                $event->total_drop_rate = $event->totalDropRate();
                $event->is_playable = $event->isPlayable();

                return $event;
            });

        return response()->json(['data' => $events]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'cost_per_pull' => ['required', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        // New events always start inactive until items totalling 100% are added.
        $event = GachaEvent::create($data + ['is_active' => false]);

        return response()->json(['message' => 'Event dibuat.', 'data' => $event], 201);
    }

    public function show(GachaEvent $event)
    {
        $event->load('items');
        $event->total_drop_rate = $event->totalDropRate();
        $event->is_playable = $event->isPlayable();

        return response()->json(['data' => $event]);
    }

    public function update(Request $request, GachaEvent $event)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'cost_per_pull' => ['sometimes', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $event->update($data);

        return response()->json(['message' => 'Event diperbarui.', 'data' => $event]);
    }

    /**
     * Toggle an event active/inactive. Activating is only allowed when
     * the sum of item drop rates is exactly 100%, as required by the spec.
     */
    public function toggleActive(Request $request, GachaEvent $event)
    {
        $request->validate(['is_active' => ['required', 'boolean']]);

        if ($request->boolean('is_active')) {
            $total = $event->totalDropRate();

            if (abs($total - 100.00) >= 0.01) {
                return response()->json([
                    'message' => "Event tidak bisa diaktifkan. Total drop rate saat ini {$total}%, harus tepat 100%.",
                ], 422);
            }
        }

        $event->update(['is_active' => $request->boolean('is_active')]);

        return response()->json(['message' => 'Status event diperbarui.', 'data' => $event]);
    }

    public function destroy(GachaEvent $event)
    {
        $event->delete();

        return response()->json(['message' => 'Event dihapus.']);
    }
}
