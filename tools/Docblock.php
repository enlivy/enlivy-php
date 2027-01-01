<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** A docblock as its prose and its tags, each tag with the lines that go on with it. */
final class Docblock
{
    /**
     * @param list<string> $prose
     * @param list<string> $tags
     */
    private function __construct(private array $prose, private array $tags) {}

    public static function of(string $text): self
    {
        $nothing = static fn(): string => '';
        $inner = Text::replaced('~^\s*/\*\*|\*/\s*$~', $nothing, $text);
        $lines = array_map(static fn(string $line): string => rtrim(Text::replaced('~^\s*\* ?~', $nothing, $line)), explode("\n", $inner));
        $prose = [];
        $tags = [];

        foreach ($lines as $line) {
            $line = $tags === [] && $prose === [] ? ltrim($line) : $line;

            match (true) {
                preg_match('/^@[a-z]/', $line) === 1 => $tags[] = $line,
                $tags === [] => $prose[] = $line,
                default => $tags[] = array_pop($tags) . "\n{$line}",
            };
        }

        return new self(self::trimmed($prose), array_map(rtrim(...), $tags));
    }

    /** Puts a tag in the place of those the pattern finds, the parameters before every other tag. */
    public function with(string $pattern, string ...$tags): self
    {
        $kept = array_values(array_filter($this->tags, static fn(string $tag): bool => preg_match($pattern, $tag) !== 1));
        $isParameter = static fn(string $tag): bool => str_starts_with($tag, '@param');
        $rest = array_filter($kept, static fn(string $tag): bool => !$isParameter($tag));

        return new self($this->prose, [...array_filter($kept, $isParameter), ...$tags, ...$rest]);
    }

    /** Puts tags last, in the place of those the pattern finds. */
    public function ending(string $pattern, string ...$tags): self
    {
        return new self($this->prose, [...array_values(array_filter($this->tags, static fn(string $tag): bool => preg_match($pattern, $tag) !== 1)), ...$tags]);
    }

    public function isEmpty(): bool
    {
        return $this->prose === [] && $this->tags === [];
    }

    public function text(string $indent): string
    {
        $isOneTag = $this->prose === [] && count($this->tags) === 1;

        if ($isOneTag && !str_contains($this->tags[0], "\n")) {
            return "{$indent}/** {$this->tags[0]} */\n";
        }

        $between = $this->prose !== [] && $this->tags !== [] ? [''] : [];
        $lines = explode("\n", implode("\n", [...$this->prose, ...$between, ...$this->tags]));

        return "{$indent}/**\n" . implode('', array_map(static fn(string $line): string => rtrim("{$indent} * {$line}") . "\n", $lines)) . "{$indent} */\n";
    }

    /**
     * @param list<string> $lines
     * @return list<string>
     */
    private static function trimmed(array $lines): array
    {
        $text = trim(implode("\n", $lines), "\n");

        if (trim($text) === '') {
            return [];
        }

        return explode("\n", $text);
    }
}
