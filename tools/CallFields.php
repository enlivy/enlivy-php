<?php

declare(strict_types=1);

namespace Enlivy\Tools;

/** The fields a service method takes: those of the operation it calls, and those the library reads itself. */
final readonly class CallFields
{
    private const array PAGING = [
        'limit' => ['type' => 'integer'],
        'page' => ['type' => 'integer'],
        'order_by' => ['type' => 'string'],
        'order' => ['type' => 'string', 'enum' => ['asc', 'desc']],
    ];

    private const int MOST_INCLUDES = 15;

    /** @param array<string, array{query?: array<string, array<string, mixed>>, body?: array<string, array<string, mixed>>}> $operations */
    public function __construct(private array $operations) {}

    /** @return array<string, array<string, mixed>> The required ones first, and the paging last */
    public function of(ServiceCall $call): array
    {
        $operation = $this->operations[$call->operation ?? ''] ?? [];
        $query = $operation['query'] ?? [];
        $fields = $query + ($operation['body'] ?? []);
        $paging = $call->isList() ? $this->paging($query) : [];

        $takesIncludes = isset($fields['include']) || ($call->includes() !== null && $call->answersItsRecord());
        $own = array_filter([
            'include' => $takesIncludes ? $this->include($call, $fields['include']['items']['enum'] ?? []) : null,
            'organization_id' => $call->takesOrganization ? ['type' => 'string', 'nullable' => true] : null,
        ]);
        $rest = array_diff_key($fields, $paging, ['include' => 1]);
        $required = array_filter($rest, Shape::isRequired(...));
        $mostlyRequired = array_filter($rest, FieldNotes::isMostlyRequired(...));

        return $required + $mostlyRequired + $rest + $paging + $own;
    }

    /**
     * @param array<string, array<string, mixed>> $query
     * @return array<string, array<string, mixed>> Every list that is sorted is also paged and takes the column to sort by
     */
    private function paging(array $query): array
    {
        if (isset($query['order'])) {
            return self::PAGING;
        }

        return array_intersect_key(self::PAGING, $query);
    }

    /**
     * @param list<string> $names
     * @return array<string, mixed>|null
     */
    private function include(ServiceCall $call, array $names): ?array
    {
        $constant = $call->includes() ?? $this->sameIncludes($call, $names);
        $type = match (true) {
            $constant !== null => "value-of<self::{$constant}>",
            count($names) > self::MOST_INCLUDES => 'string',
            default => implode('|', array_map(static fn(string $name): string => "'{$name}'", $names)),
        };

        if ($type === '') {
            return null;
        }

        return ['type' => 'include', 'names' => "string|array<{$type}>"];
    }

    /** @param list<string> $names */
    private function sameIncludes(ServiceCall $call, array $names): ?string
    {
        $constant = $call->service::class . '::AVAILABLE_INCLUDES';
        $held = defined($constant) ? constant($constant) : [];
        sort($names);
        sort($held);

        if ($names === [] || $names !== $held) {
            return null;
        }

        return 'AVAILABLE_INCLUDES';
    }
}
