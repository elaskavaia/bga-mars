<?php

declare(strict_types=1);

// Usage: php8.4 tests/Harness/play.php [scenario.json] [output dir], see misc/docs/HARNESS.md
chdir(dirname(__DIR__, 2));
require_once "modules/_autoload.php";
set_error_handler(fn($level, $message, $file, $line) => throw new ErrorException($message, 0, $level, $file, $line));

$scenario = json_decode(file_get_contents($argv[1] ?? __DIR__ . "/plays/setup.json"), true, flags: JSON_THROW_ON_ERROR);
$output = $argv[2] ?? "staging";
$seed = $scenario["seed"] ?? 1;

ob_start(); // the stubs echo what BGA would log
$driver = new GameDriver(new GameWrapper());
$driver->start($scenario["players"] ?? 2, $scenario["options"] ?? [], $seed);
$start = $driver->saveState();
$playerIds = array_keys($driver->game->loadPlayersBasicInfos());
$notificationsAtStart = array_combine($playerIds, array_map(fn($id) => count($driver->getNotifications($id)), $playerIds));
$generation = $scenario["generation"] ?? 0;
$player = new RandomPlayer($driver, $seed);
$moves = $player->play(
    $scenario["moves"] ?? ($generation ? PHP_INT_MAX : 0),
    fn($driver) => $generation && $driver->game->tokens->getTokenState("tracker_gen") >= $generation
);
if ($scenario["finish"] ?? false) {
    foreach (["tracker_o", "tracker_t", "tracker_w"] as $parameter) {
        $driver->game->tokens->setTokenState($parameter, $driver->game->getRulesFor($parameter, "max"));
    }
    $driver->loadState($driver->saveState()); // undo should not bring the old parameters back
    $moves += $player->play(PHP_INT_MAX);
}
foreach ($scenario["resources"] ?? [] as $type => $count) {
    foreach ($driver->game->getPlayerColors() as $color) {
        $driver->game->setTrackerValue($color, $type, $count);
    }
}
if (isset($scenario["operation"])) {
    $driver->startOperation($driver->getAwaitedPlayerIds()[0], $scenario["operation"]);
}
ob_end_clean();

$playerId = $scenario["seat"] ?? $driver->getAwaitedPlayerIds()[0] ?? $playerIds[0];
if (!is_dir($output)) {
    mkdir($output, 0777, true);
}
ob_start();
$getPage = fn() => ["player_id" => $playerId, "prefs" => (object) ($scenario["prefs"] ?? []), "gamedatas" => $driver->getGamedatas($playerId)];
$stateName = $driver->getPlayerState($playerId)["name"];
$files = ["gamedatas" => $getPage(), "notifications" => $driver->getNotifications($playerId), "state" => $driver->saveState()];
$driver->loadState($start);
$files["start"] = $getPage() + ["notifications" => $notificationsAtStart[$playerId]];
ob_end_clean();
foreach ($files as $name => $data) {
    file_put_contents("$output/$name.json", json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
}
echo "$moves moves, state $stateName, seat $playerId -> $output\n";
foreach ($player->refused as $refusal => $count) {
    echo "refused x$count $refusal\n";
}
foreach (array_merge(...$player->softBlocks) as $block) {
    echo "SOFT BLOCK: $block\n";
}
foreach ($driver->getErrors() as $error) {
    echo "ERROR: " . (is_string($error) ? $error : json_encode($error)) . "\n";
}
exit($driver->getErrors() ? 1 : 0);
