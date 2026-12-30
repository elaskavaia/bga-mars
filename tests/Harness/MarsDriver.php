<?php

declare(strict_types=1);

use Bga\GameFramework\StateType;

/** What this game needs on top of the generic GameDriver: checked actions, undo, random play. */
class MarsDriver extends GameDriver {
    private array $savepoint = [];
    /** The game before the first move or as loaded, and the number of notifications each player got by then */
    private array $start = [];
    /** Notifications of failed actions, by index */
    private array $unsent = [];

    // -- Requests ------------------------------------------------------------

    function start(int $players = 2, array $options = [], int $seed = 1): void {
        $this->runStep("debug_setup", ["players" => $players, "options" => $options, "seed" => $seed]);
    }

    /** A player request, rolled back when it fails, as BGA does */
    function act(int $playerId, string $action, array $args = []): void {
        $saved = $this->saveState();
        $barriers = $this->getBarrierCount();
        $notifications = count($this->game->notify->_getNotifications());
        try {
            $this->game->_setCurrentPlayerId($playerId);
            $this->runStep("action_$action", ["args" => $args]);
        } catch (Throwable $e) {
            $this->game->loadDbState($saved);
            array_splice($this->game->barriers, $barriers);
            $this->unsent += array_slice($this->game->notify->_getNotifications(), $notifications, null, true);
            throw $e;
        }
    }

    function resolve(int $playerId, int $operationId, array $args = []): void {
        $this->act($playerId, "resolve", ["ops" => [["op" => $operationId] + $args]]);
    }

    public function runStep(string $endpoint, array $data): void {
        $barriers = $this->getBarrierCount();
        parent::runStep($endpoint, $data);
        if ($endpoint == "debug_play") {
            return; // its moves did this already, it can end where only undo helps
        }
        if (str_starts_with($endpoint, "debug_") || $this->getBarrierCount() > $barriers) {
            $this->savepoint = $this->saveState();
        }
        if ($endpoint == "debug_setup") {
            $this->markStart();
        }
    }

    public function loadDbFromJson(string $dbPath): void {
        parent::loadDbFromJson($dbPath);
        $this->markStart();
    }

    private function markStart(): void {
        $this->savepoint = $this->saveState();
        $counts = array_map(fn($id) => count($this->getNotifications($id)), $this->getPlayerIds());
        $this->start = ["state" => $this->savepoint, "notifications" => array_combine($this->getPlayerIds(), $counts)];
    }

    public function runDispatchLoop(): void {
        parent::runDispatchLoop();
        $state = $this->states[$this->game->gamestate->getCurrentMainStateId()];
        $isWaiting = $state->type === StateType::MULTIPLE_ACTIVE_PLAYER ? $this->game->isMultiplayerEntered : $state->type !== StateType::GAME;
        if (!$isWaiting) {
            throw new BgaSystemException("The game does not get to a player, it goes on from state {$state->name}");
        }
    }

    /** Back to the last action that cannot be undone, stands in for the undo of the game which needs SQL */
    function undo(): void {
        $this->game->loadDbState($this->savepoint);
    }

    function getBarrierCount(): int {
        return count($this->game->barriers);
    }

    function saveState(): array {
        return $this->game->saveDbState();
    }

    function loadState(array $state): void {
        $this->game->loadDbState($state);
        $this->savepoint = $state;
    }

    // -- Steps of a scenario ---------------------------------------------------

    /** The debug functions below are steps like those of the game, their parameters are the fields of the step */
    public function dispatchEndpoint(string $endpoint, array $data): void {
        if (str_starts_with($endpoint, "debug_") && method_exists($this, $endpoint)) {
            $this->$endpoint(...array_diff_key($data, ["endpoint" => true, "reload" => true]));
            return;
        }
        if (str_starts_with($endpoint, "action_")) {
            $this->checkAction(substr($endpoint, strlen("action_")));
            $this->game->clearCaches();
        }
        parent::dispatchEndpoint($endpoint, $data);
    }

    private function checkAction(string $action): void {
        $playerId = (int) $this->game->getCurrentPlayerId();
        $state = $this->getPlayerState($playerId);
        if (!in_array($action, $state["possibleactions"] ?? [])) {
            throw new BgaSystemException("$action is not possible in {$state["name"]}");
        }
        if (!$this->game->gamestate->isPlayerActive($playerId)) {
            throw new BgaUserException("Player $playerId is not active");
        }
    }

    /** Random moves, then the next steps and the page are for $player_id, or for the first player the game waits for */
    function debug_play(?int $moves = null, int $generation = PHP_INT_MAX, int $seed = 1, ?int $player_id = null): void {
        if ($player_id !== null && !in_array($player_id, $this->getPlayerIds())) {
            throw new InvalidArgumentException("No player $player_id, there are " . implode(", ", $this->getPlayerIds()));
        }
        $player = new RandomPlayer($this, $seed);
        $isReached = fn() => $this->game->tokens->getTokenState("tracker_gen") >= $generation;
        $count = $player->play($moves ?? PHP_INT_MAX, $isReached);
        $this->game->_setCurrentPlayerId($player_id ?? $this->getAwaitedPlayerIds()[0] ?? $this->getPlayerIds()[0]);

        $this->game->report[] = "$count random moves";
        foreach ($player->refused as $refusal => $times) {
            $this->game->report[] = "refused x$times $refusal";
        }
        foreach (array_merge(...$player->softBlocks) as $block) {
            $this->game->report[] = "SOFT BLOCK: $block";
        }
    }

