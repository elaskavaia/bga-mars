<?php

declare(strict_types=1);

/** The whole game in memory: options, scores, stats and globals are kept here instead of the BGA database. */
class GameWrapper extends GameUT implements HarnessGameInterface {
    /** The state for all players was entered and is not over yet */
    public bool $isMultiplayerEntered = false;
    /** What play.php prints at the end */
    public array $report = [];
    private array $gameStateValues = [];
    private array $scores = [];
    private array $stats = [];

    public function getGameName(): string {
        return parent::getGameName();
    }

    public function getAllDatas(): array {
        return parent::getAllDatas();
    }

    /** @param array $options values by option variable without the var_ prefix, i.e. ["prelude" => 1] */
    public function setupForTest(int $numPlayers, array $options = [], int $seed = 1): void {
        mt_srand($seed);
        $this->tokens->fromJson([]);
        $this->machine->fromJson([]);
        $this->gameStateValues = $this->scores = $this->stats = [];
        $this->gamestate->jumpToState(1); // gameSetup
        include "gameinfos.inc.php";
        $this->_setPlayerBasicInfoFromColors(array_slice($gameinfos["player_colors"], 0, $numPlayers));
        $playerIds = array_keys($this->loadPlayersBasicInfos());
        $current = (int) $this->getCurrentPlayerId();
        $this->_setCurrentPlayerId(in_array($current, $playerIds) ? $current : $playerIds[0]);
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

    /** Default harness scenario (plays/setup.json), paused on the first decision */
    public function debug_setup(int $players = 2, array $options = [], int $seed = 1): void {
        $this->setupForTest($players, $options, $seed);
    }

    /** Mark a seat as quit, the way BGA flags a player before calling the zombie hook. */
    function _setPlayerZombie(int $playerId): void {
        $this->players[$playerId]["player_zombie"] = 1;
    }

    function getPrivateStateId(int $playerId): int {
        // it stays set when the game leaves the state for all players in another way than usual, i.e. with debug_op
        return $this->gamestate->isMultiactiveState() ? $this->gamestate->getPrivateState($playerId)["id"] ?? 0 : 0;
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

    public function saveDbState(): array {
        $playerIds = array_keys($this->loadPlayersBasicInfos());
        return [
            "tokens" => $this->tokens->toJson(),
            "machine" => $this->machine->toJson(),
            "globals" => $this->gameStateValues,
            "scores" => $this->scores,
            "stats" => $this->stats,
            "options" => $this->gamestate->table_globals,
            "players" => $this->loadPlayersBasicInfos(),
            "gamestate" => [
                "state_id" => $this->gamestate->getCurrentMainStateId(),
                "active_player" => (int) $this->gamestate->getActivePlayerId(),
                "multiactive" => array_values(array_filter($playerIds, $this->gamestate->isPlayerActive(...))),
                "private" => array_filter(array_combine($playerIds, array_map($this->getPrivateStateId(...), $playerIds))),
                "entered" => $this->isMultiplayerEntered,
            ],
        ];
    }

    public function loadDbState(array $db): void {
        $this->_setPlayerBasicInfo($db["players"]);
        $this->gameStateValues = $db["globals"];
        $this->scores = $db["scores"];
        $this->stats = $db["stats"];
        $this->gamestate->table_globals = $db["options"];
        $this->tokens->fromJson($db["tokens"]);
        $this->machine->fromJson($db["machine"]);
        ["gamestate" => $gamestate, "players" => $players] = $db;
        $this->gamestate->changeActivePlayer($gamestate["active_player"]);
        $this->gamestate->jumpToState($gamestate["state_id"]);
        foreach (array_keys($players) as $id) {
            isset($gamestate["private"][$id])
                ? $this->gamestate->setPrivateState($id, $gamestate["private"][$id])
                : $this->gamestate->unsetPrivateState($id);
        }
        if ($gamestate["multiactive"] && $this->gamestate->isMultiactiveState()) {
            $this->gamestate->setPlayersMultiactive($gamestate["multiactive"], "next", true);
        }
        $this->isMultiplayerEntered = $gamestate["entered"];
        $this->clearCaches();
    }

    /** The game copies tables with SQL here, MarsDriver::undo stands in for it */
    function doUndoSavePoint(): void {
        $this->setUndoSavepoint(false);
    }

    /** What a new request starts with: nothing cached */
    function clearCaches(): void {
        $this->map = null;
        $this->eventListners = null;
        $this->adjustedMaterial(true);
        $this->initTable(); // BGA calls it before every request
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
