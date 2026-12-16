<?php

declare(strict_types=1);

namespace App\Core\Catalogue;

/**
 * The order of the cases is the order of the FX chain.
 */
enum GearCategory: string
{
    case Pedal = 'pedal';
    case Amp = 'amp';
    case Cabinet = 'cabinet';
    case Studio = 'studio';
}
