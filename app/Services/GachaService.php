<?php

namespace App\Services;

use App\Exceptions\GachaEventUnavailableException;
use App\Exceptions\InsufficientCoinsException;
use App\Models\GachaEvent;
use App\Models\GachaLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GachaService
{
    /**
     * Precision used for the weighted-random roll.
     * 2 decimal places -> roll range 1..10000 maps to 0.01% .. 100.00%
     */
    private const PRECISION = 10000;

    /**
     * Execute a single gacha pull for the given user & event.
     *
     * The whole operation (balance check, coin deduction, item selection,
     * log write) happens inside a single DB transaction with a row-level
     * lock (`lockForUpdate`) on the user's row. This guarantees that even
     * if the user fires several requests concurrently (double-click,
     * scripted spam, etc.) the coin balance can never go negative and
     * every pull is accounted for exactly once (atomicity + isolation).
     *
     * @throws InsufficientCoinsException
     * @throws GachaEventUnavailableException
     */
    public function pull(User $user, GachaEvent $event): GachaLog
    {
        return DB::transaction(function () use ($user, $event) {
            // Lock the user row so concurrent requests are serialized.
            /** @var User $lockedUser */
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

            // Lock the event row too, so an admin editing drop rates mid-pull
            // can't cause a torn read between the "is playable" check and
            // the actual item list used for the roll.
            /** @var GachaEvent $lockedEvent */
            $lockedEvent = GachaEvent::where('id', $event->id)->lockForUpdate()->first();

            $items = $lockedEvent->items()->orderBy('id')->get();
            $totalDropRate = (float) $items->sum(fn ($item) => (float) $item->drop_rate);

            if (
                ! $lockedEvent->is_active
                || $items->isEmpty()
                || abs($totalDropRate - 100.00) >= 0.01
                || ($lockedEvent->starts_at && $lockedEvent->starts_at->isFuture())
                || ($lockedEvent->ends_at && $lockedEvent->ends_at->isPast())
            ) {
                throw new GachaEventUnavailableException();
            }

            $cost = $lockedEvent->cost_per_pull;

            if ($lockedUser->coins < $cost) {
                throw new InsufficientCoinsException();
            }

            $winningItem = $this->rollWeightedRandom($items);

            $lockedUser->coins -= $cost;
            $lockedUser->save();

            $log = GachaLog::create([
                'user_id' => $lockedUser->id,
                'gacha_event_id' => $lockedEvent->id,
                'gacha_item_id' => $winningItem->id,
                'coins_spent' => $cost,
                'coins_balance_after' => $lockedUser->coins,
                'created_at' => now(),
            ]);

            return $log->load(['item', 'event']);
        }, 5); // retry up to 5 times automatically on deadlock
    }

    /**
     * Weighted random sampling: build a cumulative distribution over the
     * item drop rates and pick the item whose cumulative range contains
     * a uniformly random roll. Uses random_int() (CSPRNG) instead of
     * mt_rand()/rand() so results cannot be predicted or seeded by a
     * client-controlled value.
     */
    private function rollWeightedRandom($items)
    {
        $roll = random_int(1, self::PRECISION) / (self::PRECISION / 100); // 0.01 .. 100.00

        $cumulative = 0.0;

        foreach ($items as $item) {
            $cumulative += (float) $item->drop_rate;

            if ($roll <= $cumulative) {
                return $item;
            }
        }

        // Fallback for floating point rounding edge cases: return the last item.
        return $items->last();
    }
}
