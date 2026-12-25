<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stash_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stash_import_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('type_line')->nullable();
            $table->string('base_type')->nullable();
            $table->string('rarity', 20)->nullable(); // Normal|Magic|Rare|Unique|Currency|Gem|DivinationCard
            $table->string('category', 40)->nullable(); // derived bucket for filtering
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedTinyInteger('links')->nullable();
            $table->unsignedTinyInteger('gem_level')->nullable();
            $table->unsignedTinyInteger('gem_quality')->nullable();
            $table->unsignedTinyInteger('map_tier')->nullable();
            $table->boolean('corrupted')->default(false);
            $table->string('icon')->nullable();
            $table->decimal('unit_chaos_value', 14, 4)->nullable();
            $table->decimal('unit_divine_value', 14, 4)->nullable();
            $table->decimal('total_chaos_value', 14, 4)->nullable();
            $table->decimal('total_divine_value', 14, 4)->nullable();
            $table->boolean('matched')->default(false);
            $table->string('match_strategy', 20)->nullable(); // name|type_line|base_type|gem_level
            $table->timestamps();

            $table->index(['stash_import_id', 'category']);
            $table->index(['stash_import_id', 'matched']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stash_items');
    }
};
