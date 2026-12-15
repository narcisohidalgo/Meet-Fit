<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'es_administrador')) {
            Schema::table('users', fn (Blueprint $table) => $table->boolean('es_administrador')->default(false));
        }

        if (! Schema::hasColumn('actdemandada', 'oculta')) {
            Schema::table('actdemandada', fn (Blueprint $table) => $table->boolean('oculta')->default(false));
        }

        if (! Schema::hasTable('moderaciones_actividad')) {
            Schema::create('moderaciones_actividad', function (Blueprint $table): void {
                $table->id();
                // Los identificadores históricos se conservan aunque se elimine una actividad.
                $table->unsignedBigInteger('administrador_id');
                $table->unsignedBigInteger('actividad_id');
                $table->boolean('oculta');
                $table->string('motivo', 40);
                $table->timestamp('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('moderaciones_actividad');

        if (Schema::hasColumn('actdemandada', 'oculta')) {
            Schema::table('actdemandada', fn (Blueprint $table) => $table->dropColumn('oculta'));
        }

        if (Schema::hasColumn('users', 'es_administrador')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('es_administrador'));
        }
    }
};
