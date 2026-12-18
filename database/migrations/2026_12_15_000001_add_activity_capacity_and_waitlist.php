<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'participante_actividad_estado_orden';

    public function up(): void
    {
        if (! Schema::hasColumn('actdemandada', 'aforo')) {
            Schema::table('actdemandada', fn (Blueprint $table) => $table->unsignedSmallInteger('aforo')->nullable());
        }

        if (! Schema::hasColumn('participante', 'estado')) {
            Schema::table('participante', fn (Blueprint $table) => $table->enum('estado', ['confirmada', 'en_espera'])->default('confirmada')
            );
        }

        if (! Schema::hasIndex('participante', self::INDEX)) {
            Schema::table('participante', fn (Blueprint $table) => $table->index(['id_actdemandada', 'estado', 'id'], self::INDEX)
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('participante', 'estado') && DB::table('participante')->where('estado', 'en_espera')->exists()) {
            throw new RuntimeException('Hay inscripciones en espera. Consulte database/README.md antes de revertir.');
        }

        if (Schema::hasIndex('participante', self::INDEX)) {
            Schema::table('participante', fn (Blueprint $table) => $table->dropIndex(self::INDEX));
        }

        if (Schema::hasColumn('participante', 'estado')) {
            Schema::table('participante', fn (Blueprint $table) => $table->dropColumn('estado'));
        }

        if (Schema::hasColumn('actdemandada', 'aforo')) {
            Schema::table('actdemandada', fn (Blueprint $table) => $table->dropColumn('aforo'));
        }
    }
};
