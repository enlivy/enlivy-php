<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** Writes the fields of every service method in its docblock, and a shape that several methods take once, on the class. */
final class FieldsWriter
{
    private readonly AllowedValues $values;

    private readonly CallFields $fields;

    /** @var list<ServiceCall> */
    private readonly array $calls;

    /** @param array<string, array<string, mixed>> $operations */
    public function __construct(array $operations)
    {
        $this->values = new AllowedValues();
        $this->fields = new CallFields($operations);
        $this->calls = array_values(array_filter(
            (new CallRecorder(array_keys($operations)))->calls(),
            static fn(ServiceCall $call): bool => $call->parameter !== null,
        ));
    }

    /** @return list<ServiceCall> Every call that takes fields */
    public function calls(): array
    {
        return $this->calls;
    }

    /** @return array<string, array<string, mixed>> */
    public function fields(ServiceCall $call): array
    {
        return $this->fields->of($call);
    }

    /** @return array<string, string> What each file would hold, for those whose docblocks state something else now */
    public function changes(): array
    {
        $files = [];

        foreach ($this->calls as $call) {
            $isStatedByService = $call->template() !== null;
            $file = $isStatedByService ? (string) (new \ReflectionClass($call->service))->getFileName() : $call->file;
            $name = $isStatedByService ? basename($call->file, '.php') : $call->method->getName();
            $files[$file][$name] ??= new StatedFields($call, $isStatedByService, new Shape($this->values, $call->operation ?? ''));
            $files[$file][$name]->fields += $this->fields($call);
        }

        $sources = array_combine(array_keys($files), array_map(file_get_contents(...), array_keys($files)));
        $written = array_map($this->written(...), $sources, $files);

        return array_diff_assoc(array_combine(array_keys($files), $written), $sources);
    }

    /** @param array<string, StatedFields> $stated */
    private function written(string $source, array $stated): string
    {
        foreach ($stated as $name => $one) {
            $takesNone = $one->fields === [] && $one->call->operation !== null && !$one->isOnUse;
            $source = $takesNone ? $this->onMethod($source, $name, [], "array\\{[^$]*\\\${$one->call->parameter}") : $source;
        }

        $stated = array_filter($stated, static fn(StatedFields $one): bool => $one->fields !== []);
        $isShared = preg_match('/^trait /m', $source) === 1;
        $named = new NamedShapes($isShared ? [] : $stated, $source);

        foreach ($stated as $name => $one) {
            $type = $named->type($one);
            $notes = $this->notes($one);

            $source = $one->isOnUse
                ? $this->onUse($source, $name, $type . '>' . $notes)
                : $this->onMethod($source, $name, ["@param {$type} \${$one->call->parameter}{$notes}"], "[^$]*\\\${$one->call->parameter}");
        }

        if ($isShared) {
            return $source;
        }

        return $this->onClass($source, $named->tags());
    }

    private function notes(StatedFields $stated): string
    {
        $lists = array_filter([
            'What to send:' => FieldNotes::meanings($stated->fields),
            'Rows already stored:' => FieldNotes::rows($stated->fields),
            'In some cases:' => FieldNotes::cases($stated->fields),
        ]);
        $written = array_map(static fn(string $title, array $notes): string => "{$title}\n- " . implode("\n- ", $notes), array_keys($lists), $lists);

        return rtrim(' ' . implode("\n", $written));
    }

    /** @param list<string> $tags In the place of the `@param` the pattern finds */
    private function onMethod(string $source, string $name, array $tags, string $pattern): string
    {
        return $this->documented(
            $source,
            '    public (?:static )?function ' . $name . '\(',
            '    ',
            static fn(Docblock $docblock): Docblock => $docblock->with("/^@param {$pattern}\\b/", ...$tags),
        );
    }

    /** A trait that also names what it answers keeps that name, which is written by hand. */
    private function onUse(string $source, string $trait, string $type): string
    {
        return $this->documented(
            $source,
            "    use {$trait};",
            '    ',
            static function (Docblock $docblock) use ($trait, $type): Docblock {
                $answer = preg_match("/@use {$trait}<((?!\\w+Fields\\b)\\w+)[,>]/", $docblock->text(''), $stated) === 1 ? "{$stated[1]}, " : '';

                return $docblock->with("/^@use {$trait}\\b/", "@use {$trait}<{$answer}{$type}");
            },
        );
    }

    /** @param list<string> $tags */
    private function onClass(string $source, array $tags): string
    {
        return $this->documented(
            $source,
            '(?:final |abstract )*class ',
            '',
            static fn(Docblock $docblock): Docblock => $docblock->with('/^@phpstan-type /', ...$tags),
        );
    }

    /** @param \Closure(Docblock): Docblock $change */
    private function documented(string $source, string $subject, string $indent, \Closure $change): string
    {
        return Text::replaced(
            "~^(?<docblock>{$indent}/\\*\\*(?:(?!\\*/).)*\\*/\\n)?(?<subject>{$subject})~ms",
            static function (array $found) use ($indent, $change): string {
                $docblock = $change(Docblock::of($found['docblock']));

                return ($docblock->isEmpty() ? '' : $docblock->text($indent)) . $found['subject'];
            },
            $source,
            1,
        );
    }
}
