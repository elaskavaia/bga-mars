<?php

declare(strict_types=1);

/** The whole game in memory: options, scores, stats and globals are kept here instead of the BGA database. */
class GameWrapper extends GameUT {
    private array $gameStateValues = [];
    private array $scores = [];
    private array $stats = [];

    /** @param array $options values by option variable without the var_ prefix, i.e. ["prelude" => 1] */
    function setupGame(int $playersNumber = 2, array $options = [], int $seed = 1): void {
        mt_srand($seed);
        $this->tokens->fromJson([]);
        $this->machine->fromJson([]);
        $this->gameStateValues = $this->scores = $this->stats = [];
        $this->gamestate->jumpToState(1); // gameSetup
        include "gameinfos.inc.php";
        $this->_setPlayerBasicInfoFromColors(array_slice($gameinfos["player_colors"], 0, $playersNumber));
        $playerIds = array_keys($this->loadPlayersBasicInfos());
        $this->_setCurrentPlayerId($playerIds[0]);
        $this->gamestate->changeActivePlayer($playerIds[0]);
        foreach ($this->getTableOptions() as $id => $option) {
            $name = $option["\$varname"];
            $this->gamestate->table_globals[$id] = $options[$name] ?? $option["default"] ?? 0;
            $this->setGameStateValue("var_$name", (int) $this->gamestate->table_globals[$id]);
            unset($options[$name]);
        }
        if ($options) {
            throw new InvalidArgumentException("Unknown options: " . implode(", ", array_keys($options)));
        }
        $this->initTables();
        $this->gamestate->jumpToState(STATE_GAME_DISPATCH);
    }

    function getTableOptions() {
        return json_decode(file_get_contents("gameoptions.json"), true);
    }

    function getMapNumber() {
        return (int) $this->getGameStateValue("var_map");
    }

    function isColoniesVariant() {
        return $this->getGameStateValue("var_colonies") == 1;
    }

    function saveState(): array {
        return [
            "tokens" => $this->tokens->toJson(),
            "machine" => $this->machine->toJson(),
            "globals" => $this->gameStateValues,
            "scores" => $this->scores,
            "stats" => $this->stats,
            "options" => $this->gamestate->table_globals,
            "players" => $this->loadPlayersBasicInfos(),
        ];
    }

    function loadState(array $state): void {
        $this->_setPlayerBasicInfo($state["players"]);
        $this->gameStateValues = $state["globals"];
        $this->scores = $state["scores"];
        $this->stats = $state["stats"];
        $this->gamestate->table_globals = $state["options"];
        $this->tokens->fromJson($state["tokens"]);
        $this->machine->fromJson($state["machine"]);
        $this->clearCaches();
    }

    /** What a new request starts with: nothing cached */
    function clearCaches(): void {
        $this->map = null;
        $this->eventListners = null;
        $this->adjustedMaterial(true);
    }

    function setGameStateValue(string $label, int $value): void {
        $this->gameStateValues[$label] = $value;
    }

    function getGameStateValue(string $label, ?int $default = null): int|string {
        return $this->gameStateValues[$label] ?? $default ?? 0;
    }

    function incGameStateValue(string $label, int $increment): int {
        return $this->gameStateValues[$label] = $this->getGameStateValue($label) + $increment;
    }

    function dbGetScore(int $player_id) {
        return $this->scores[$player_id] ?? 0;
    }

    function dbSetScore(int $player_id, int $count) {
        $this->scores[$player_id] = $count;
    }

    function dbSetAuxScore(int $player_id, int $score) {
    }

    function setStat(int $value, string $name, ?int $player_id = null, bool $bDoNotLoop = false): void {
        $this->stats[$player_id ?? 0][$name] = $value;
    }

    function incStat(int $inc, string $name, ?int $playerId = null, bool $bDoNotLoop = false): void {
        $this->setStat($this->getStat($name, $playerId) + $inc, $name, $playerId);
    }

    function getStat(string $name, ?int $player_id = null): int {
        return $this->stats[$player_id ?? 0][$name] ?? 0;
    }
}
