<?php
function icono(string $nombre): string
{
    static $trazos = [
        'inicio' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        'expediente' => 'M3 6a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z M3 10h18',
        'directorio' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M17 4a4 4 0 0 1 0 7.6 M18 15a4 4 0 0 1 4 4v2',
        'detalle' => 'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0 M15 15l6 6 M7 10h6 M10 7v6',
        'afirmacion' => 'M14 4H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-8 M17 3l4 4-10 10-5 1 1-5z',
        'extraer' => 'M10 3l2.5 7L19 13l-6.5 2.5L10 22l-2.5-6.5L1 13l6.5-3z M19 2v6 M16 5h6',
        'mapa' => 'M3 5l6-2 6 3 6-2v15l-6 2-6-3-6 2z M9 3v15 M15 6v15',
        'plan' => 'M12 16V3 M7 8l5-5 5 5 M3 15v5h18v-5',
        'reporte' => 'M5 2h10l5 5v15H5z M14 2v6h6 M9 17v-3 M12 17v-6 M15 17v-4',
        'fuente' => 'M12 5Q7 2 2 4v15q5-2 10 1 5-3 10-1V4q-5-2-10 1v15',
        'cargo' => 'M3 7h18v14H3z M9 7V3h6v4 M3 12q9 4 18 0 M12 13v3',
        'evidencia' => 'M12 2l9 4v6q0 6-9 10Q3 18 3 12V6z M8 12l3 3 5-6',
        'flecha' => 'M4 12h16 M14 6l6 6-6 6',
        'menu' => 'M3 6h18 M3 12h18 M3 18h18',
        'datos' => 'M4 6a8 3 0 1 0 16 0 8 3 0 1 0-16 0 M4 6v12a8 3 0 0 0 16 0V6 M4 12a8 3 0 0 0 16 0',
        'capas' => 'M12 2l10 5-10 5L2 7z M2 12l10 5 10-5 M2 17l10 5 10-5',
    ];
    return '<svg class="icono" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="' . $trazos[$nombre] . '"/></svg>';
}
