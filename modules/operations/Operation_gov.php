<?php

declare(strict_types=1);

/** World Government Terraforming: the first player raises any parameter, nobody gets the rewards */
class Operation_gov extends AbsOperation {
    private const PARAMETERS = ["t", "o", "w", "v"];

    function effect(string $owner, int $inc): int {
        $parameters = array_filter(self::PARAMETERS, fn($type) => !$this->game->isParameterAtMax($type));
        $players = $this->game->getPlayersInOrder($this->game->getCurrentStartingPlayer());
        $playerIds = array_filter(array_keys($players), fn($playerId) => $this->game->isPlayerAlive($playerId));
        if (!$parameters || !$playerIds) {
            return $inc;
        }
        $playerId = reset($playerIds);
        $color = $this->game->custom_getPlayerColorById($playerId);
        $this->game->setTurnMaster($playerId); // or the last player who passed stays active
        if (count($parameters) > 1 || in_array("w", $parameters)) {
            $this->game->push($color, "confturn", "op_gov"); // there is a choice to undo
        }
        $this->game->push($color, implode("/", $parameters), "op_gov");
        return $inc;
    }

    function getPrimaryArgType() {
        return "";
    }
}
