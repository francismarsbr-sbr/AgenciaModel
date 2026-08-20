<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->enum('estatus_pago', ['pendiente', 'pagado', 'reembolsado'])
                ->default('pendiente')
                ->after('estatus');
            $table->enum('metodo_pago', ['USD', 'USDT', 'BTC'])->nullable()->after('estatus_pago');
            $table->timestamp('pagado_en')->nullable()->after('metodo_pago');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn(['estatus_pago', 'metodo_pago', 'pagado_en']);
        });
    }
};
