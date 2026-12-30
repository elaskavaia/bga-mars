<?php

declare(strict_types=1);

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;

/** A state of states.inc.php in the shape of a state class, the code is in the st_, arg_ and action_ functions of the game. */
class LegacyState extends GameState {
    private const MAX_ENTRIES = 100;

    public function __construct(private GameWrapper $game, int $id, private array $definition) {
        parent::__construct($game, $id, StateType::from($definition["type"]), $definition["name"]);
    }

    public function getArgs(int $playerId): array {
        $method = $this->definition["args"] ?? null;
        if (!$method) {
            return [];
        }
        return $this->type === StateType::PRIVATE ? $this->game->$method($playerId) : $this->game->$method();
    }

    /** @return ?int the state that the game went to, null when it stays here */
    public function onEnteringState(): ?int {
        $isMultiplayer = $this->type === StateType::MULTIPLE_ACTIVE_PLAYER;
        // the driver comes here after every action, but BGA enters this state only once for all players
        if ($isMultiplayer && $this->game->isMultiplayerEntered) {
            return null;
        }
        $this->game->isMultiplayerEntered = $isMultiplayer;
        if (!$isMultiplayer && $this->type !== StateType::GAME) {
            return null;
        }
        for ($entry = 0; $entry < self::MAX_ENTRIES; $entry++) {
            if ($this->definition["updateGameProgression"] ?? false) {
                $this->game->getGameProgression();
            }
            $this->game->{$this->definition["action"]}();
            $next = $this->game->gamestate->getCurrentMainStateId();
            if ($next != $this->id) {
                return $next;
            }
            if ($isMultiplayer) {
                return null;
            }
        }
        throw new BgaSystemException("The game does not leave state {$this->name}");
    }

    // The actions change the state themselves, so these return nothing

    public function action_resolve(array $args): void {
        $this->game->action_resolve($args);
    }

    public function action_skip(array $args): void {
        $this->game->action_skip($args);
    }

    public function action_decline(array $args): void {
        $this->game->action_decline($args);
    }

    public function action_choose(array $args): void {
        $this->game->action_choose($args);
    }

    public function action_whatever(): void {
        $this->game->action_whatever();
    }

    public function action_confirm(): void {
        $this->game->action_confirm();
    }

    public function zombie(int $playerId): void {
        $this->game->zombieTurn(["id" => $this->id] + $this->definition, $playerId);
    }
}
