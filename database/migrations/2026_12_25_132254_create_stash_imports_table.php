<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stash_imports', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('game', 10); // poe1 | poe2
            $table->string('league');
            $table->string('source', 20); // manual_text | manual_json | oauth
            $table->unsignedInteger('item_count')->default(0);
            $table->unsignedInteger('matched_count')->default(0);
            $table->decimal('total_chaos_value', 14, 2)->default(0);
            $table->decimal('total_divine_value', 14, 2)->default(0);
            $table->timestamp('priced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stash_imports');
    }
};
