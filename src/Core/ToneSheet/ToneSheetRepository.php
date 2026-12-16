<?php

declare(strict_types=1);

namespace App\Core\ToneSheet;

interface ToneSheetRepository
{
    public function find(string $songId): ?ToneSheet;
}
