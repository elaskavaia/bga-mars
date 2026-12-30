<?php

declare(strict_types=1);

/** Plays the part of BGA: runs states from states.inc.php, player actions, and collects what the client gets. */
class GameDriver {
    private const MAX_STATE_HOPS = 100;

    private bool $isMultiplayerEntered = false;
    private array $savepoint = [];
    /** Notifications of failed actions, by index */
    private array $unsent = [];

    function __construct(public GameWrapper $game) {
    }

    function start(int $playersNumber = 2, array $options = [], int $seed = 1): void {
        $this->game->setupGame($playersNumber, $options, $seed);
        $this->isMultiplayerEntered = false;
        $this->enterStates();
        $this->savepoint = $this->saveState();
    }

    /** A player request: checked against the state, and rolled back when it fails, as BGA does */
    function act(int $playerId, string $action, array $args = []): void {
        $state = $this->getPlayerState($playerId);
        if (!in_array($action, $state["possibleactions"] ?? [])) {
            throw new BgaSystemException("$action is not possible in {$state["name"]}");
        }
        if (!$this->game->gamestate->isPlayerActive($playerId)) {
            throw new BgaUserException("Player $playerId is not active");
        }
        $saved = $this->saveState();
        $barriers = $this->getBarrierCount();
        $notifications = count($this->game->notify->_getNotifications());
        try {
            $this->game->_setCurrentPlayerId($playerId);
            $this->game->clearCaches();
            $this->game->{"action_$action"}($args);
            $this->enterStates();
            if ($this->getBarrierCount() > $barriers) {
                $this->savepoint = $this->saveState();
            }
        } catch (Throwable $e) {
            $this->restore($saved);
            array_splice($this->game->barriers, $barriers);
            $this->unsent += array_slice($this->game->notify->_getNotifications(), $notifications, null, true);
            throw $e;
        }
    }

    function resolve(int $playerId, int $operationId, array $args = []): void {
        $this->act($playerId, "resolve", ["ops" => [["op" => $operationId] + $args]]);
    }

    /** Offers an operation to this player, whatever the game was waiting for */
    function startOperation(int $playerId, string $type): void {
        $this->game->_setCurrentPlayerId($playerId);
        $this->game->debug_op($type);
        $this->enterStates();
    }

    /** BGA calls zombieTurn for the awaited players who left */
    function skipPlayersWhoLeft(): void {
        for ($turn = 0; $turn < self::MAX_STATE_HOPS; $turn++) {
            $playerIds = array_filter($this->getAwaitedPlayerIds(), $this->game->isZombiePlayer(...));
            if (!$playerIds) {
                return;
            }
            $this->game->zombieTurn($this->getMainState(reset($playerIds)), reset($playerIds));
            $this->enterStates();
        }
        throw new BgaSystemException("The game does not go on without the players who left");
    }

    /** Back to the last action that cannot be undone, stands in for the undo of the game which needs SQL */
    function undo(): void {
        $this->restore($this->savepoint);
    }

    function getBarrierCount(): int {
        return count($this->game->barriers);
    }

    /** Runs every state that does not wait for a player */
    private function enterStates(): void {
        for ($hop = 0; $hop < self::MAX_STATE_HOPS; $hop++) {
            $id = $this->game->gamestate->getCurrentMainStateId();
            $state = $this->game->gamestate->states[$id];
            $isMultiplayer = $state["type"] == "multipleactiveplayer";
            if (!$isMultiplayer) {
                $this->isMultiplayerEntered = false;
            }
            if ($state["type"] != "game" && (!$isMultiplayer || $this->isMultiplayerEntered)) {
                return;
            }
            $this->isMultiplayerEntered = $isMultiplayer;
            if ($state["updateGameProgression"] ?? false) {
                $this->game->getGameProgression();
            }
            $this->game->{$state["action"]}();
        }
        throw new BgaSystemException("No player state after " . self::MAX_STATE_HOPS . " states");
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
        $state = $this->getMainState($playerId);
        return $state["private_state"] ?? $state;
    }

