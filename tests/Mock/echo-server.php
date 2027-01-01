<?php

declare(strict_types=1);

/** Router of `php -S`: answers what it was asked, or what `/status/...`, `/redirect` and `/download` name. */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (preg_match('~^/status/(\d{3})$~', $path, $matches) === 1) {
    http_response_code((int) $matches[1]);
    header('X-Status: ' . $matches[1]);
    echo '<html>moved</html>';

    return;
}

if ($path === '/redirect') {
    header('Location: /elsewhere', true, 302);

    return;
}

if (str_ends_with($path, '/download')) {
    header('Content-Type: application/pdf');
    header('X-Request-Id: req_1');
    header("Content-Disposition: attachment; filename=factura.pdf; filename*=utf-8''factur%C4%83%201.pdf");
    echo "%PDF-1.7\0\xff";

    return;
}

header('Content-Type: application/json');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'headers' => array_change_key_case(getallheaders()),
    'post' => $_POST,
    'files' => array_map(static fn(array $file): mixed => $file['name'], $_FILES),
    'body' => file_get_contents('php://input'),
], JSON_THROW_ON_ERROR);
