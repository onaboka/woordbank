<?php

namespace App\Enums;

/** The user's own language. The words to learn use Language. */
enum NativeLanguage: string
{
    case Arabic = 'ar';
    case Bulgarian = 'bg';
    case Chinese = 'zh';
    case Czech = 'cs';
    case Dutch = 'nl';
    case English = 'en';
    case French = 'fr';
    case German = 'de';
    case Greek = 'el';
    case Hindi = 'hi';
    case Hungarian = 'hu';
    case Italian = 'it';
    case Japanese = 'ja';
    case Polish = 'pl';
    case Portuguese = 'pt';
    case Romanian = 'ro';
    case Russian = 'ru';
    case Spanish = 'es';
    case Turkish = 'tr';
    case Ukrainian = 'uk';

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $language) => ['value' => $language->value, 'label' => $language->name], self::cases());
    }
}
