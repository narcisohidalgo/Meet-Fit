<?php

namespace Database\Seeders;

use App\Models\ActividadLugar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActividadLugarSeeder extends Seeder
{
    public function run(): void
    {
        $pares = DB::table('actividad')
            ->crossJoin('lugar')
            ->select('actividad.id as id_actividad', 'lugar.id as id_lugar')
            ->inRandomOrder()
            ->limit(10)
            ->get();

        foreach ($pares as $par) {
            ActividadLugar::firstOrCreate((array) $par);
        }
    }
}
