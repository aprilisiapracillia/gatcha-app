<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\GachaEvent;
use App\Models\GachaItem;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    public function index(GachaEvent $event)
    {
        return response()->json(['data' => $event->items()->orderBy('drop_rate')->get()]);
    }

    public function store(Request $request, GachaEvent $event)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rarity' => ['required', 'string', 'max:50'],
            'image_url' => ['nullable', 'string', 'max:2048'],
            'drop_rate' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ]);

        $this->assertDropRateBudget($event, $data['drop_rate']);

        $item = $event->items()->create($data);

        // Editing items invalidates the "ready" state; force re-activation check.
        if ($event->is_active && abs($event->totalDropRate() - 100.00) >= 0.01) {
            $event->update(['is_active' => false]);
        }

        return response()->json(['message' => 'Item ditambahkan.', 'data' => $item], 201);
    }

    public function update(Request $request, GachaEvent $event, GachaItem $item)
    {
        abort_unless($item->gacha_event_id === $event->id, 404);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'rarity' => ['sometimes', 'string', 'max:50'],
            'image_url' => ['nullable', 'string', 'max:2048'],
            'drop_rate' => ['sometimes', 'numeric', 'min:0.01', 'max:100'],
        ]);

        if (isset($data['drop_rate'])) {
            $this->assertDropRateBudget($event, $data['drop_rate'], excludeItemId: $item->id);
        }

        $item->update($data);

        if ($event->is_active && abs($event->totalDropRate() - 100.00) >= 0.01) {
            $event->update(['is_active' => false]);
        }

        return response()->json(['message' => 'Item diperbarui.', 'data' => $item]);
    }

    public function destroy(GachaEvent $event, GachaItem $item)
    {
        abort_unless($item->gacha_event_id === $event->id, 404);

        $item->delete();

        if ($event->is_active && abs($event->totalDropRate() - 100.00) >= 0.01) {
            $event->update(['is_active' => false]);
        }

        return response()->json(['message' => 'Item dihapus.']);
    }

    /**
     * Ensure the running total of drop rates for an event never exceeds 100%.
     * (The event can only be *activated* once the total is exactly 100%,
     * enforced separately in EventController::toggleActive)
     */
    private function assertDropRateBudget(GachaEvent $event, float $newRate, ?int $excludeItemId = null): void
    {
        $query = $event->items();

        if ($excludeItemId) {
            $query->where('id', '!=', $excludeItemId);
        }

        $existingTotal = (float) $query->sum('drop_rate');
        $projectedTotal = $existingTotal + $newRate;

        if ($projectedTotal > 100.00 + 0.001) {
            throw ValidationException::withMessages([
                'drop_rate' => ["Total drop rate akan menjadi {$projectedTotal}%. Total drop rate dalam satu event tidak boleh melebihi 100%."],
            ]);
        }
    }
}
