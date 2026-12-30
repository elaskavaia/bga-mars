<?php

declare(strict_types=1);

/** Everything that discards a card from hand: Mars University, the bonus of Pluto and selling patents */
final class Campaign_DiscardTest extends AbstractCampaignTestCase {
    private const MARS_UNIVERSITY = "card_main_73";
    private const SWAP = "discard:draw";
    private const TRANS_NEPTUNE_PROBE = "card_main_84"; // has a science tag
    private const PLUTO_BONUS = "card_colo_11:colo_bonus";
    private const SELL_PATENTS = "card_stanproj_1";
    private const HAND = ["card_main_1", "card_main_2", "card_main_3"];

    public function testMarsUniversitySwapsAnyCardOfTheHand(): void {
        $this->start(self::HAND);
        $this->putInPlay(self::FIRST, self::MARS_UNIVERSITY);
        $this->play(self::TRANS_NEPTUNE_PROBE);
        $this->respond(self::FIRST, self::SWAP);
        $this->assertEqualsCanonicalizing(self::HAND, $this->getTargets(self::FIRST, "discard"));

        $this->discard("card_main_2");
        $this->respond(self::FIRST, "draw");
        $this->assertSwapped("card_main_2", self::HAND);
    }

    public function testMarsUniversityTriggersOnItself(): void {
        $this->start(self::HAND);
        $this->play(self::MARS_UNIVERSITY);
        $this->respond(self::FIRST, self::SWAP);
        $this->assertEqualsCanonicalizing(self::HAND, $this->getTargets(self::FIRST, "discard"));

        $this->discard("card_main_1");
        $this->respond(self::FIRST, "draw");
        $this->assertSwapped("card_main_1", self::HAND);
    }

    public function testMarsUniversitySwapsTheOnlyCard(): void {
        $this->start(["card_main_1"]);
        $this->putInPlay(self::FIRST, self::MARS_UNIVERSITY);
        $this->play(self::TRANS_NEPTUNE_PROBE);
        $this->respond(self::FIRST, self::SWAP);
        $this->discard("card_main_1");
        $this->respond(self::FIRST, "draw");
        $this->assertSwapped("card_main_1", ["card_main_1"]);
    }

    public function testMarsUniversityIsOptional(): void {
        $this->start(self::HAND);
        $this->putInPlay(self::FIRST, self::MARS_UNIVERSITY);
        $this->play(self::TRANS_NEPTUNE_PROBE);
        $this->skip(self::FIRST, self::SWAP);

        $this->assertEqualsCanonicalizing(self::HAND, $this->getHand(self::FIRST));
    }

    public function testMarsUniversityWithTheLastCardOfTheHand(): void {
        $this->start([]);
        $this->putInPlay(self::FIRST, self::MARS_UNIVERSITY);
        $this->play(self::TRANS_NEPTUNE_PROBE);

        $this->assertLocation("tableau_" . self::FIRST, self::TRANS_NEPTUNE_PROBE);
        $this->assertSame([], $this->getHand(self::FIRST));
        $this->assertNotContains(self::SWAP, $this->getOfferedTypes(self::FIRST), "nothing to discard");
    }

    public function testPlutoBonusDrawsThenDiscards(): void {
        $this->start(self::HAND);
        $this->game->putInEffectPool(self::FIRST, "drawdis", self::PLUTO_BONUS);
        $this->respond(self::FIRST, "drawdis");
        $hand = $this->getHand(self::FIRST);
        $this->assertCount(4, $hand);
        $this->assertEqualsCanonicalizing($hand, $this->getTargets(self::FIRST, "discard"), "the new card too");

        $this->discard("card_main_3");
        $this->assertLocation("discard_main", "card_main_3");
        $this->assertCount(3, $this->getHand(self::FIRST));
    }

    public function testPlutoBonusWithEmptyHand(): void {
        $this->start([]);
        $this->game->putInEffectPool(self::FIRST, "drawdis", self::PLUTO_BONUS);
        $this->respond(self::FIRST, "drawdis");
        $hand = $this->getHand(self::FIRST);
        $this->assertCount(1, $hand);

        $this->discard($hand[0]);
        $this->assertSame([], $this->getHand(self::FIRST));
    }

    public function testSellPatents(): void {
        $this->start(self::HAND);
        $this->respond(self::FIRST, "stan", self::SELL_PATENTS);
        $type = current(preg_grep("/sell/", $this->getOfferedTypes(self::FIRST)));
        $this->assertEqualsCanonicalizing(self::HAND, $this->getTargets(self::FIRST, $type));

        $this->respond(self::FIRST, $type, ["card_main_1", "card_main_3"]);
        $this->assertSame(["card_main_2"], $this->getHand(self::FIRST));
        $this->assertTrackers(self::FIRST, ["m" => 100 + 2]);
    }

    /** @param array $hand all cards that the first player has */
    private function start(array $hand): void {
        $this->startWith([self::FIRST => ["card_corp_8", "card_main_4"], self::SECOND => ["card_corp_3", "card_main_5"]], ["colonies" => 1]);
        $this->game->tokens->moveToken("card_main_4", "deck_main");
        foreach ($hand as $card) $this->game->tokens->moveToken($card, "hand_" . self::FIRST);
        $this->setTrackers(["m_" . self::FIRST => 100]);
    }

    private function play(string $card): void {
        $this->game->tokens->moveToken($card, "hand_" . self::FIRST);
        $this->respond(self::FIRST, "card", $card);
    }

    private function discard(string $card): void {
        $this->respond(self::FIRST, "discard", $card);
        $this->respond(self::FIRST, "discard", $card); // asks again
    }

    private function assertSwapped(string $discarded, array $before): void {
        $hand = $this->getHand(self::FIRST);
        $this->assertLocation("discard_main", $discarded);
        $this->assertCount(count($before), $hand);
        $this->assertCount(count($before) - 1, array_intersect($hand, $before), "the other one is new");
    }

    private function getHand(string $color): array {
        return array_keys($this->game->tokens->getTokensInLocation("hand_$color"));
    }

    private function getOfferedTypes(string $color): array {
        return array_column($this->driver->getOfferedOperations($this->getPlayerId($color)), "type");
    }
}
