<?php

declare(strict_types=1);

namespace Enlivy\Tests\Examples;

use Enlivy\Enlivy;
use Enlivy\EnlivyClientInterface;
use Enlivy\EnlivyObject;
use Enlivy\Service\AbstractService;

/** What an example reaches outside itself: files, the web server, curl, and the framework it may be written for. */
final class StandIns
{
    private const string WEBHOOK_SECRET = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw';

    private const string WEBHOOK = '{"id":"org_wh_ev_n_xxx","event_id":"evt_xxx","event":"invoice.paid","api_version":"2026-12-30","occurred_at":"2026-12-30T10:30:00Z","organization_id":"org_xxx","installation_id":"org_ai_xxx","data":{"id":"org_inv_xxx","number":42,"formatted_number":"INV00042","type":"standard","direction":"outbound","status":"paid"}}';

    /** Classes of a framework, and the database, by the names an example gives them. */
    private const array FRAMEWORK_CLASSES = ['Controller', 'Route', 'ProcessEnlivyWebhook', 'PDO'];

    private static Recorder $recorder;

    private static int $namespaces = 0;

    /** @return string A namespace of its own for one run, where the functions below stand before PHP's */
    public static function prepare(Recorder $recorder): string
    {
        if (self::$namespaces === 0) {
            spl_autoload_register(self::load(...));
            class_alias(Framework::class, 'Illuminate\Http\Request');
        }

        self::$recorder = $recorder;
        $_GET = ['code' => 'code_xxx', 'state' => 'state_xxx'];
        $_SESSION = ['oauth_state' => 'state_xxx'];
        Enlivy::reset();
        Enlivy::configure(self::config('enlivy'));
        Enlivy::setPortalToken('xxx');

        $namespace = __NAMESPACE__ . '\Run' . ++self::$namespaces;
        $names = array_diff(get_class_methods(self::class), ['prepare', 'made', 'calling', 'reading']);
        eval("namespace {$namespace};" . implode('', array_map(
            static fn(string $name): string => "function {$name}(...\$given) { return \\" . self::class . "::{$name}(...\$given); }",
            $names,
        )));

        return $namespace;
    }

    /** @param class-string<EnlivyClientInterface> $class */
    public static function made(string $class, array $config = []): EnlivyClientInterface
    {
        return new $class(['http_client' => self::$recorder] + $config);
    }

    /** What comes before a call in an example: it notes the call, sent or refused by the SDK. */
    public static function calling(AbstractService $service, string $method): AbstractService
    {
        self::$recorder->note($service::class . "::{$method}");

        return $service;
    }

    /** What stands for a name read of an answer: it notes whether the answer holds it. */
    public static function reading(mixed $holder, string $name): string
    {
        if (is_object($holder)) {
            self::$recorder->noteRead($name, !$holder instanceof EnlivyObject || array_key_exists($name, $holder->toArray()));
        }

        return $name;
    }

    public static function file_get_contents(string $path): string
    {
        return match (true) {
            $path === 'php://input' => self::WEBHOOK,
            str_ends_with($path, '.json') => '{"type":"doc","content":[],"manifest":{"key":"links"},"documents":{}}',
            default => 'contents',
        };
    }

    public static function file_put_contents(string $path, mixed $contents): int
    {
        return strlen((string) $contents);
    }

    public static function mime_content_type(string $path): string
    {
        return 'application/pdf';
    }

    public static function getenv(string $name): string|false
    {
        return match ($name) {
            'ENLIVY_API_BASE' => false,
            'ENLIVY_WEBHOOK_SECRET', 'ENLIVY_APP_WEBHOOK_SECRET' => self::WEBHOOK_SECRET,
            default => 'xxx',
        };
    }

    /** @return array<string, string> */
    public static function getallheaders(): array
    {
        $signed = 'org_wh_ev_n_xxx.' . time() . '.' . self::WEBHOOK;
        $signature = hash_hmac('sha256', $signed, (string) base64_decode(substr(self::WEBHOOK_SECRET, 6)), true);

        return ['Webhook-Id' => 'org_wh_ev_n_xxx', 'Webhook-Timestamp' => (string) time(), 'Webhook-Signature' => 'v1,' . base64_encode($signature)];
    }

    public static function header(string $line): void {}

    public static function error_log(string $message): void {}

    public static function http_response_code(int $status): void {}

    public static function sleep(int $seconds): int
    {
        return 0;
    }

    public static function curl_init(string $url): string
    {
        return $url;
    }

    public static function curl_setopt_array(string $handle, array $options): bool
    {
        return true;
    }

    public static function curl_exec(string $handle): string
    {
        return '{"access_token":"eat_xxx","refresh_token":"ert_xxx","expires_in":3600}';
    }

    public static function curl_getinfo(string $handle, int $option): int
    {
        return 200;
    }

    public static function curl_close(string $handle): void {}

    public static function env(string $name, mixed $default = null): mixed
    {
        return self::getenv($name) ?: $default;
    }

    public static function config(string $name): mixed
    {
        return $name === 'enlivy' ? ['api_key' => '1|xxx', 'organization_id' => 'org_xxx'] : self::WEBHOOK_SECRET;
    }

    public static function abort_if(bool $isStopped, int $status, string $message = ''): void {}

    public static function dispatch(object $job): void {}

    public static function view(string $name, array $data = []): Framework
    {
        return new Framework();
    }

    public static function response(mixed $content = null): Framework
    {
        return new Framework();
    }

    /** PHP's own classes, by their name alone in the namespace of the example, and those of the framework. */
    private static function load(string $class): void
    {
        $name = (string) preg_replace('/^' . preg_quote(__NAMESPACE__, '/') . '\\\\Run\d+\\\\/', '', $class);

        match (true) {
            str_starts_with($name, 'Illuminate\\'), $name !== $class && in_array($name, self::FRAMEWORK_CLASSES, true) => class_alias(Framework::class, $class),
            $name !== $class && class_exists($name, false) => class_alias($name, $class),
            default => null,
        };
    }
}
