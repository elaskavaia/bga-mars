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
    private const HELION = "card_corp_4";
    private const POWER_PLANT_PROJECT = "card_stanproj_2";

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

    public function testMicrobesWithSteel(): void {
        $this->addMicrobes(self::FIRST, self::PSYCHROPHILES, 2);
        $this->setTrackers(["m_" . self::FIRST => 10, "s_" . self::FIRST => 1]);
        $this->respond(self::FIRST, "card", self::GREENHOUSES);
        $offers = ["payment", "1s4m", "2resMicrobe2m", "1s2resMicrobe", "6m"];
        $this->assertEqualsCanonicalizing($offers, $this->getTargets(self::FIRST, "nm"));
        $this->respond(self::FIRST, "nm", "1s2resMicrobe");

        $this->assertTrackers(self::FIRST, ["m" => 10, "s" => 0]);
        $this->assertSame(0, $this->game->tokens->countTokensInLocation(self::PSYCHROPHILES));
    }

    public function testMicrobesWithHeatOfHelion(): void {
        $this->putInPlay(self::FIRST, self::HELION);
        $this->addMicrobes(self::FIRST, self::PSYCHROPHILES, 1);
        $this->setTrackers(["m_" . self::FIRST => 1, "h_" . self::FIRST => 5]);
        $this->respond(self::FIRST, "card", self::GREENHOUSES);
        $payment = ["resMicrobe" => 1, "m" => 1, "h" => 3];
        $this->respondWith(self::FIRST, "nm", ["target" => "payment", "payment" => $payment]);

        $this->assertTrackers(self::FIRST, ["m" => 0, "h" => 2]);
        $this->assertSame(0, $this->game->tokens->countTokensInLocation(self::PSYCHROPHILES));
    }

    public function testMicrobesDoNotPayForStandardProjects(): void {
        $this->addMicrobes(self::FIRST, self::PSYCHROPHILES, 20);
        $this->setTrackers(["m_" . self::FIRST => 10]);
        $this->assertNotContains(self::POWER_PLANT_PROJECT, $this->getTargets(self::FIRST, "stan"), "costs 11");

        $this->setTrackers(["m_" . self::FIRST => 11]);
        $this->assertContains(self::POWER_PLANT_PROJECT, $this->getTargets(self::FIRST, "stan"));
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
