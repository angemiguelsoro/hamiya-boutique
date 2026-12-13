<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Modes de paiement : especes | mobile_money | credit
        DB::table('purchases')->where('payment_mode', 'comptant')->update(['payment_mode' => 'especes']);
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('payment_mode', 20)->default('especes')->change();
        });

        // Les remboursements de crédit peuvent aussi se faire en espèces ou mobile money
        Schema::table('credit_payments', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('especes')->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('credit_payments', fn (Blueprint $table) => $table->dropColumn('payment_method'));
        DB::table('purchases')->whereIn('payment_mode', ['especes', 'mobile_money'])->update(['payment_mode' => 'comptant']);
    }
};
