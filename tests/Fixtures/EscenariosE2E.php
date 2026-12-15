<?php

namespace Tests\Fixtures;

use App\Models\Actividad;
use App\Models\Demandada;
use App\Models\Lugar;
use App\Models\Municipio;
use App\Models\Provincia;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class EscenariosE2E extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing') || DB::getDriverName() !== 'mysql' || DB::getDatabaseName() !== 'meetfit_test_suite') {
            throw new RuntimeException('Los escenarios E2E requieren la base MySQL aislada de la suite.');
        }

        $organizador = $this->cuenta('organiza', 'Organiza pruebas');
        $this->cuenta('reserva', 'Reserva pruebas');
        $this->cuenta('espera', 'Espera pruebas');
        $this->cuenta('recuperacion', 'Recuperación de prueba');

        $provincia = Provincia::firstOrCreate(['nombre' => 'Provincia E2E']);
        $municipio = Municipio::firstOrCreate(['cp' => '99001'], ['nombre' => 'Municipio E2E', 'id_provincia' => $provincia->id]);
        $lugar = Lugar::firstOrCreate(['nombre' => 'Pista E2E', 'id_municipio' => $municipio->id], [
            'latitud' => '37.89', 'longitud' => '-4.77', 'tipo' => 'Pista',
        ]);
        $deporte = Actividad::firstOrCreate(['nombre' => 'Entrenamiento E2E'], ['tipo' => 'Equipo']);
        $organizador->demandadas()->firstOrCreate(
            ['id_actividad' => $deporte->id, 'id_lugar' => $lugar->id, 'dia' => '2030-06-15'],
            ['hora' => '18:00', 'aforo' => Demandada::AFORO_INICIAL],
        );
    }

    private function cuenta(string $alias, string $nombre): User
    {
        return User::firstOrCreate(['email' => $alias.'@meetfit.test'], [
            'name' => $nombre,
            'password' => Hash::make('frase ficticia para pruebas Docker'),
        ]);
    }
}
