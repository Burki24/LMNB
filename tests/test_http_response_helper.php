<?php

declare(strict_types=1);

use Burki24\SymconModuleHelper\HttpResponseHelper;

require_once __DIR__ . '/../libs/helper/HttpResponseHelper.php';

final class HttpResponseHelperProbe
{
    use HttpResponseHelper;

    /**
     * SendText
     *
     * Sends a plain-text response through the protected helper API.
     *
     * Exposes the helper method only for this isolated regression test.
     *
     * @param int    $statusCode HTTP status code to send.
     * @param string $message    Plain-text response body.
     *
     * @return void No return value.
     */
    public function SendText(int $statusCode, string $message): void
    {
        $this->SendPlainTextResponse($statusCode, $message);
    }
}

$probe = new HttpResponseHelperProbe();

ob_start();
$probe->SendText(418, 'LMNB HTTP response');
$output = ob_get_clean();

if ($output !== 'LMNB HTTP response') {
    throw new RuntimeException('Plain-text response body was not emitted correctly.');
}

if (http_response_code() !== 418) {
    throw new RuntimeException('HTTP response status was not set correctly.');
}

$source = file_get_contents(__DIR__ . '/../libs/helper/HttpResponseHelper.php');
if (!is_string($source)) {
    throw new RuntimeException('HttpResponseHelper source could not be read.');
}

foreach ([
    "header('Content-Type: text/plain; charset=utf-8');",
    "header('Cache-Control: no-store, max-age=0');",
    "header('X-Content-Type-Options: nosniff');",
] as $marker) {
    if (!str_contains($source, $marker)) {
        throw new RuntimeException('Missing secure HTTP response header: ' . $marker);
    }
}

http_response_code(200);

echo "HttpResponseHelper regression test passed.\n";
