<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/migration-runner.php';
try { exit(wc_migration_main($argv)); }
catch (Throwable $error) {
    // PDO errors can contain SQL/data. Keep operator output free of connection details.
    fwrite(STDERR, $error instanceof InvalidArgumentException || $error instanceof LogicException
        ? $error->getMessage()."\n" : 'Migration failed ('.get_class($error)."). Inspect private server logs; reconcile partial changes before retry.\n");
    exit(1);
}
