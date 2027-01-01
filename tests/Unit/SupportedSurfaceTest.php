<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SupportedSurfaceTest extends TestCase
{
    /** What the README names by its kind and not one by one. */
    private const string NAMED_BY_KIND = '/^Enlivy\\\\(Enums\\\\.+|Exception\\\\\w+|Service\\\\(\w+\\\\)*(?!Abstract)\w+Service)$/';

    /** What the SDK calls on itself, on classes a caller may use. */
    private const array INTERNAL_METHODS = [
        'ApiResource::fromAnswer',
        'ApiResponse::readAsJson',
        'BaseEnlivyClient::getRequestor',
        'Collection::refreshFromWithClass',
        'Collection::setRequestContext',
        'DownloadedFile::fromAnswer',
        'Enlivy::assertApiBase',
        'Enlivy::assertApiVersion',
        'EnlivyClientInterface::getRequestor',
        'EnlivyObject::constructFrom',
        'EnlivyObject::refreshFrom',
        'EnlivyObject::setLastResponse',
        'EnlivyPortalClient::getRequestor',
        'Exception\ApiException::factory',
        'Exception\ApiException::unexpectedAnswer',
    ];

    public function testEveryClassIsNamedAsSupportedOrMarkedInternal(): void
    {
        $readme = (string) file_get_contents(dirname(__DIR__, 2) . '/README.md');
        $supported = (string) strstr((string) strstr($readme, '## What You Can Build On'), '## Testing', true);
        self::assertNotSame('', $supported);
        $wrong = [];

        foreach (self::classes() as $class) {
            $name = substr((string) strrchr($class, '\\'), 1);
            $isSupported = preg_match(self::NAMED_BY_KIND, $class) === 1
                || is_a(get_parent_class($class) ?: '', 'Enlivy\ApiResource', true)
                || str_contains($supported, "`{$name}`");

            if ($isSupported === self::isInternal((new \ReflectionClass($class))->getDocComment())) {
                $wrong[] = $class;
            }
        }

        self::assertSame([], $wrong);
    }

    public function testWhatACallerMayUseIsInternalOnlyWhereTheSdkCallsItself(): void
    {
        $internal = [];

        foreach (self::classes() as $class) {
            $reflection = new \ReflectionClass($class);

            if (self::isInternal($reflection->getDocComment())) {
                continue;
            }

            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->class === $class && self::isInternal($method->getDocComment())) {
                    $internal[] = substr($class, strlen('Enlivy\\')) . "::{$method->getName()}";
                }
            }
        }

        sort($internal);
        self::assertSame(self::INTERNAL_METHODS, $internal);
    }

    private static function isInternal(string|false $comment): bool
    {
        return str_contains((string) $comment, '@internal');
    }

    /** @return list<class-string> */
    private static function classes(): array
    {
        $root = dirname(__DIR__, 2) . '/src/';
        $classes = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $classes[] = 'Enlivy\\' . str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen($root)));
        }

        return $classes;
    }
}
