<?php

namespace App\Helpers;

class ColorHelper
{
    public static function getRandomHex(): string
    {
        return '#' . substr(md5(uniqid()), 0, 6);
    }
}
