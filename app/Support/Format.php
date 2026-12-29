<?php

namespace App\Support;

class Format
{
    /** 12.00 => "12", 2.50 => "2.5", 1500 => "1,500" */
    public static function quantity($value): string
    {
        $formatted = number_format((float) $value, 2);

        return rtrim(rtrim($formatted, '0'), '.');
    }
}
