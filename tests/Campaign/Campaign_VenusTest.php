<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

/** The Venus parameter: raising it, its bonuses, requirements and the end of the game, see RULES_VENUS.md */
final class Campaign_VenusTest extends AbstractCampaignTestCase {
    /** World Government has its own test */
    private const VENUS = ["venus" => 1, "world_government" => 1];
    private const HOVERLORD = "milestone_6";
    private const VENUPHILE = "award_6";
    /** Holds floaters, from Colonies */
    private const JOVIAN_LANTERNS = "card_main_C18";
    private const GYROPOLIS = "card_main_230";
    private const ROBOTIC_WORKFORCE = "card_main_86";
    private const STRATOSPHERIC_BIRDS = "card_main_249";
    private const APHRODITE = "card_corp_14";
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

    /** Production for 2 different tags, a wild tag is only one of them */
    public function testGyropolisCountsWildTagOnce(): void {
        $this->start();
        $this->setTagsForGyropolis();
        $this->game->tokens->moveToken(self::GYROPOLIS, "hand_" . self::FIRST);
        $this->respond(self::FIRST, "card", self::GYROPOLIS);

        $this->assertTrackers(self::FIRST, ["pe" => 1, "pm" => 3 + 2 + 1]);
    }

    public function testRoboticWorkforceCopiesProductionForTags(): void {
        $this->start();
        $this->setTagsForGyropolis();
        $this->putInPlay(self::FIRST, self::GYROPOLIS);
        $this->game->tokens->moveToken(self::ROBOTIC_WORKFORCE, "hand_" . self::FIRST);
        $this->respond(self::FIRST, "card", self::ROBOTIC_WORKFORCE);
        $this->respond(self::FIRST, "copybu", self::GYROPOLIS);

        $this->assertTrackers(self::FIRST, ["pe" => 1, "pm" => 3 + 2 + 1]);
    }

