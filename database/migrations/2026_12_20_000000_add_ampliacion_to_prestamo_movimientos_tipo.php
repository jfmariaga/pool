<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Agrega el tipo "ampliacion": capital adicional entregado sobre un préstamo vigente. */
    public function up(): void
    {
        DB::statement("ALTER TABLE prestamo_movimientos MODIFY tipo ENUM(
            'desembolso','pago_interes','abono_capital','mixto','adjudicacion','cancelacion','ampliacion'
        ) NOT NULL");
    }

    public function down(): void
    {
        if (DB::table('prestamo_movimientos')->where('tipo', 'ampliacion')->exists()) {
            throw new RuntimeException('Hay ampliaciones registradas: no se puede revertir sin perder historial.');
        }

        DB::statement("ALTER TABLE prestamo_movimientos MODIFY tipo ENUM(
            'desembolso','pago_interes','abono_capital','mixto','adjudicacion','cancelacion'
        ) NOT NULL");
    }
};
