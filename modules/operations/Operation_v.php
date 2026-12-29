<?php

declare(strict_types=1);

require_once "Operation_t.php";

/** Venus is raised like temperature, 2% per step */
class Operation_v extends Operation_t {
    function getPrompt() {
        if ($this->requireConfirmation()) {
            return clienttranslate('Venus is already at maximum: you may proceed with this action without raising Venus further');
        }
        return AbsOperation::getPrompt();
    }
}
