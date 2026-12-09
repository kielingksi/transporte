<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo Schema::hasColumn('transportadora_cotacao', 'volume')
    ? "volume exists: YES\n"
    : "volume exists: NO\n";
