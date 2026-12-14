<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->integer('alert_quantity')->default(2)->change());
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->integer('alert_quantity')->default(3)->change());
    }
};
