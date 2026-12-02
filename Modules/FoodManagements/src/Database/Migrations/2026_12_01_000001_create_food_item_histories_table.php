<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('food_item_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_item_id')->nullable()->constrained('food_items')->nullOnDelete();
            $table->foreignId('restaurant_id')->nullable()->constrained('restaurants')->nullOnDelete();
            $table->nullableMorphs('actor');
            $table->string('actor_name')->nullable();
            $table->string('action', 30);
            $table->string('source', 20);
            $table->json('changes');
            $table->timestamp('created_at');
            $table->index(['food_item_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_item_histories');
    }
};
