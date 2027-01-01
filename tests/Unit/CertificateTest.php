<?php

declare(strict_types=1);

namespace Enlivy\Tests\Unit;

use Enlivy\Enlivy;
use Enlivy\Exception\ApiConnectionException;
use Enlivy\HttpClient\CurlClient;
use Enlivy\HttpClient\HttpRequest;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/** What the certificate settings do, against a server on this machine whose certificate no authority signed. */
#[RequiresPhpExtension('openssl')]
final class CertificateTest extends TestCase
{
    private const string REFUSED = '(errno 60)';

    /** @var resource */
    private static $server;

    private static string $port;

    private static string $directory;

    public static function setUpBeforeClass(): void
    {
        self::$directory = sys_get_temp_dir() . '/enlivy-' . bin2hex(random_bytes(8));
        mkdir(self::$directory, 0700);
        self::writeCertificate();

        self::$server = proc_open(
            [PHP_BINARY, dirname(__DIR__) . '/Mock/tls-server.php', self::$directory . '/server.pem'],
            [['file', '/dev/null', 'r'], ['pipe', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
        );
        self::$port = (string) parse_url('tcp://' . trim((string) fgets($pipes[1])), PHP_URL_PORT);
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$server);
        proc_close(self::$server);
        array_map(unlink(...), (array) glob(self::$directory . '/*'));
        rmdir(self::$directory);
    }

    protected function tearDown(): void
    {
        Enlivy::reset();
    }

    public function testACertificateNobodyVouchesForIsRefused(): void
    {
        $this->expectException(ApiConnectionException::class);
        $this->expectExceptionMessage(self::REFUSED);

        $this->send('127.0.0.1');
    }

    public function testACertificateOfTheBundleIsAccepted(): void
    {
        Enlivy::setCaBundlePath(self::$directory . '/certificate.pem');

        self::assertSame(200, $this->send('127.0.0.1'));
    }

    public function testACertificateOfAnotherHostIsRefused(): void
    {
        Enlivy::setCaBundlePath(self::$directory . '/certificate.pem');

        $this->expectException(ApiConnectionException::class);
        $this->expectExceptionMessage(self::REFUSED);

        $this->send('localhost');
    }

    public function testAnyCertificateIsAcceptedOnceTheCheckIsOff(): void
    {
        Enlivy::setVerifySslCerts(false);

        self::assertSame(200, $this->send('localhost'));
    }

    private function send(string $host): int
    {
        return (new CurlClient())->send(new HttpRequest('GET', "https://{$host}:" . self::$port . '/', timeout: 10))->statusCode;
    }

    /** For 127.0.0.1 alone, signed with its own key. */
    private static function writeCertificate(): void
    {
        $settings = self::$directory . '/openssl.cnf';
        file_put_contents($settings, "[req]\ndistinguished_name = name\n[name]\n[server]\nbasicConstraints = critical, CA:TRUE\nsubjectAltName = IP:127.0.0.1\n");
        $options = ['config' => $settings, 'x509_extensions' => 'server', 'digest_alg' => 'sha256', 'private_key_bits' => 2048];

        $key = openssl_pkey_new($options);
        $request = openssl_csr_new(['commonName' => '127.0.0.1'], $key, $options);
        openssl_x509_export(openssl_csr_sign($request, null, $key, 2, $options), $certificate);
        openssl_pkey_export($key, $privateKey, null, $options);

        file_put_contents(self::$directory . '/certificate.pem', $certificate);
        file_put_contents(self::$directory . '/server.pem', $certificate . $privateKey);
    }
}
