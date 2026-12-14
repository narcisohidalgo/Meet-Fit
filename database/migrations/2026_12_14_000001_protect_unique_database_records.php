<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UNIQUE_KEYS = [
        ['users', ['email'], 'users_email_unique'],
        ['participante', ['id_actdemandada', 'id_users'], 'participante_actividad_usuario_unique'],
        ['act-lugar', ['id_actividad', 'id_lugar'], 'actividad_lugar_unique'],
    ];

    public function up(): void
    {
        $conflicts = [];

        foreach (self::UNIQUE_KEYS as [$table, $columns]) {
            $duplicates = DB::table($table)
                ->select($columns)
                ->groupBy($columns)
                ->havingRaw('COUNT(*) > 1');

            $count = DB::query()->fromSub($duplicates, 'duplicates')->count();

            if ($count > 0) {
                $conflicts[] = $table.' ('.$count.')';
            }
        }

        if ($conflicts !== []) {
            throw new RuntimeException('Grupos duplicados: '.implode(', ', $conflicts).'. Consulte database/README.md.');
        }

        // MySQL confirma cada DDL por separado. Un reintento conserva los índices ya creados.
        foreach (self::UNIQUE_KEYS as [$table, $columns, $index]) {
            if (!Schema::hasIndex($table, $index, 'unique')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unique($columns, $index));
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::UNIQUE_KEYS) as [$table, $columns, $index]) {
            if (!Schema::hasIndex($table, $index, 'unique')) {
                continue;
            }

            // InnoDB puede sustituir el índice implícito de la FK por el índice único compuesto.
            if (DB::getDriverName() === 'mysql' && count($columns) > 1) {
                $column = $columns[0];
                $hasForeignKeyIndex = collect(Schema::getIndexes($table))
                    ->contains(fn (array $candidate) => $candidate['name'] !== $index
                        && $candidate['columns'][0] === $column);

                if (!$hasForeignKeyIndex) {
                    $name = str_replace('-', '_', $table).'_'.$column.'_foreign';
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($column, $name));
                }
            }

            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropUnique($index));
        }
    }
};
