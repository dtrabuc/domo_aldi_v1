<?php
require 'vendor/autoload.php';

$kernel = new App\Kernel('dev', true);
$kernel->boot();
echo 'BOOT_OK';
