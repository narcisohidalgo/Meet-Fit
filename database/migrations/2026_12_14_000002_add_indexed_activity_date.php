<?php

use App\Support\FechaActividad;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'actdemandada_fecha_index';

    public function up(): void
    {
        if (!Schema::hasColumn('actdemandada', 'fecha')) {
            Schema::table('actdemandada', fn (Blueprint $table) => $table->date('fecha')->nullable());
        }

        DB::table('actdemandada')
            ->whereNotNull('dia')
            ->whereNull('fecha')
            ->select('id', 'dia')
            ->chunkById(500, function ($actividades): void {
                foreach ($actividades as $actividad) {
                    $fecha = FechaActividad::normalizar($actividad->dia);

                    if ($fecha !== null) {
                        DB::table('actdemandada')
                            ->where('id', $actividad->id)
                            ->where('dia', $actividad->dia)
                            ->whereNull('fecha')
                            ->update(['fecha' => $fecha]);
                    }
                }
            });

        if (!Schema::hasIndex('actdemandada', self::INDEX)) {
            Schema::table('actdemandada', fn (Blueprint $table) => $table->index('fecha', self::INDEX));
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('actdemandada', self::INDEX)) {
            Schema::table('actdemandada', fn (Blueprint $table) => $table->dropIndex(self::INDEX));
        }

        if (Schema::hasColumn('actdemandada', 'fecha')) {
            Schema::table('actdemandada', fn (Blueprint $table) => $table->dropColumn('fecha'));
        }
    }
};
