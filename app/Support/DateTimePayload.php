<?php

namespace App\Support;

use Carbon\CarbonInterface;

class DateTimePayload
{
    public static function local(?CarbonInterface $dateTime): ?string
    {
        return $dateTime?->format('Y-m-d\TH:i:s');
    }
}
