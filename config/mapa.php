<?php

return [
    'teselas' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'atribucion' => env('MAP_ATTRIBUTION', '© OpenStreetMap contributors'),
    'licencia' => env('MAP_LICENSE_URL', 'https://www.openstreetmap.org/copyright'),
    'privacidad' => env('MAP_PRIVACY_URL', 'https://osmfoundation.org/wiki/Privacy_Policy'),
];
