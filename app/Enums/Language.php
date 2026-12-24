<?php

namespace App\Enums;

enum Language: string
{
    case English = 'en';
    case Dutch = 'nl';

    public function label(): string
    {
        return $this->name;
    }
}
