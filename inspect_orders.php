<?php
require __DIR__.'/vendor/autoload.php';
use Illuminate\Support\Facades\DB;
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$cols = DB::select('PRAGMA table_info(orders)');
print_r($cols);
?>