<?php
// Registers routes/bench.php outside the "web" group (see bench.php).
$file = 'bootstrap/app.php';
$code = file_get_contents($file);
$hook = "health: '/up',";
if (!str_contains($code, $hook)) {
    fwrite(STDERR, "bootstrap/app.php changed: '{$hook}' not found\n");
    exit(1);
}
$code = str_replace(
    $hook,
    $hook . "\n        then: fn () => \\Illuminate\\Support\\Facades\\Route::group([], base_path('routes/bench.php')),",
    $code
);
file_put_contents($file, $code);
echo "routes/bench.php registered\n";
