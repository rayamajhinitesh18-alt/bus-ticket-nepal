<?php
/**
 * Bus seat layout definitions for dynamic seat maps.
 */

function seat_layout_definitions(): array
{
    return [
        '30_seater' => [
            'label'      => '30 Seater',
            'total_seats' => 32,
            'rows'       => [
                ['left' => ['A1', 'A2'], 'right' => ['A3', 'A4']],
                ['left' => ['B1', 'B2'], 'right' => ['B3', 'B4']],
                ['left' => ['C1', 'C2'], 'right' => ['C3', 'C4']],
                ['left' => ['D1', 'D2'], 'right' => ['D3', 'D4']],
                ['left' => ['E1', 'E2'], 'right' => ['E3', 'E4']],
                ['left' => ['F1', 'F2'], 'right' => ['F3', 'F4']],
                ['left' => ['G1', 'G2'], 'right' => ['G3', 'G4']],
                ['left' => ['H1', 'H2'], 'right' => ['H3', 'H4']],
            ],
        ],
        '42_seater' => [
            'label'      => '42 Seater',
            'total_seats' => 42,
            'rows'       => [
                ['left' => ['A1', 'A2'], 'right' => ['A3', 'A4']],
                ['left' => ['B1', 'B2'], 'right' => ['B3', 'B4']],
                ['left' => ['C1', 'C2'], 'right' => ['C3', 'C4']],
                ['left' => ['D1', 'D2'], 'right' => ['D3', 'D4']],
                ['left' => ['E1', 'E2'], 'right' => ['E3', 'E4']],
                ['left' => ['F1', 'F2'], 'right' => ['F3', 'F4']],
                ['left' => ['G1', 'G2'], 'right' => ['G3', 'G4']],
                ['left' => ['H1', 'H2'], 'right' => ['H3', 'H4']],
                ['left' => ['I1', 'I2'], 'right' => ['I3', 'I4']],
                ['left' => ['J1', 'J2'], 'right' => ['J3', 'J4']],
                ['left' => ['K1', 'K2'], 'right' => []],
            ],
        ],
        'luxury' => [
            'label'      => 'Luxury',
            'total_seats' => 24,
            'rows'       => [
                ['left' => ['A1', 'A2'], 'right' => ['A3']],
                ['left' => ['B1', 'B2'], 'right' => ['B3']],
                ['left' => ['C1', 'C2'], 'right' => ['C3']],
                ['left' => ['D1', 'D2'], 'right' => ['D3']],
                ['left' => ['E1', 'E2'], 'right' => ['E3']],
                ['left' => ['F1', 'F2'], 'right' => ['F3']],
                ['left' => ['G1', 'G2'], 'right' => ['G3']],
                ['left' => ['H1', 'H2'], 'right' => ['H3']],
            ],
        ],
    ];
}

function seat_layout_all_numbers(string $layout): array
{
    $definitions = seat_layout_definitions();
    if (!isset($definitions[$layout])) {
        $layout = '42_seater';
    }

    $numbers = [];
    foreach ($definitions[$layout]['rows'] as $row) {
        foreach (array_merge($row['left'], $row['right']) as $seat) {
            $numbers[] = $seat;
        }
    }

    return $numbers;
}

function seat_layout_is_valid(string $layout): bool
{
    return isset(seat_layout_definitions()[$layout]);
}

function seat_layout_label(string $layout): string
{
    return seat_layout_definitions()[$layout]['label'] ?? ucfirst(str_replace('_', ' ', $layout));
}
