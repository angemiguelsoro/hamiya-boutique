<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Épargne : versements (depot) et retraits
        Schema::create('savings', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('type', 10)->default('depot'); // depot | retrait
            $table->decimal('amount', 14, 2);
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings');
    }
};
