<?php

declare(strict_types=1);

/** Started as `php tls-server.php <file of a certificate and its key>`: prints its port, then answers `{}` over TLS. */
$context = stream_context_create(['ssl' => ['local_cert' => $argv[1]]]);
$server = stream_socket_server('tcp://127.0.0.1:0', context: $context);
echo stream_socket_get_name($server, false), "\n";

while (true) {
    $connection = @stream_socket_accept($server, 60);

    if ($connection === false) {
        exit;
    }

    stream_set_timeout($connection, 5);

    if (@stream_socket_enable_crypto($connection, true, STREAM_CRYPTO_METHOD_TLS_SERVER) === true) {
        do {
            $line = fgets($connection);
        } while (is_string($line) && trim($line) !== '');

        fwrite($connection, "HTTP/1.1 200 OK\r\nContent-Length: 2\r\nConnection: close\r\n\r\n{}");
    }

    fclose($connection);
}
