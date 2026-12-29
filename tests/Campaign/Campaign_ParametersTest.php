<?php

declare(strict_types=1);

/** Raising oxygen, temperature and oceans: rating, bonuses on the way, triggered cards and the maximum. */
final class Campaign_ParametersTest extends AbstractCampaignTestCase {
    /** May pay 3 MC for a rating step when the rating was raised this generation */
    private const UNITED_NATIONS = "card_corp_13";
    private const ECOLINE = "card_corp_3";
    /** Raises temperature 2 steps, the player picks the order of its effects */
    private const BIG_ASTEROID = "card_main_11";
    /** 2 plants when anyone places an ocean */
    private const ARCTIC_ALGAE = "card_main_23";
    private const ASTEROID = "card_stanproj_3";
    private const AQUIFER = "card_stanproj_4";
    private const GREENERY = "card_stanproj_5";
    /** No bonus */
    private const LAND_HEX = "hex_4_3";
    private const OCEAN_HEX = "hex_7_1";

    protected function setUp(): void {
        parent::setUp();
        $this->startWith([self::FIRST => [self::UNITED_NATIONS, self::BIG_ASTEROID], self::SECOND => [self::ECOLINE]]);
        $this->respond(self::SECOND, "confnocards");
        $this->setTrackers(["m_" . self::FIRST => 100]);
    }

    public function testEveryStepGivesRating(): void {
        $this->playBigAsteroid();

        $this->assertTracker(-26, "t", "2 steps of 2 degrees");
        $this->assertTrackers(self::FIRST, ["tr" => 22, "ph" => 0]);
        $this->assertTrackers(self::SECOND, ["tr" => 20]);
        $this->assertSame(22, $this->game->dbGetScore($this->getPlayerId(self::FIRST)), "the score follows the rating");
    }

    public function testBonusOnTheWayIsNotMissed(): void {
        $this->setTrackers(["t" => -26]);
        $this->playBigAsteroid();

        $this->respond(self::FIRST, "ph");

        $this->assertTracker(-22, "t");
        $this->assertTrackers(self::FIRST, ["tr" => 22, "ph" => 1], "heat production at -24");
    }

    public function testBonusIsGivenOnlyWhenReached(): void {
        $this->setTrackers(["t" => -24]);
        $this->respond(self::FIRST, "stan", self::ASTEROID);
        $this->assertTrackers(self::FIRST, ["ph" => 0], "past the first one");

        $this->respond(self::FIRST, "stan", self::ASTEROID);
        $this->assertTracker(-20, "t");
        $this->assertTrackers(self::FIRST, ["ph" => 1, "tr" => 22]);
    }

    public function testOxygenBonusRaisesTemperatureWhichGivesAnOcean(): void {
        $this->setTrackers(["o" => 7, "t" => -2]);
        $this->respond(self::FIRST, "stan", self::GREENERY);
        $this->respond(self::FIRST, "forest", self::LAND_HEX);
        $this->respond(self::FIRST, "w", self::OCEAN_HEX);

        $this->assertTracker(8, "o");
        $this->assertTracker(0, "t");
        $this->assertTracker(1, "w");
        $this->assertTrackers(self::FIRST, ["tr" => 23]);
    }

    public function testStepsOverTheMaximumGiveNoRating(): void {
        $this->setTrackers(["t" => 6]);
        $this->playBigAsteroid();

        $this->assertTracker(8, "t");
        $this->assertTrackers(self::FIRST, ["tr" => 21]);
    }

    public function testNothingIsRaisedAtMaximum(): void {
        $this->setTrackers(["o" => 14, "t" => 8, "w" => 9]);
        $this->respond(self::FIRST, "stan", self::ASTEROID);
        $this->respond(self::FIRST, "t"); // asks because it is wasted
        $this->respond(self::FIRST, "stan", self::GREENERY);
        $this->respond(self::FIRST, "forest", self::LAND_HEX);

        $this->assertTracker(8, "t");
        $this->assertTracker(14, "o");
        $this->assertTrackers(self::FIRST, ["tr" => 20, "m" => 100 - 14 - 23]);
        $this->assertCount(1, $this->game->tokens->getTokensOfTypeInLocation("tile_1_", self::LAND_HEX));
    }

    public function testNoOceanIsPlacedAtMaximum(): void {
        $this->setTrackers(["w" => 9]);
        $this->respond(self::FIRST, "stan", self::AQUIFER);
        $this->respond(self::FIRST, "w", "none");

        $this->assertTracker(9, "w");
        $this->assertTrackers(self::FIRST, ["tr" => 20]);
        $this->assertSame([], $this->game->tokens->getTokensOfTypeInLocation("tile_3_", "hex%"));
    }

    public function testOceanTriggersCardsOfOtherPlayers(): void {
        $this->putInPlay(self::SECOND, self::ARCTIC_ALGAE);
        $this->respond(self::FIRST, "stan", self::AQUIFER);
        $this->respond(self::FIRST, "w", self::OCEAN_HEX);

        $this->assertTrackers(self::SECOND, ["p" => 3 + 2, "tr" => 20]);
        $this->assertTrackers(self::FIRST, ["p" => 0, "tr" => 21]);
    }

    public function testRaisedRatingUnlocksUnitedNations(): void {
        $this->assertNotContains(self::UNITED_NATIONS, $this->getTargets(self::FIRST, "activate"));
        $this->respond(self::FIRST, "stan", self::ASTEROID);
        $this->assertContains(self::UNITED_NATIONS, $this->getTargets(self::FIRST, "activate"));

        $this->respond(self::FIRST, "activate", self::UNITED_NATIONS);
        $this->assertTrackers(self::FIRST, ["tr" => 22, "m" => 100 - 14 - 3]);
    }

    public function testUnitedNationsWorksOncePerGeneration(): void {
        $this->respond(self::FIRST, "stan", self::ASTEROID);
        $this->respond(self::FIRST, "activate", self::UNITED_NATIONS);
        $this->respond(self::FIRST, "confturn");
        $this->respond(self::SECOND, "pass");
        $this->respond(self::FIRST, "stan", self::ASTEROID);
        $this->assertNotContains(self::UNITED_NATIONS, $this->getTargets(self::FIRST, "activate"), "already used");
        $this->respond(self::FIRST, "skipsec");
        $this->respond(self::FIRST, "pass");
        $this->skip(self::FIRST, "buycard");
        $this->skip(self::SECOND, "buycard");

        $this->respond(self::SECOND, "stan", self::ASTEROID);
        $this->respond(self::SECOND, "skipsec");
        $this->assertNotContains(self::UNITED_NATIONS, $this->getTargets(self::FIRST, "activate"), "rating of the other player");
        $this->respond(self::FIRST, "stan", self::ASTEROID);
        $this->assertContains(self::UNITED_NATIONS, $this->getTargets(self::FIRST, "activate"));
    }

    private function playBigAsteroid(): void {
        $this->respond(self::FIRST, "card", self::BIG_ASTEROID);
        $this->respond(self::FIRST, "2t");
    }
}
