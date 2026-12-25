
<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__ . '/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__ . '/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';

$request = Request::capture();
$kernel = $app->make(Kernel::class);

$response = $kernel->handle($request);

if ($request->is('auth/tiktok/redirect') && $request->query('diag')) {
    $headersSentFile = null;
    $headersSentLine = null;
    $headersAlreadySent = headers_sent($headersSentFile, $headersSentLine);

    $app->make('log')->info('TikTok OAuth - diagnóstico imediatamente antes do send', [
        'diag' => $request->query('diag'),
        'response_class' => get_class($response),
        'response_status' => $response->getStatusCode(),
        'location_present' => $response->headers->has('Location'),
        'response_cookie_count' => count($response->headers->getCookies()),
        'headers_already_sent' => $headersAlreadySent,
        'headers_sent_file' => $headersSentFile,
        'headers_sent_line' => $headersSentLine,
        'php_headers_list' => headers_list(),
        'output_buffer_level' => ob_get_level(),
        'output_buffer_length' => ob_get_length(),
    ]);
}

$response->send();

$kernel->terminate($request, $response);
