<?php

declare(strict_types=1);

namespace Enlivy\Util;

/**
 * @internal
 */
final class FileName
{
    private const string PARAMETER = '/;\s*([^\s=;"]+)\s*=\s*("(?:[^"\\\\]|\\\\.)*"|[^;]*)/s';

    /**
     * The file name a `Content-Disposition` header states (RFC 6266), `filename*` before `filename`; null for none.
     */
    public static function fromDisposition(string $disposition): ?string
    {
        preg_match_all(self::PARAMETER, $disposition, $matches, PREG_SET_ORDER);
        $stated = [];

        foreach ($matches as [, $name, $value]) {
            $stated[strtolower($name)] ??= trim($value);
        }

        return self::safe(self::decoded($stated['filename*'] ?? '')) ?? self::safe(self::unquoted($stated['filename'] ?? ''));
    }

    /** The form of RFC 8187: the character set, a language and the percent-encoded text, such as `utf-8''a%20b.pdf`. */
    private static function decoded(string $value): string
    {
        if (preg_match("/^(utf-8|iso-8859-1)'[^']*'(.*)$/isD", self::unquoted($value), $parts) !== 1) {
            return '';
        }

        $text = rawurldecode($parts[2]);

        return match (true) {
            strtolower($parts[1]) !== 'utf-8' => mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1'),
            mb_check_encoding($text, 'UTF-8') => $text,
            default => '',
        };
    }

    private static function unquoted(string $value): string
    {
        if (preg_match('/^"(.*)"$/sD', $value, $parts) !== 1) {
            return $value;
        }

        return (string) preg_replace('/\\\\(.)/s', '$1', $parts[1]);
    }

    /** A caller may write the file under this name, so it names a file, never a place, and hides nothing of itself. */
    private static function safe(string $name): ?string
    {
        // A header has no character set of its own: what is not UTF-8 is read as ISO-8859-1
        $name = mb_check_encoding($name, 'UTF-8') ? $name : mb_convert_encoding($name, 'UTF-8', 'ISO-8859-1');
        $name = trim((string) preg_replace(['/[\p{Cc}\p{Cf}\x{2028}\x{2029}]/u', '~^.*[/\\\\]~s'], '', $name));

        return in_array($name, ['', '.', '..'], true) ? null : $name;
    }
}
