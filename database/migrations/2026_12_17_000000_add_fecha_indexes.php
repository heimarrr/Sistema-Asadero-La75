<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ventas') && ! Schema::hasIndex('ventas', ['fecha'])) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->index('fecha', 'ventas_fecha_index');
            });
        }

        if (Schema::hasTable('compras') && ! Schema::hasIndex('compras', ['fecha'])) {
            Schema::table('compras', function (Blueprint $table) {
                $table->index('fecha', 'compras_fecha_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ventas') && Schema::hasIndex('ventas', ['fecha'], 'ventas_fecha_index')) {
            Schema::table('ventas', function (Blueprint $table) {
                $table->dropIndex('ventas_fecha_index');
            });
        }

        if (Schema::hasTable('compras') && Schema::hasIndex('compras', ['fecha'], 'compras_fecha_index')) {
            Schema::table('compras', function (Blueprint $table) {
                $table->dropIndex('compras_fecha_index');
            });
        }
    }
};