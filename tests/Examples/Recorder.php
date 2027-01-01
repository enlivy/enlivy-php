<?php

declare(strict_types=1);

namespace Enlivy\Tests\Examples;

use Enlivy\ApiResponse;
use Enlivy\HttpClient\HttpClientInterface;
use Enlivy\HttpClient\HttpRequest;

/** Stands in for the API: keeps each request, and answers what the method that made it asks for. */
final class Recorder implements HttpClientInterface
{
    private const int MOST_REQUESTS = 200;

    private const array META = ['client_token' => 'token_xxx', 'invoice_id' => 'org_inv_xxx', 'charge_result' => ['status' => 'requires_action', 'next_action_url' => 'https://pay.example.com']];

    /** @var list<HttpRequest> */
    private array $requests = [];

    /** @var array<string, true> */
    private array $calls = [];

    /** @var array<string, true> */
    private array $reads = [];

    /** @var array<string, true> */
    private array $unknownReads = [];

    private ?int $refusal = null;

    private ?string $refused = null;

    private bool $holdsNothing = false;

    public function __construct(private readonly Answers $answers) {}

    public function send(HttpRequest $request): ApiResponse
    {
        if (count($this->requests) === self::MOST_REQUESTS) {
            throw new \LogicException('The example never stops asking.');
        }

        $this->requests[] = $request;
        $asked = array_column(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS), 'function');

        if ($this->refusal !== null && ($this->refused ??= $request->url) === $request->url) {
            // A 409 without a code is the one a caller answers by reading the record again
            $code = $this->refusal === 409 ? '' : ',"error":{"code":"refused","denied_by":"scope"}';

            return ApiResponse::fromRaw($this->refusal, [], '{"message":"Refused.","errors":{}' . $code . '}');
        }

        parse_str((string) parse_url($request->url, PHP_URL_QUERY), $query);
        $record = $this->answers->to($request);

        return match (true) {
            in_array('requestRaw', $asked, true) => ApiResponse::fromRaw(200, ['Content-Type' => 'application/pdf'], '%PDF'),
            array_intersect(['requestCollection', 'reorder'], $asked) !== [] => ApiResponse::fromRaw(200, [], json_encode(['data' => $this->holdsNothing ? [] : [$record, ['is_business_entity' => false] + $record], 'meta' => self::counts($query['include_meta'] ?? 'pagination')], JSON_THROW_ON_ERROR)),
            str_ends_with((string) parse_url($request->url, PHP_URL_PATH), '/abilities') => ApiResponse::fromRaw(200, [], '{"data":[{"id":null,"ability":"invoices.manage"}]}'),
            default => ApiResponse::fromRaw(200, [], json_encode(['data' => $record, 'meta' => self::META] + $record, JSON_THROW_ON_ERROR)),
        };
    }

    /** @return array<string, array<string, mixed>> */
    private static function counts(string $names): array
    {
        return array_fill_keys(explode(',', $names), ['total' => 1, 'unassigned' => ['overdue' => 0], 'no_team' => ['team' => 0]]);
    }

    /** The first request from now on is refused, and so is each one sent again. */
    public function refuseNext(int $status): void
    {
        $this->refusal = $status;
        $this->refused = null;
    }

    /** Every list is empty from now on, and no request is refused. */
    public function holdNothing(): void
    {
        $this->holdsNothing = true;
        $this->refusal = null;
    }

    public function note(string $call): void
    {
        $this->calls[$call] = true;
    }

    /** @return list<string> */
    public function calls(): array
    {
        return array_keys($this->calls);
    }

    /** A read of an answer: known when the answer holds the name, whatever its value. */
    public function noteRead(string $name, bool $isHeld): void
    {
        $this->reads[$name] = true;

        if (!$isHeld) {
            $this->unknownReads[$name] = true;
        }
    }

    /** @return list<string> */
    public function reads(): array
    {
        return array_map(strval(...), array_keys($this->reads));
    }

    /** @return list<string> Names read of an answer that does not hold them */
    public function unknownReads(): array
    {
        return array_map(strval(...), array_keys($this->unknownReads));
    }

    /** @return list<HttpRequest> */
    public function requests(): array
    {
        return $this->requests;
    }
}
