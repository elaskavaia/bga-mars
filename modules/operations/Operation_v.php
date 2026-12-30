<?php

declare(strict_types=1);

require_once "Operation_t.php";

/** Venus is raised like temperature, 2% per step. The board of Amazonis goes on after 30% with 1% per step */
class Operation_v extends Operation_t {
    private const LAST_BIG_STEP = 30;

    function effect(string $owner, int $inc): int {
        $smallSteps = 0;
        if ($this->getMax() > self::LAST_BIG_STEP) {
            $current = (int) $this->game->getTrackerValue('', $this->getMnemonic());
            $smallSteps = max(0, $inc - max(0, intdiv(self::LAST_BIG_STEP - $current, 2)));
        }
        if ($inc > $smallSteps) {
            parent::effect($owner, $inc - $smallSteps);
        }
        if ($smallSteps) {
            $this->game->effect_increaseParam($owner, $this->mnemonic, $smallSteps, 1, $this->isByGovernment());
        }
        return $inc;
    }

    /** A bonus can be impossible, like a colony without a free place. Then nothing that cannot be undone may go before it */
    function canFail() {
        if ($this->isByGovernment()) return false;
        $current = (int) $this->game->getTrackerValue('', $this->getMnemonic());
        for ($value = $current + 2; $value <= $current + $this->getCount() * 2; $value += 2) {
            $bonus = $this->game->getRulesFor("param_v_$value", 'r');
            if ($bonus && $this->game->isVoidSingle($bonus, $this->getOwner())) return true;
        }
        return false;
    }

    function getPrompt() {
        if ($this->requireConfirmation()) {
            return clienttranslate('Venus is already at maximum: you may proceed with this action without raising Venus further');
        }
        return AbsOperation::getPrompt();
    }
}
