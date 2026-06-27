<?php
require 'vendor/autoload.php';

use Symfony\Component\HttpFoundation\Request;

$kernel = new App\Kernel('dev', true);
$request = Request::create('/api/health', 'GET');
$response = $kernel->handle($request);
$kernel->terminate($request, $response);
echo $response->getContent();
