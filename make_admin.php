<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/src/lib.php';
echo run('UPDATE users SET admin=1 WHERE email=?',[strtolower($argv[1] ?? '')])->rowCount() ? "Done\n" : "No such user. Sign up first.\n";
