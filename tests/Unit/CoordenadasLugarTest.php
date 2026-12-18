<?php

namespace Tests\Unit;

use App\Models\Lugar;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Lugar::class)]
class CoordenadasLugarTest extends TestCase
{
    #[DataProvider('coordenadas')]
    public function test_valida_los_limites_del_mapa(string|float|null $latitud, string|float|null $longitud, ?array $esperadas): void
    {
        $lugar = new Lugar(['latitud' => $latitud, 'longitud' => $longitud]);

        $this->assertSame($esperadas, $lugar->coordenadasMapa());
    }

    public static function coordenadas(): array
    {
        return [
            'origen válido' => ['0', '0', ['lat' => 0.0, 'lng' => 0.0]],
            'límite norte y este' => ['85.05112878', '180', ['lat' => 85.05112878, 'lng' => 180.0]],
            'límite sur y oeste' => ['-85.05112878', '-180', ['lat' => -85.05112878, 'lng' => -180.0]],
            'fuera del rango Mercator' => ['85.05112879', '10', null],
            'longitud fuera del rango' => ['40', '-180.01', null],
            'sin latitud' => [null, '10', null],
            'separador decimal no numérico' => ['37,89', '-4.77', null],
            'desbordamiento numérico' => ['1e999', '10', null],
        ];
    }
}
