<?php

declare(strict_types=1);

namespace Enlivy\Util;

use Enlivy\Exception\InvalidArgumentException;

/**
 * What a body can carry. An object that gives its content once is read here once, and what it gave is what is sent.
 *
 * @internal
 */
final class Upload
{
    /** As deep as `json_encode()` goes, so what a body could hold before it still can. */
    private const int DEEPEST = 512;

    /** @var \SplObjectStorage<object, mixed> What each object gave when it was read */
    private \SplObjectStorage $given;

    /** @var \SplObjectStorage<object, mixed> The content of each object that also writes itself as text */
    private \SplObjectStorage $contentOfTexts;

    private function __construct()
    {
        $this->given = new \SplObjectStorage();
        $this->contentOfTexts = new \SplObjectStorage();
    }

    /**
     * The body as it is sent, and whether it holds a file.
     *
     * @param array<int|string, mixed> $params
     * @return array{array<int|string, mixed>, bool}
     *
     * @throws InvalidArgumentException When it holds an SplFileInfo, which names a file and is sent as none, or holds itself
     */
    public static function opened(#[\SensitiveParameter] array $params): array
    {
        $upload = new self();
        [$fields, $holdsFile] = $upload->open($params, true);

        if ($holdsFile) {
            return [$upload->texts($fields), true];
        }

        return [$upload->open($params, false)[0], false];
    }

    public static function isFile(#[\SensitiveParameter] mixed $value): bool
    {
        return $value instanceof \CURLFile || $value instanceof \CURLStringFile;
    }

    /**
     * Beside a file a collection is its items. In JSON one that can be read again is left as it is, since JSON writes
     * what its class shows.
     *
     * @return array{mixed, bool}
     */
    private function open(#[\SensitiveParameter] mixed $value, bool $isUpload, string $name = '', int $depth = 0): array
    {
        if ($value instanceof \SplFileInfo) {
            throw new InvalidArgumentException(
                "\"{$name}\" holds a value of type " . get_debug_type($value) . ', which is not sent as a file. Pass a CURLFile: new \CURLFile($path, $mimeType, $originalName).',
            );
        }

        if (self::isFile($value)) {
            return [$value, true];
        }

        if (!is_array($value) && !is_object($value)) {
            return [$value, false];
        }

        if ($depth > self::DEEPEST) {
            throw new InvalidArgumentException(
                '"' . strtok($name, '[') . '" holds itself, or a value more than ' . self::DEEPEST . ' levels deep, which cannot be sent.',
            );
        }

        if ($value instanceof \JsonSerializable) {
            [$json, $holdsFile] = $this->open($this->jsonOf($value), $isUpload, $name, $depth + 1);

            return [$isUpload && !$holdsFile ? $this->textOr($value, $json) : $json, $holdsFile];
        }

        $isReadHere = $value instanceof \Traversable && ($isUpload || $this->isGivenOnce($value, $name));

        $items = match (true) {
            is_array($value) => $value,
            $isReadHere => $this->itemsOf($value, $name),
            default => self::properties($value),
        };

        $opened = [];
        $holdsFile = false;

        foreach ($items as $key => $item) {
            [$opened[$key], $isHeldHere] = $this->open($item, $isUpload, $name === '' ? (string) $key : "{$name}[{$key}]", $depth + 1);
            $holdsFile = $holdsFile || $isHeldHere;
        }

        return [
            match (true) {
                // The caller's own array when nothing in it was opened: a copy of a large body costs several times its size
                is_array($value) => $opened === $items ? $value : $opened,
                $isReadHere => $isUpload && !$holdsFile ? $this->textOr($value, $opened) : $opened,
                // Beside a file it is left as it is, to be refused by the name of its field
                $isUpload, $opened === $items => $value,
                default => (object) $opened,
            },
            $holdsFile,
        ];
    }

    /** Whether it is a text is asked only once the body is known to hold a file: JSON never writes an object as its text. */
    private function textOr(#[\SensitiveParameter] object $value, #[\SensitiveParameter] mixed $content): mixed
    {
        if (!$value instanceof \Stringable) {
            return $content;
        }

        $this->contentOfTexts[$value] = $content;

        return $value;
    }

    /**
     * @param array<int|string, mixed> $fields
     * @return array<int|string, mixed>
     */
    private function texts(#[\SensitiveParameter] array $fields): array
    {
        $texts = [];

        foreach ($fields as $key => $value) {
            if ($value instanceof \Stringable) {
                $content = $this->contentOfTexts[$value] ?? null;
                $isSpent = $value instanceof \Traversable && $content !== [] && !self::beginsAgain($value);
                $value = $isSpent ? $content : (string) $value;
            }

            $texts[$key] = is_array($value) ? $this->texts($value) : $value;
        }

        return $texts;
    }

    private function jsonOf(#[\SensitiveParameter] \JsonSerializable $value): mixed
    {
        if (!isset($this->given[$value])) {
            $json = $value->jsonSerialize();
            $this->given[$value] = $json === $value ? (object) self::properties($value) : $json;
        }

        return $this->given[$value];
    }

    /**
     * @param \Traversable<mixed, mixed> $value
     * @return array<int|string, mixed>
     */
    private function itemsOf(#[\SensitiveParameter] \Traversable $value, string $name): array
    {
        if (!isset($this->given[$value])) {
            $this->given[$value] = Query::items($value, $name);
        }

        return $this->given[$value];
    }

    /** @param \Traversable<mixed, mixed> $value */
    private function isGivenOnce(#[\SensitiveParameter] \Traversable $value, string $name): bool
    {
        return $value instanceof \Generator || ($this->itemsOf($value, $name) !== [] && !self::beginsAgain($value));
    }

    /** @param \Traversable<mixed, mixed> $value */
    private static function beginsAgain(#[\SensitiveParameter] \Traversable $value): bool
    {
        try {
            foreach ($value as $_) {
                return true;
            }
        } catch (\Throwable) {
            // It says so by throwing
        }

        return false;
    }

    /** @return array<int|string, mixed> What JSON writes of the object */
    private static function properties(#[\SensitiveParameter] object $value): array
    {
        if ($value instanceof \ArrayObject || $value instanceof \ArrayIterator) {
            return $value->getArrayCopy();
        }

        return get_object_vars($value);
    }
}
