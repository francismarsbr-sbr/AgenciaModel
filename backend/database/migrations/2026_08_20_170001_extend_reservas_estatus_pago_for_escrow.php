<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Amplía estatus_pago para el flujo escrow sin romper datos existentes.
        DB::statement("ALTER TABLE reservas DROP CONSTRAINT IF EXISTS reservas_estatus_pago_check");
        DB::statement("ALTER TABLE reservas ALTER COLUMN estatus_pago DROP DEFAULT");
        DB::statement("ALTER TABLE reservas ALTER COLUMN estatus_pago TYPE VARCHAR(20)");
        DB::statement("ALTER TABLE reservas ALTER COLUMN estatus_pago SET DEFAULT 'pendiente'");
        DB::statement("UPDATE reservas SET estatus_pago = 'pendiente' WHERE estatus_pago IS NULL");
        DB::statement("ALTER TABLE reservas ADD CONSTRAINT reservas_estatus_pago_check CHECK (estatus_pago IN ('pendiente', 'en_escrow', 'pagado', 'reembolsado'))");
    }

    public function down(): void
    {
        DB::statement("UPDATE reservas SET estatus_pago = 'pendiente' WHERE estatus_pago = 'en_escrow'");
        DB::statement("ALTER TABLE reservas DROP CONSTRAINT IF EXISTS reservas_estatus_pago_check");
        DB::statement("ALTER TABLE reservas ADD CONSTRAINT reservas_estatus_pago_check CHECK (estatus_pago IN ('pendiente', 'pagado', 'reembolsado'))");
    }
};