    /** Same shape as gamedatas.gamestate on BGA */
    function getMainState(int $playerId): array {
        $gamestate = $this->game->gamestate;
        $id = $gamestate->getCurrentMainStateId();
        $state = $this->describeState($id, $playerId);
        $state["active_player"] = (string) $gamestate->getActivePlayerId();
        if ($state["type"] == "multipleactiveplayer") {
            $state["multiactive"] = $gamestate->getActivePlayerList();
            $private = $gamestate->isPlayerActive($playerId) ? $gamestate->getPrivateState($playerId) : null;
            if ($private) {
                $state["private_state"] = $this->describeState($private["id"], $playerId);
            }
        }
        return $state;
    }

    private function describeState(int $id, int $playerId): array {
        $state = ["id" => $id] + $this->game->gamestate->states[$id];
        $method = $id == STATE_END_GAME ? null : $state["args"] ?? null;
        $state["args"] = [];
        if ($method) {
            $state["args"] = $state["type"] == "private" ? $this->game->$method($playerId) : $this->game->$method();
        }
        if (isset($state["args"]["_private"])) {
            $state["args"]["_private"] = $state["args"]["_private"][$playerId] ?? [];
        }
        return $state;
    }

    /** What the client gets on page load */
    function getGamedatas(int $playerId): array {
        $this->game->_setCurrentPlayerId($playerId);
        $this->game->clearCaches();
        $result = $this->game->getAllDatasForTest();
        $players = $this->game->loadPlayersBasicInfos();
        foreach ($players as $id => $player) {
            foreach (["color", "name", "avatar", "zombie", "eliminated"] as $field) {
                $result["players"][$id][$field] = $player["player_$field"];
            }
            $result["players"][$id]["id"] = (string) $id;
            $result["players"][$id]["no"] = $player["player_no"];
            $result["players"][$id]["score"] = (string) $this->game->dbGetScore($id);
        }
        $ids = array_keys($players);
        $position = (int) array_search($playerId, $ids);
        $result["playerorder"] = array_merge(array_slice($ids, $position), array_slice($ids, 0, $position));
        $result["gamestate"] = $this->getMainState($playerId);
        $result["notifications"] = ["move_nbr" => 1, "last_packet_id" => 1];
        return $result;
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

    function saveState(): array {
        $gamestate = $this->game->gamestate;
        $playerIds = array_keys($this->game->loadPlayersBasicInfos());
        return $this->game->saveState() + [
            "gamestate" => [
                "id" => $gamestate->getCurrentMainStateId(),
                "active" => (int) $gamestate->getActivePlayerId(),
                "multiactive" => array_values(array_filter($playerIds, fn($id) => $gamestate->isPlayerActive($id))),
                "private" => array_filter(array_map(fn($id) => $gamestate->getPrivateState($id)["id"] ?? null, array_combine($playerIds, $playerIds))),
                "entered" => $this->isMultiplayerEntered,
            ],
        ];
    }

    function loadState(array $state): void {
        $this->restore($state);
        $this->savepoint = $state;
    }

    private function restore(array $state): void {
        $this->game->loadState($state);
        $gamestate = $this->game->gamestate;
        $saved = $state["gamestate"];
        $gamestate->changeActivePlayer($saved["active"]);
        $gamestate->jumpToState($saved["id"]);
        foreach (array_keys($state["players"]) as $id) {
            isset($saved["private"][$id]) ? $gamestate->setPrivateState($id, $saved["private"][$id]) : $gamestate->unsetPrivateState($id);
        }
        if ($saved["multiactive"] && $gamestate->isMultiactiveState()) {
            $gamestate->setPlayersMultiactive($saved["multiactive"], "next", true);
        }
        $this->isMultiplayerEntered = $saved["entered"];
    }
}
