<?php

declare(strict_types=1);

require_once "Operation_activate.php";

/** Use the action of a card that was already used this generation */
class Operation_reactivate extends Operation_activate {
    function getPrompt() {
        return clienttranslate('${you} must select a card to use its action again');
    }

    protected function getUsageError(string $tokenId, int $state): int {
        if ($this->game->getRulesFor($tokenId, 'a') == $this->mnemonic) return MA_ERR_NOTAPPLICABLE; // endless otherwise
        return $state == MA_CARD_STATE_ACTION_USED ? MA_OK : MA_ERR_NOTAPPLICABLE;
    }
}
