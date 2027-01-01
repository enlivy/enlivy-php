<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\ApiResponse;
use Enlivy\EnlivyClient;
use Enlivy\EnlivyObject;
use Enlivy\Exception\InvalidArgumentException;
use Enlivy\Tests\Mock\MockHttpClient;
use PHPUnit\Framework\TestCase;

final class EnlivyObjectTest extends TestCase
{
    public function testConstructFromArray(): void
    {
        $obj = EnlivyObject::constructFrom([
            'id' => 'org_pros_xxx',
            'name' => 'Test Prospect',
            'email' => 'test@example.com',
        ]);

        $this->assertSame('org_pros_xxx', $obj->id);
        $this->assertSame('Test Prospect', $obj->name);
        $this->assertSame('test@example.com', $obj->email);
    }

    public function testNestedObjectsAreConvertedToEnlivyObjects(): void
    {
        $obj = EnlivyObject::constructFrom([
            'id' => 'org_pros_xxx',
            'contact' => [
                'name' => 'John Doe',
                'phone' => '+1234567890',
            ],
        ]);

        $this->assertInstanceOf(EnlivyObject::class, $obj->contact);
        $this->assertSame('John Doe', $obj->contact->name);
        $this->assertSame('+1234567890', $obj->contact->phone);
    }

    public function testArraysOfObjectsAreConvertedToEnlivyObjects(): void
    {
        $obj = EnlivyObject::constructFrom([
            'id' => 'org_inv_xxx',
            'line_items' => [
                ['id' => 'line_1', 'description' => 'Item 1'],
                ['id' => 'line_2', 'description' => 'Item 2'],
            ],
        ]);

        $this->assertIsArray($obj->line_items);
        $this->assertCount(2, $obj->line_items);
        $this->assertInstanceOf(EnlivyObject::class, $obj->line_items[0]);
        $this->assertSame('line_1', $obj->line_items[0]->id);
    }

    public function testARecordKeptByAnEarlierReleaseIsReadWithoutANotice(): void
    {
        $said = [];
        set_error_handler(static function (int $level, string $message) use (&$said): bool {
            $said[] = $message;

            return true;
        });
        $callback = ini_set('unserialize_callback_func', self::class . '::refuseAMissingClass');

        try {
            $kept = 'O:19:"Enlivy\EnlivyObject":3:{s:9:"' . "\0*\0" . 'values";a:1:{s:2:"id";s:4:"test";}s:16:"' . "\0*\0" . 'unsavedValues";O:15:"Enlivy\Util\Set":1:{s:22:"' . "\0Enlivy\Util\Set\0" . 'items";a:1:{s:2:"id";b:1;}}s:15:"' . "\0*\0" . 'lastResponse";N;}';
            $record = unserialize($kept);
        } finally {
            ini_set('unserialize_callback_func', (string) $callback);
            restore_error_handler();
        }

        $this->assertSame([[], 'test', null], [$said, $record->id, $record->lastResponse()]);
    }

    public static function refuseAMissingClass(string $class): never
    {
        throw new \DomainException("Class not found: {$class}");
    }

    public function testARecordKeepsItsValuesAndItsAnswerWhenSerialized(): void
    {
        $record = EnlivyObject::constructFrom(['id' => 'test', 'sender' => ['id' => 'a']]);
        $record->name = 'New';
        $record->setLastResponse(ApiResponse::fromRaw(201, [], '{}'));

        $restored = unserialize(serialize($record));

        $this->assertSame([['id' => 'test', 'sender' => ['id' => 'a'], 'name' => 'New'], 201], [$restored->toArray(), $restored->lastResponse()?->statusCode]);
    }

    public function testArrayAccessWorks(): void
    {
        $obj = EnlivyObject::constructFrom(['id' => 'test', 'name' => 'Test']);

        $this->assertSame('test', $obj['id']);
        $this->assertSame('Test', $obj['name']);
        $this->assertTrue(isset($obj['id']));
        $this->assertFalse(isset($obj['nonexistent']));

        $obj['description'] = 'New description';
        $this->assertSame('New description', $obj['description']);

        unset($obj['description']);
        $this->assertNull($obj['description']);
    }