    public function testFloaterPaymentNamesTheFloater(): void {
        $this->start();
        $operation = $this->game->getOperationInstanceFromType("nres(Floater)", self::FIRST, 1, self::STRATOSPHERIC_BIRDS);

        $name = $operation->arg()["args"]["name"];
        $this->assertSame($this->game->getTokenName("tagFloater"), $name["args"]["restype_name"], "the card itself holds animals");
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

    public static function provideSteps(): array {
        return [
            "one step" => [0, 1, 2],
            "3 steps" => [0, 3, 6],
            "bonuses on the way" => [6, 6, 12],
            "only up to the maximum" => [26, 3, 4],
            "nothing at the maximum" => [30, 1, 0],
        ];
    }

    #[DataProvider("provideSteps")]
    public function testAphroditeGainsForEveryStepOfAnyone(int $venus, int $steps, int $gain): void {
        $this->startWith([self::FIRST => ["card_corp_8", "card_main_1"], self::SECOND => [self::APHRODITE, "card_main_84"]], self::VENUS);
        $this->assertTrackers(self::SECOND, ["m" => 47 - 3, "pp" => 1]);
        $this->setTrackers(["v" => $venus, "m_" . self::FIRST => 100]);
        $this->game->_setCurrentPlayerId($this->getPlayerId(self::FIRST));
        $this->driver->runStep("debug_op", ["type" => $steps > 1 ? "{$steps}v" : "v"]);
        if ($venus == 30) $this->respond(self::FIRST, "v"); // asks because it is wasted

        $this->assertTrackers(self::SECOND, ["m" => 47 - 3 + $gain]);
        $this->assertTrackers(self::FIRST, ["m" => 100]);
        $this->assertAwaited([self::FIRST], "the other player is not asked");
        $gains = array_filter($this->driver->getNotifications($this->getPlayerId(self::FIRST)), fn($notif) => ($notif["args"]["reason_tr"]["args"]["from_tr"] ?? "") == "Aphrodite");
        $this->assertCount($gain ? 1 : 0, $gains, "one message for all steps");
    }

    public function testAphroditeGainsForItsOwnStep(): void {
        $this->startWith([self::FIRST => [self::APHRODITE, "card_main_1"], self::SECOND => ["card_corp_3", "card_main_84"]], self::VENUS);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->assertTrackers(self::FIRST, ["m" => 47 - 3 - 15 + 2, "tr" => 21]);
    }

    public function testAphroditeGainsNothingForOtherParameters(): void {
        $this->startWith([self::FIRST => [self::APHRODITE, "card_main_1"], self::SECOND => ["card_corp_3", "card_main_84"]], self::VENUS);
        $this->game->_setCurrentPlayerId($this->getPlayerId(self::FIRST));
        foreach (["o", "t"] as $type) $this->driver->runStep("debug_op", ["type" => $type]);
        $this->assertTrackers(self::FIRST, ["m" => 47 - 3, "tr" => 22]);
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

    public function testHoverlordNeeds7Floaters(): void {
        $this->start(["colonies" => 1]);
        $this->putInPlay(self::FIRST, self::JOVIAN_LANTERNS);
        $this->addFloaters(6);
        $this->assertSame(MA_ERR_PREREQ, $this->getHoverlordError());
        $this->addFloaters(7);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->respond(self::FIRST, "claim", self::HOVERLORD);

        $this->assertTrackers(self::FIRST, ["m" => 100 - 15 - 8]);
        $this->assertSame(1, $this->game->tokens->countTokensInLocation(self::HOVERLORD));
    }

    public function testOnly3Of6MilestonesAreClaimed(): void {
        $this->start(["colonies" => 1]);
        $this->putInPlay(self::FIRST, self::JOVIAN_LANTERNS);
        $this->addFloaters(7);
        foreach ([1, 2, 3] as $number) {
            $marker = $this->game->createPlayerMarker(self::SECOND);
            $this->game->tokens->moveToken($marker, "milestone_$number", 1);
        }
        $this->assertSame(MA_ERR_MAXREACHED, $this->getHoverlordError());
    }

    public function testVenuphileIsForMostVenusTags(): void {
        $this->start();
        $this->setTrackers(["tagVenus_" . self::FIRST => 1, "tagVenus_" . self::SECOND => 2]);
        $this->respond(self::FIRST, "fund", self::VENUPHILE);

        $table = [];
        $this->game->scoreAward(self::VENUPHILE, $table);
        $this->assertSame(0, $table[$this->getPlayerId(self::FIRST)]["total"]);
        $this->assertSame(5, $table[$this->getPlayerId(self::SECOND)]["total"]);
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

    /** Amazonis has rows of its own for the Venus board */
    #[TestWith([0])]
    #[TestWith([4])]
    public function testNothingOfVenusInOtherGames(int $map): void {
        $this->driver->start(2, ["prelude" => 1, "colonies" => 1, "map" => $map]);

        $this->assertSame([], preg_grep("/^param_v_|@/", array_keys($this->game->token_types)));
        $this->assertSame([], array_filter($this->game->token_types, fn($info) => array_get($info, "deck") === "Venus"));
        $this->assertNull($this->game->tokens->getTokenInfo("tracker_v"));
        $this->assertNull($this->game->tokens->getTokenInfo(self::AIR_SCRAPPING));
        $this->assertNull($this->game->tokens->getTokenInfo(self::HOVERLORD));
        $this->assertNull($this->game->tokens->getTokenInfo("tracker_tagVenus_" . self::FIRST));
        $this->assertArrayNotHasKey("hex_0_4", $this->game->getPlanetMap());
    }

    /** Games on BGA that are older than the option have no value for it */
    public function testGameThatStartedBeforeTheOption(): void {
        $this->driver->start(2, ["prelude" => 1]);
        $state = $this->driver->saveState();
        unset($state["options"][111]);
        $this->driver->loadState($state);
        (new RandomPlayer($this->driver, 1))->play(60);

        $this->assertArrayNotHasKey("tracker_v", $this->game->token_types);
        $this->assertSame([], $this->driver->getErrors());
    }

    public static function provideCityAreas(): array {
        return [
            "Luna Metropolis" => ["Luna Metropolis", "hex_0_4"],
            "Dawn City" => ["Dawn City", "hex_0_5"],
            "Stratopolis" => ["Stratopolis", "hex_0_6"],
            "Maxwell Base" => ["Maxwell Base", "hex_0_7"],
        ];
    }

    #[DataProvider("provideCityAreas")]
    public function testCityOnItsReservedArea(string $name, string $area): void {
        $this->start();
        $city = $this->game->getOperationInstanceFromType("city('$name')", self::FIRST);
        $this->assertSame([$area], $city->arg()["target"]);
        $city->action_resolve(["target" => $area]);

        $this->assertStringStartsWith("tile_2_", $this->game->tokens->getTokenOnLocation($area)["key"]);
        $this->assertTrackers(self::FIRST, ["city" => 1, "cityonmars" => 0, "land" => 1]);
        $this->assertSame(0, $this->game->getCountOfDesertTiles(self::FIRST), "not in the south of Mars");
    }

    public function testCityAreasAreOnlyForTheirCities(): void {
        $this->start();
        foreach (["city", "forest", "city('Phobos Space Haven')"] as $type) {
            $targets = $this->game->getOperationInstanceFromType($type, self::FIRST)->arg()["target"];
            $this->assertNotEmpty($targets);
            $this->assertSame([], array_intersect(array_column(self::provideCityAreas(), 1), $targets), $type);
        }
    }

    private function setTagsForGyropolis(): void {
        $color = self::FIRST;
        $this->setTrackers(["tagVenus_$color" => 3, "tagEarth_$color" => 2, "tagWild_$color" => 1, "pe_$color" => 3, "pm_$color" => 0]);
    }

    private function getHoverlordError(): int {
        $claim = $this->game->getOperationInstanceFromType("claim", self::FIRST);
        return $claim->arg()["info"][self::HOVERLORD]["q"];
    }

    private function addFloaters(int $total): void {
        for ($i = 1; $i <= $total; $i++) {
            $this->game->dbSetTokenLocation("resource_" . self::FIRST . "_$i", self::JOVIAN_LANTERNS, 1);
        }
    }

    private function start(array $options = []): void {
        $this->startWith([self::FIRST => ["card_corp_8", "card_main_1"], self::SECOND => ["card_corp_3", "card_main_84"]], $options + self::VENUS);
        $this->setTrackers(["m_" . self::FIRST => 100]);
    }

    private function passAll(): void {
        $this->respond(self::FIRST, "pass");
        $this->respond(self::SECOND, "pass");
    }
}
