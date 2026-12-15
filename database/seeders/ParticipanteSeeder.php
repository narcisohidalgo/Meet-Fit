<?php

namespace Database\Seeders;

use App\Models\Participante;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ParticipanteSeeder extends Seeder
{
    public function run(): void
    {
        $pares = DB::table('actdemandada')
            ->crossJoin('users')
            ->whereNull('actdemandada.aforo')
            ->select('actdemandada.id as id_actdemandada', 'users.id as id_users')
            ->inRandomOrder()
            ->limit(20)
            ->get();

        foreach ($pares as $par) {
            Participante::firstOrCreate((array) $par);
        }
    }
}
