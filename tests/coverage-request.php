<?php

declare(strict_types=1);

// Chargé avant chaque requête du serveur de test quand la couverture est demandée (voir run.php).
xdebug_start_code_coverage(XDEBUG_CC_UNUSED | XDEBUG_CC_DEAD_CODE);

register_shutdown_function(function (): void {
    file_put_contents(getenv('COVERAGE_DIR') . '/' . uniqid('', true) . '.json', json_encode(xdebug_get_code_coverage()));
});
