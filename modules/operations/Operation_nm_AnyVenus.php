<?php

declare(strict_types=1);

require_once "Operation_nR_Any.php";

/** Remove up to N M€ from any player with a Venus tag in play. Events are face down and a wild tag is not a Venus tag */
class Operation_nm_AnyVenus extends Operation_nR_Any {
    function argPrimaryDetails() {
        $players = parent::argPrimaryDetails();
        foreach ($players as $color => $info) {
            if ($color === "none" || $this->game->getTrackerValue((string) $color, "tagVenus") > 0) continue;
            $players[$color]["q"] = MA_ERR_NOTAPPLICABLE;
        }
        return $players;
    }
}
