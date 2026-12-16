<?php

declare(strict_types=1);

namespace App\Core\ToneSheet;

final readonly class Song
{
    public function __construct(
        public string $id,
        public string $artist,
        public string $title,
    ) {
    }
}