    public function testToArrayRecursivelyConvertsObjects(): void
    {
        $obj = EnlivyObject::constructFrom([
            'id' => 'test',
            'nested' => [
                'key' => 'value',
            ],
        ]);

        $array = $obj->toArray();

        $this->assertIsArray($array);
        $this->assertSame('test', $array['id']);
        $this->assertIsArray($array['nested']);
        $this->assertSame('value', $array['nested']['key']);
    }

    public function testJsonSerialize(): void
    {
        $obj = EnlivyObject::constructFrom([
            'id' => 'test',
            'name' => 'Test',
        ]);

        $json = json_encode($obj);

        $this->assertSame('{"id":"test","name":"Test"}', $json);
    }

    public function testNullPropertyAccessReturnsNull(): void
    {
        $obj = EnlivyObject::constructFrom(['id' => 'test']);

        $this->assertNull($obj->nonexistent);
    }

    public function testIsDeletedReflectsDeletedAt(): void
    {
        $active = EnlivyObject::constructFrom([
            'id' => 'org_inv_1',
            'object' => 'invoice',
            'deleted_at' => null,
        ]);
        $deleted = EnlivyObject::constructFrom([
            'id' => 'org_inv_2',
            'object' => 'invoice',
            'deleted_at' => '2026-07-19T00:00:00Z',
        ]);

        $this->assertInstanceOf(\Enlivy\Organization\Invoice::class, $active);
        $this->assertFalse($active->isDeleted());
        $this->assertTrue($deleted->isDeleted());
    }

    public function testAMapKeyedByFieldNamesMayHoldAnIdAndAnObjectOfItsOwn(): void
    {
        $resource = EnlivyObject::constructFrom([
            'fields' => ['id' => ['type' => 'string'], 'object' => ['type' => 'string']],
            'flags' => ['object' => true],
        ]);

        $this->assertSame('string', $resource->fields->id->type);
        $this->assertSame('string', $resource->fields->object->type);
        $this->assertTrue($resource->flags->object);
    }

    public function testAMapIsLoopedOverAndCounted(): void
    {
        $product = EnlivyObject::constructFrom(['name_lang_map' => ['en' => 'Hosting', 'ro' => 'Găzduire'], 'price_map' => []]);

        $this->assertSame(['en' => 'Hosting', 'ro' => 'Găzduire'], iterator_to_array($product->name_lang_map));
        $this->assertCount(2, $product->name_lang_map);
        $this->assertSame([], $product->price_map);
        $this->assertCount(2, $product);
    }

    public function testARecordIsSentAndWrittenAsItWasBeforeItCouldBeLoopedOver(): void
    {
        $record = EnlivyObject::constructFrom(['id' => 'org_user_1', 'name_lang_map' => ['en' => 'A'], 'tags' => []]);
        $http = new MockHttpClient();
        $client = new EnlivyClient(['api_key' => '1|a', 'organization_id' => 'org_1', 'http_client' => $http]);
        $json = '{"id":"org_user_1","name_lang_map":{"en":"A"},"tags":[]}';

        $this->assertSame($json, json_encode($record));
        $client->products->create(['metadata' => $record]);
        $this->assertSame('{"metadata":' . $json . '}', $http->getLastRequest()['request']->body);

        $upload = ['note_lang_map' => $record->name_lang_map, 'file' => new \CURLStringFile('a', 'a.pdf')];
        $client->invoices->create($upload);
        $this->assertSame('A', $http->getLastRequest()['request']->multipart['note_lang_map[en]']);
    }

    public function testARecordIsNoFilter(): void
    {
        $http = new MockHttpClient();
        $client = new EnlivyClient(['api_key' => '1|a', 'organization_id' => 'org_1', 'http_client' => $http]);

        foreach (['organization_receiver_user_id', 'ids', 'include'] as $filter) {
            try {
                $client->invoices->list([$filter => EnlivyObject::constructFrom(['id' => 'org_user_1', 'email' => 'a@example.com'])]);
                $this->fail("{$filter} was sent.");
            } catch (InvalidArgumentException $e) {
                $this->assertSame("\"{$filter}\" holds a value of type Enlivy\EnlivyObject, which cannot be sent in a query. Pass a string, a number, a boolean or an array of them.", $e->getMessage());
            }
        }

        $this->assertSame(0, $http->getRequestCount());
    }
}
