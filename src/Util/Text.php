<?php

declare(strict_types=1);

namespace Enlivy\Util;

/**
 * @internal
 */
final class Text
{
    private const string BLANK = '\s\0\x{00AD}\x{034F}\x{061C}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180E}\x{200B}-\x{200F}\x{2060}-\x{2065}\x{206A}-\x{206F}\x{2800}\x{3164}\x{FEFF}\x{FFA0}\x{1D159}\x{1D173}-\x{1D17A}\x{E0020}';

    /** Whether nothing is left of the text once the API trims it, which takes invisible characters away too. */
    public static function isBlank(#[\SensitiveParameter] string $text): bool
    {
        return trim($text) === '' || preg_match('~^[' . self::BLANK . ']+$~Du', $text) === 1;
    }
}
