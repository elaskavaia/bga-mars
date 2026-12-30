<?php

declare(strict_types=1);

require_once "Operation_draw.php";

/** Every opponent draws, without being asked: there is nothing to decide in the turn of another player */
class Operation_drawOpp extends Operation_draw {
    function effect(string $color, int $inc): int {
        foreach ($this->game->getPlayerColors() as $opponent) {
            if ($opponent !== $color && $this->game->isPlayerAlive($this->game->getPlayerIdByColor($opponent))) {
                $this->game->effect_draw($opponent, "deck_main", "hand_$opponent", $inc);
            }
        }
        return $inc;
    }

    function requireConfirmation() {
        return false;
    }
}
