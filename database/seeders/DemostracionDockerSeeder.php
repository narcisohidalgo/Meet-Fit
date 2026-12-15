<?php

namespace Database\Seeders;

use App\Models\Actividad;
use App\Models\Demandada;
use App\Models\Lugar;
use App\Models\Municipio;
use App\Models\Participante;
use App\Models\Provincia;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemostracionDockerSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || DB::getDriverName() !== 'mysql' || DB::getDatabaseName() !== 'meetfit') {
            throw new RuntimeException('La demostración solo se inicializa en la base MySQL del entorno local.');
        }

        Cache::lock('meetfit:demostracion-docker', 60)->block(10, function (): void {
            DB::transaction(function (): void {
                foreach ([User::class, Provincia::class, Municipio::class, Lugar::class, Actividad::class, Demandada::class, Participante::class] as $modelo) {
                    if ($modelo::query()->exists()) {
                        $this->command->info('Base con datos. Se conserva el contenido existente.');

                        return;
                    }
                }

                $this->crearActividades();
            });
        });
    }

    private function crearActividades(): void
    {
        $organizador = User::create([
            'name' => 'Equipo de demostración',
            'email' => 'organiza@meetfit.test',
            'password' => Hash::make(Str::random(48)),
        ]);
        $provincia = Provincia::create(['nombre' => 'Córdoba']);
        $municipio = Municipio::create(['nombre' => 'Córdoba', 'cp' => '14001', 'id_provincia' => $provincia->id]);

        $actividades = [
            ['Fútbol 7', 'Campo del parque', '37.8874', '-4.7860', 14],
            ['Pádel', 'Pistas del barrio', '37.8981', '-4.7780', 4],
            ['Carrera en grupo', 'Circuito del río', '37.8788', '-4.7739', 12],
        ];

        foreach ($actividades as $indice => [$nombre, $sitio, $latitud, $longitud, $aforo]) {
            $deporte = Actividad::create(['nombre' => $nombre, 'tipo' => 'Recreativo']);
            $lugar = Lugar::create([
                'nombre' => $sitio,
                'latitud' => $latitud,
                'longitud' => $longitud,
                'tipo' => 'Al aire libre',
                'id_municipio' => $municipio->id,
            ]);

            $organizador->demandadas()->create([
                'dia' => now()->addDays($indice + 1)->toDateString(),
                'hora' => '18:30',
                'id_actividad' => $deporte->id,
                'id_lugar' => $lugar->id,
                'aforo' => $aforo,
            ]);
        }

        $this->command->info('Datos de demostración creados.');
    }
}
