<?php
/** @deprecated Use php routes/regenerate.php */
passthru(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/routes/regenerate.php'), $code);
exit($code);