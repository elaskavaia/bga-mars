<?php

declare(strict_types=1);

// Usage: php8.4 tests/Harness/play.php [scenario.json] [--output dir], see misc/docs/HARNESS.md
chdir(dirname(__DIR__, 2));
require_once "modules/_autoload.php";
set_error_handler(fn($level, $message, $file, $line) => throw new ErrorException($message, 0, $level, $file, $line));

$game = new GameWrapper();
$isDone = false;
register_shutdown_function(function () use (&$isDone) {
    if (!$isDone) {
        exit(1); // the driver stops with die, which counts as success
    }
});
ob_start(); // the stubs echo what BGA would log
MarsDriver::main($game, $argv, __DIR__, "staging");
ob_end_clean();
$isDone = true;
$state = $game->gamestate->states[$game->gamestate->getCurrentMainStateId()]["name"];
echo "state $state, player {$game->getCurrentPlayerId()}\n";
foreach ($game->report as $line) {
    echo "$line\n";
}
foreach ($game->_errors as $error) {
    echo "ERROR: $error\n";
}
exit($game->_errors ? 1 : 0);
