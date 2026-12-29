<?php

declare(strict_types=1);

/** Microbes on Psychrophiles pay for plant cards, 2 MC each. */
final class Campaign_CardResourcePaymentTest extends AbstractCampaignTestCase {
    /** From Prelude, put in play without the option to skip the prelude phase */
    private const PSYCHROPHILES = "card_main_P39";
    /** Holds microbes too, but they are not money */
    private const DECOMPOSERS = "card_main_131";
    /** Costs 6, Building and Plant tags, no requirement */
    private const GREENHOUSES = "card_main_96";
    /** Costs 6, Science and Space tags, no requirement */
    private const TRANS_NEPTUNE_PROBE = "card_main_84";

    protected function setUp(): void {
        parent::setUp();
        $this->startWith([
            self::FIRST => ["card_corp_8", self::GREENHOUSES, self::TRANS_NEPTUNE_PROBE],
            self::SECOND => ["card_corp_3", "card_main_1"],
        ]);
    }

    public function testMicrobesPayForPlantCard(): void {
        $this->addMicrobes(self::FIRST, self::PSYCHROPHILES, 2);
        $this->setTrackers(["m_" . self::FIRST => 10]);
        $this->respond(self::FIRST, "card", self::GREENHOUSES);
        $this->assertContains("6m", $this->getTargets(self::FIRST, "nm"));
        $this->respond(self::FIRST, "nm", "2resMicrobe2m");

        $this->assertLocation("tableau_" . self::FIRST, self::GREENHOUSES);
        $this->assertTrackers(self::FIRST, ["m" => 8]);
        $this->assertSame(0, $this->game->tokens->countTokensInLocation(self::PSYCHROPHILES));
    }

    public function testChosenAmountOfMicrobes(): void {
        $this->addMicrobes(self::FIRST, self::PSYCHROPHILES, 2);
        $this->setTrackers(["m_" . self::FIRST => 10]);
        $this->respond(self::FIRST, "card", self::GREENHOUSES);
        $this->respondWith(self::FIRST, "nm", ["target" => "payment", "payment" => ["resMicrobe" => 1, "m" => 4]]);

        $this->assertTrackers(self::FIRST, ["m" => 6]);
        $this->assertSame(1, $this->game->tokens->countTokensInLocation(self::PSYCHROPHILES));
    }

    public function testMoreMicrobesThanOnTheCardAreRefused(): void {
        $this->addMicrobes(self::FIRST, self::PSYCHROPHILES, 1);
        $this->setTrackers(["m_" . self::FIRST => 10]);
        $this->respond(self::FIRST, "card", self::GREENHOUSES);

        $this->assertRefusedWith(self::FIRST, "nm", ["target" => "payment", "payment" => ["resMicrobe" => 3]]);
    }

    public function testMicrobesMakePlantCardAffordable(): void {
        $this->setTrackers(["m_" . self::FIRST => 2]);
        $this->addMicrobes(self::FIRST, self::PSYCHROPHILES, 1);
        $this->assertNotContains(self::GREENHOUSES, $this->getTargets(self::FIRST, "card"), "4 of 6");

        $this->addMicrobes(self::FIRST, self::PSYCHROPHILES, 1);
        $this->assertSame([self::GREENHOUSES], $this->getTargets(self::FIRST, "card"), "only the plant card");
    }

    public function testOtherMicrobesAreNotMoney(): void {
        $this->setTrackers(["m_" . self::FIRST => 2]);
        $this->putInPlay(self::FIRST, self::PSYCHROPHILES);
        $this->addMicrobes(self::FIRST, self::DECOMPOSERS, 5);

        $this->assertNotContains(self::GREENHOUSES, $this->getTargets(self::FIRST, "card"));
    }

    public function testMicrobesOfOtherPlayerAreNotMoney(): void {
        $this->setTrackers(["m_" . self::FIRST => 2]);
        $this->addMicrobes(self::SECOND, self::PSYCHROPHILES, 5);

        $this->assertNotContains(self::GREENHOUSES, $this->getTargets(self::FIRST, "card"));
    }

    private function addMicrobes(string $color, string $card, int $count): void {
        $this->putInPlay($color, $card);
        for ($i = 0; $i < $count; $i++) {
            $this->game->tokens->moveToken($this->game->createPlayerResource($color), $card);
        }
    }
}
