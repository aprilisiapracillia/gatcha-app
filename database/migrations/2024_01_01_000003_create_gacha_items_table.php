<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gacha_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gacha_event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('rarity')->default('common'); // legendary | rare | common | custom label
            $table->string('image_url')->nullable();
            // Stored in percent, 2 decimal precision (e.g. 1.00 = 1%, 19.50 = 19.5%)
            $table->decimal('drop_rate', 5, 2);
            $table->timestamps();

            $table->index('gacha_event_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gacha_items');
    }
};