    /** Sets the global parameters to the maximum and plays to the end */
    function debug_finish(int $seed = 1, ?int $player_id = null): void {
        foreach (["tracker_o", "tracker_t", "tracker_w"] as $parameter) {
            $this->game->tokens->setTokenState($parameter, $this->game->getRulesFor($parameter, "max"));
        }
        $this->loadState($this->saveState()); // undo should not bring the old parameters back
        $this->debug_play(seed: $seed, player_id: $player_id);
    }

    /** @param array $resources what every player has, by tracker type, i.e. ["u" => 5, "pu" => 1] */
    function debug_resources(array $resources): void {
        foreach ($resources as $type => $count) {
            foreach ($this->game->getPlayerColors() as $color) {
                $this->game->setTrackerValue($color, $type, $count);
            }
        }
    }

    // -- What a player gets --------------------------------------------------

    /** @return int[] */
    private function getPlayerIds(): array {
        return array_keys($this->game->loadPlayersBasicInfos());
    }

    function isOver(): bool {
        return $this->game->gamestate->getCurrentMainStateId() == STATE_END_GAME;
    }

    /** @return int[] players the game waits for */
    function getAwaitedPlayerIds(): array {
        return $this->isOver() ? [] : array_map("intval", $this->game->gamestate->getActivePlayerList());
    }

    /** Operations on top of the stack of this player, by id */
    function getOperations(int $playerId): array {
        return $this->getOperationArgs($playerId)["operations"] ?? [];
    }

    /** What the client shows: only the first operation when they are ordered */
    function getOfferedOperations(int $playerId): array {
        $args = $this->getOperationArgs($playerId);
        $operations = $args["operations"] ?? [];
        return ($args["op"] ?? "") == "," ? array_slice($operations, 0, 1, true) : $operations;
    }

    private function getOperationArgs(int $playerId): array {
        $args = $this->getPlayerState($playerId)["args"];
        return $args["_private"] ?? $args["player_operations"][$playerId] ?? [];
    }

    /** The state this player acts in: a private one during multiplayer states */
    function getPlayerState(int $playerId): array {
        return $this->describeState($this->getCurrentStateIdFor($playerId), $playerId);
    }

    /** With what the old client also needs from states.inc.php: titles and possible actions */
    private function describeState(int $stateId, int $playerId): array {
        $currentPlayerId = $this->game->_getCurrentPlayerId();
        $this->game->_setCurrentPlayerId($playerId);
        $state = $this->getGameState($stateId);
        $this->game->_setCurrentPlayerId($currentPlayerId);
        $this->privateFilter($state, $playerId);
        $state["active_player"] = (string) $state["active_player"];
        return $state + $this->game->gamestate->states[$stateId];
    }

    public function game_getAllDatas() {
        $this->game->clearCaches();
        $result = parent::game_getAllDatas();
        foreach ($this->game->loadPlayersBasicInfos() as $id => $player) {
            $score = (string) $this->game->dbGetScore($id);
            $result["players"][$id] += ["id" => (string) $id, "no" => $player["player_no"], "score" => $score];
        }
        $result["gamestate"] = $this->getMainState((int) $this->game->getCurrentPlayerId());
        $result["notifications"] = ["move_nbr" => 1, "last_packet_id" => 1];
        return $result;
    }

    /** The old client gets the main state with the state of the player inside, not only the state of the player */
    private function getMainState(int $playerId): array {
        $gamestate = $this->game->gamestate;
        $mainId = $gamestate->getCurrentMainStateId();
        $state = $this->describeState($mainId, $playerId);
        if ($gamestate->isMultiactiveState()) {
            $state["multiactive"] = $gamestate->getActivePlayerList();
            $playerStateId = $this->getCurrentStateIdFor($playerId);
            if ($playerStateId != $mainId) {
                $state["private_state"] = $this->describeState($playerStateId, $playerId);
            }
        }
        return $state;
    }

    /** Nothing here reads this notification, and it would show the private args of one player to everyone */
    public function emitGameStateChange(): void {
    }

    /** Notifications this player gets */
    function getNotifications(int $playerId): array {
        $sent = array_diff_key($this->game->notify->_getNotifications(), $this->unsent);
        return array_values(array_filter($sent, fn($notif) => ($notif["player_id"] ?? $playerId) == $playerId));
    }

    /** Errors the game caught and only logged */
    function getErrors(): array {
        return $this->game->_errors;
    }

    // -- Files ---------------------------------------------------------------

    /** Also the page before the first move, tests update it with the notifications that came after */
    public function saveGamedatas(): void {
        parent::saveGamedatas();
        if ($this->start) {
            $end = $this->saveState();
            $this->game->loadDbState($this->start["state"]);
            $count = $this->start["notifications"][(int) $this->game->getCurrentPlayerId()];
            self::saveJson("$this->stagingDir/start.json", ["gamedatas" => $this->game_getAllDatas(), "notifications" => $count]);
            $this->game->loadDbState($end);
        }
    }

    public function saveNotifications(): void {
        $playerId = (int) $this->game->getCurrentPlayerId();
        self::saveJson("$this->stagingDir/notifications.json", $this->getNotifications($playerId));
    }
}
