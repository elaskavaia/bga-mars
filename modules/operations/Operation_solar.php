<?php

declare(strict_types=1);

/** The part of the solar phase after World Government Terraforming */
class Operation_solar extends AbsOperation {
    function effect(string $owner, int $inc): int {
        $this->game->effect_endOfSolarPhase();
        return $inc;
    }

    function getPrimaryArgType() {
        return "";
    }
}
