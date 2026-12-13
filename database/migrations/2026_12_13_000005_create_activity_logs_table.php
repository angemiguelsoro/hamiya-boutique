<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Journal des modifications (ajouts, modifications, suppressions)
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();   // conservé même si l'utilisateur est supprimé
            $table->string('user_role', 20)->nullable();
            $table->string('action', 10);              // created | updated | deleted
            $table->string('subject_type', 50);        // Product, Purchase…
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable(); // nom lisible de l'élément
            $table->json('changes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
