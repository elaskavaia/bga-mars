<?php

declare(strict_types=1);

require_once "Operation_ores.php";

/** Add a resource to any other card of yours with a Venus tag, its type is what that card holds */
class Operation_oresVenus extends Operation_ores {
    function getPrompt() {
        return clienttranslate('${you} must select a card with a Venus tag to add ${count} resource/s');
    }

    function getResTarget() {
        return "";
    }

    function getCardTarget() {
        return "Venus";
    }

    protected function getVisargs() {
        return AbsOperation::getVisargs();
    }

    protected function getOpName() {
        return AbsOperation::getOpName();
    }
}
