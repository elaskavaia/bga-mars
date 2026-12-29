<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** The Venus parameter: raising it, its bonuses, requirements and the end of the game, see RULES_VENUS.md */
final class Campaign_VenusTest extends AbstractCampaignTestCase {
    private const VENUS = ["venus" => 1];
    private const AIR_SCRAPPING = "card_stanproj_9";
    private const LAST_SOLO_GENERATION = 14;

    public function testAirScrappingRaisesVenusAndRating(): void {
        $this->start();
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);

        $this->assertTracker(2, "v", "one step is 2%");
        $this->assertTrackers(self::FIRST, ["m" => 100 - 15, "tr" => 21]);
        $this->assertTrackers(self::SECOND, ["tr" => 20]);
    }

    public function testCardAt8Percent(): void {
        $this->start();
        $this->setTrackers(["v" => 6]);
        $cards = $this->game->tokens->countTokensInLocation("hand_" . self::FIRST);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->respond(self::FIRST, "draw");

        $this->assertTracker(8, "v");
        $this->assertSame($cards + 1, $this->game->tokens->countTokensInLocation("hand_" . self::FIRST));
        $this->assertTrackers(self::FIRST, ["tr" => 21]);
    }

    public function testExtraRatingAt16Percent(): void {
        $this->start();
        $this->setTrackers(["v" => 14]);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);

        $this->assertTracker(16, "v");
        $this->assertTrackers(self::FIRST, ["tr" => 22]);
    }

    public function testNothingIsRaisedAtMaximum(): void {
        $this->start();
        $this->setTrackers(["v" => 30]);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->respond(self::FIRST, "v"); // asks because it is wasted

        $this->assertTracker(30, "v");
        $this->assertTrackers(self::FIRST, ["tr" => 20]);
    }

    public function testBonusesInTheMiddleOfSeveralSteps(): void {
        $this->start();
        $this->setTrackers(["v" => 6]);
        $this->game->effect_increaseParam(self::FIRST, "v", 6, 2);

        $this->assertTracker(18, "v");
        $this->assertTrackers(self::FIRST, ["tr" => 26]);
        $queued = array_column($this->game->machine->getTopOperations(self::FIRST), "type");
        $this->assertContains("draw", $queued);
        $this->assertContains("tr", $queued);
    }

    public function testOnlyStepsUpToMaximumCount(): void {
        $this->start();
        $this->setTrackers(["v" => 28]);
        $this->game->effect_increaseParam(self::FIRST, "v", 3, 2);

        $this->assertTracker(30, "v");
        $this->assertTrackers(self::FIRST, ["tr" => 21]);
    }

    public static function provideRequirements(): array {
        return [
            "minimum, 2 steps away" => ["v>=14", true],
            "minimum, 3 steps away" => ["v>=16", false],
            "maximum, 2 steps away" => ["v<=6", true],
            "maximum, 3 steps away" => ["v<=4", false],
        ];
    }

    #[DataProvider("provideRequirements")]
    public function testRequirementsAreBentBy2PercentPerStep(string $requirement, bool $isMet): void {
        $this->start();
        $this->setTrackers(["v" => 10, "pdelta_" . self::FIRST => 2]);
        $this->assertSame($isMet, $this->game->evaluatePrecondition($requirement, self::FIRST, "card_main_1"));
    }

    public function testCompletedTerraformingIsNotAnnouncedAgain(): void {
        $this->start();
        $this->setTrackers(self::TERRAFORMED);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);

        $logs = array_column($this->driver->getNotifications($this->getPlayerId(self::FIRST)), "log");
        $this->assertNotContains("The terraforming is complete!!!", $logs);
    }

    public function testGameDoesNotWaitForVenus(): void {
        $this->start();
        $this->setTrackers(self::TERRAFORMED);
        $this->passAll();

        $this->respond(self::SECOND, "confirm"); // only in Studio, after the scoring
        $this->assertTrue($this->driver->isOver());
    }

    public function testVenusDoesNotEndTheGame(): void {
        $this->start();
        $this->setTrackers(["v" => 30, "w" => 8] + self::TERRAFORMED);
        $this->passAll();

        $this->assertTracker(2, "gen");
        $this->assertAwaited([self::FIRST, self::SECOND], "research");
    }

    public static function provideSoloEnd(): array {
        return [
            "all four parameters" => [["v" => 30] + self::TERRAFORMED, 14],
            "one step short of Venus" => [["v" => 28] + self::TERRAFORMED, -1],
            "only Venus" => [["v" => 30], -1],
        ];
    }

    #[DataProvider("provideSoloEnd")]
    public function testSoloNeedsVenusToo(array $trackers, int $score): void {
        $this->startWith([self::FIRST => ["card_corp_8"]], self::VENUS);
        $this->respond(self::FIRST, "confnocards");
        $this->setTrackers(["gen" => self::LAST_SOLO_GENERATION] + $trackers);
        $this->respond(self::FIRST, "pass");
        $this->respond(self::FIRST, "confirm");

        $this->assertTrue($this->driver->isOver());
        $this->assertSame($score, $this->game->dbGetScore($this->getPlayerId(self::FIRST)));
    }

    public function testNothingOfVenusInOtherGames(): void {
        $this->driver->start(2, ["prelude" => 1, "colonies" => 1]);

        $this->assertSame([], array_filter($this->game->token_types, fn($info) => array_get($info, "deck") === "Venus"));
        $this->assertNull($this->game->tokens->getTokenInfo("tracker_v"));
        $this->assertNull($this->game->tokens->getTokenInfo(self::AIR_SCRAPPING));
    }

    /** Games on BGA that are older than the option have no value for it */
    public function testGameThatStartedBeforeTheOption(): void {
        $this->driver->start(2, ["prelude" => 1]);
        $state = $this->driver->saveState();
        unset($state["globals"]["var_venus"], $state["options"][111]);
        $this->driver->loadState($state);
        (new RandomPlayer($this->driver, 1))->play(60);

        $this->assertArrayNotHasKey("tracker_v", $this->game->token_types);
        $this->assertSame([], $this->driver->getErrors());
    }

    private function start(): void {
        $this->startWith([self::FIRST => ["card_corp_8", "card_main_1"], self::SECOND => ["card_corp_3", "card_main_84"]], self::VENUS);
        $this->setTrackers(["m_" . self::FIRST => 100]);
    }

    private function passAll(): void {
        $this->respond(self::FIRST, "pass");
        $this->respond(self::SECOND, "pass");
    }
}
