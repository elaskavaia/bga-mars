<?php

declare(strict_types=1);

/** World Government Terraforming: the first player raises any parameter, nobody gets the rewards */
class Operation_gov extends AbsOperation {
    private const PARAMETERS = ["t", "o", "w", "v"];

    function effect(string $owner, int $inc): int {
        $parameters = array_filter(self::PARAMETERS, fn($type) => !$this->game->isParameterAtMax($type));
        $playerId = (int) $this->game->getCurrentStartingPlayer();
        $color = $this->game->custom_getPlayerColorById($playerId);
        // like a normal turn, so BGA skips the player if they left
        $this->game->setNextActivePlayerCustom($playerId, true, false);
        $this->game->setTurnMaster($playerId);
        $this->game->undoSavepointWithLabel("switchplayer");
        $this->game->push($color, "confturn", "op_gov");
        if ($parameters) {
            $this->game->push($color, implode("/", $parameters), "op_gov");
        } else {
            $message = clienttranslate('${player_name} as World Government has nothing to increase, all parameters are at maximum');
            $this->game->notifyMessage($message, [], $playerId);
        }
        return $inc;
    }

    function getPrimaryArgType() {
        return "";
    }
}
