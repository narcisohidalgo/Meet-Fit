<?php

namespace App\Enums;

enum AvisoInscripcion
{
    case Confirmada;
    case EnEspera;
    case Promovida;
    case Retirada;
    case Cancelada;
}
