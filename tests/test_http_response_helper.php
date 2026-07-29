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
     * Exposes the shared helper method for this isolated regression test.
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

    /**
     * SendHtmlText
     *
     * Sends a safely escaped HTML text response through the protected helper API.
     *
     * Exposes the shared helper method for this isolated regression test.
     *
     * @param int    $statusCode HTTP status code to send.
     * @param string $message    Text to escape and send as HTML.
     *
     * @return void No return value.
     */
    public function SendHtmlText(int $statusCode, string $message): void
    {
        $this->SendHtmlTextResponse($statusCode, $message);
    }
}

$probe = new HttpResponseHelperProbe();

ob_start();
$probe->SendText(418, 'OpenLMNB HTTP response');
$output = ob_get_clean();

if ($output !== 'OpenLMNB HTTP response') {
    throw new RuntimeException('Plain-text response body was not emitted correctly.');
}

if (http_response_code() !== 418) {
    throw new RuntimeException('Plain-text HTTP response status was not set correctly.');
}

$htmlMessage = '<strong title="OpenLMNB">Berlin & München\'s</strong>';
ob_start();
$probe->SendHtmlText(400, $htmlMessage);
$htmlOutput = ob_get_clean();

$expectedHtml = htmlspecialchars($htmlMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if ($htmlOutput !== $expectedHtml) {
    throw new RuntimeException('HTML text response was not escaped correctly.');
}

if (http_response_code() !== 400) {
    throw new RuntimeException('HTML HTTP response status was not set correctly.');
}

$source = file_get_contents(__DIR__ . '/../libs/helper/HttpResponseHelper.php');
if (!is_string($source)) {
    throw new RuntimeException('HttpResponseHelper source could not be read.');
}

foreach ([
    "'text/plain'",
    "'text/html'",
    "htmlspecialchars(\$message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')",
    "header('Content-Type: ' . \$contentType . '; charset=utf-8');",
    "header('Cache-Control: no-store, max-age=0');",
    "header('X-Content-Type-Options: nosniff');",
] as $marker) {
    if (!str_contains($source, $marker)) {
        throw new RuntimeException('Missing HTTP response implementation marker: ' . $marker);
    }
}

http_response_code(200);

echo "HttpResponseHelper regression test passed.\n";
