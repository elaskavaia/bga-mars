<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** Amazonis has its own Venus board: up to 33%, 1% per step after 30%, bonuses at 8% (card), 16% (colony) and 22% (rating) */
final class Campaign_VenusAmazonisTest extends AbstractCampaignTestCase {
    private const AIR_SCRAPPING = "card_stanproj_9";
    private const APHRODITE = "card_corp_14";
    private const SPIN_OFF_DEPARTMENT = "card_main_C41";
    private const GHG_IMPORT = "card_main_228";
    private const TERRAFORMED_AMAZONIS = ["o" => 18, "t" => 14, "w" => 11];

    public static function provideSteps(): array {
        return [
            "below 30%" => [24, 2, 28, 2],
            "to 30%" => [28, 1, 30, 1],
            "over 30%" => [28, 3, 32, 3],
            "after 30%" => [30, 1, 31, 1],
            "to the maximum" => [30, 3, 33, 3],
            "over the maximum" => [28, 6, 33, 4],
            "with the bonus at 22% to the maximum" => [16, 10, 33, 10 + 1],
        ];
    }

    #[DataProvider("provideSteps")]
    public function testSteps(int $venus, int $steps, int $expected, int $rating): void {
        $this->start(self::APHRODITE);
        $this->setTrackers(["v" => $venus]);
        $this->runOperation("{$steps}v");

        $this->assertTracker($expected, "v");
        $this->assertTrackers(self::FIRST, ["tr" => 20 + $rating, "m" => 100 + 2 * min($steps, $rating)]);
    }

    public function testNothingAtTheMaximum(): void {
        $this->start();
        $this->setTrackers(["v" => 33]);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->respond(self::FIRST, "v"); // asks because it is wasted
        $this->assertTracker(33, "v");
        $this->assertTrackers(self::FIRST, ["tr" => 20]);
    }

    public function testColonyAt16Percent(): void {
        $this->start(options: ["colonies" => 1]);
        $this->setTrackers(["v" => 14]);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->assertNoButtonToSkipColony();
        $colony = $this->getTargets(self::FIRST, "colony")[0];
        $this->respond(self::FIRST, "colony", $colony);

        $this->assertCount(1, $this->game->tokens->getTokensOfTypeInLocation("marker_" . self::FIRST, $colony));
        $this->assertTrackers(self::FIRST, ["tr" => 21]);
    }

    /** The colony has to be built, so without a place for it Venus cannot go to 16% */
    public function testOnlyUndoWithoutFreePlaceForColonyAt16Percent(): void {
        $this->startWithoutFreePlaceForColony();
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->assertSame([], $this->getTargets(self::FIRST, "colony"));
        $this->assertNoButtonToSkipColony();

        $this->driver->undo();
        $this->assertTracker(14, "v");
        $this->assertAwaited([self::FIRST]);
    }

    /** With the draw first there would be no undo when the colony turns out to be impossible */
    public function testNoDrawBeforeImpossibleColony(): void {
        $this->startWithoutFreePlaceForColony([self::SPIN_OFF_DEPARTMENT]);
        $barriers = $this->driver->getBarrierCount();
        $this->game->tokens->moveToken(self::GHG_IMPORT, "hand_" . self::FIRST);
        $this->respond(self::FIRST, "card", self::GHG_IMPORT);
        $this->assertRefusedWith(self::FIRST, "counter('cost>=20'):draw", []);
        $this->respond(self::FIRST, "v,3ph");

        $this->assertSame([], $this->getTargets(self::FIRST, "colony"));
        $this->assertSame($barriers, $this->driver->getBarrierCount(), "undo is possible");
    }

    public function testPlayerQuitsWithImpossibleColony(): void {
        $this->startWithoutFreePlaceForColony();
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->quit(self::FIRST);
        $this->assertAwaited([self::SECOND]);
    }

    public function testNoColonyAt16PercentWithoutColonies(): void {
        $this->start();
        $this->setTrackers(["v" => 14]);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->respond(self::FIRST, "skipsec"); // the turn goes on

        $this->assertTracker(16, "v");
        $this->assertTrackers(self::FIRST, ["tr" => 21, "m" => 100 - 15]);
        $this->assertAwaited([self::SECOND]);
    }

    public function testExtraRatingAt22Percent(): void {
        $this->start();
        $this->setTrackers(["v" => 20]);
        $this->respond(self::FIRST, "stan", self::AIR_SCRAPPING);
        $this->assertTrackers(self::FIRST, ["tr" => 22]);
    }

    public static function provideGovernment(): array {
        return ["no colony" => [14, 16], "no rating" => [20, 22], "small step" => [30, 31]];
    }

    #[DataProvider("provideGovernment")]
    public function testWorldGovernment(int $before, int $after): void {
        $this->start(options: ["colonies" => 1, "world_government" => 0]);
        $this->setTrackers(["v" => $before]);
        $this->respond(self::FIRST, "pass");
        $this->respond(self::SECOND, "pass");
        $this->respond(self::FIRST, "v");
        $this->respond(self::FIRST, "confturn");

        $this->assertTracker($after, "v");
        $this->assertTracker(2, "gen", "nothing else to choose");
        $this->assertTrackers(self::FIRST, ["tr" => 20]);
    }

    public static function provideSoloEnd(): array {
        return ["maximum" => [33, true], "one step short" => [32, false]];
    }

    #[DataProvider("provideSoloEnd")]
    public function testSoloNeedsTheWholeScale(int $venus, bool $isWon): void {
        $this->startWith([self::FIRST => ["card_corp_8"]], ["venus" => 1, "world_government" => 1, "map" => 4]);
        $this->respond(self::FIRST, "confnocards");
        $this->setTrackers(["v" => $venus, "gen" => $this->game->getLastGeneration()] + self::TERRAFORMED_AMAZONIS);
        $this->respond(self::FIRST, "pass");
        $this->respond(self::FIRST, "confirm"); // only in Studio, after the scoring
        $this->assertSame($isWon, $this->game->dbGetScore($this->getPlayerId(self::FIRST)) > 0);
    }

    private function start(string $corporation = "card_corp_8", array $options = []): void {
        $options += ["venus" => 1, "world_government" => 1, "map" => 4];
        $this->startWith([self::FIRST => [$corporation, "card_main_1"], self::SECOND => ["card_corp_3", "card_main_84"]], $options);
        $this->setTrackers(["m_" . self::FIRST => 100]);
    }

    private function startWithoutFreePlaceForColony(array $inPlay = []): void {
        $this->start(options: ["colonies" => 1]);
        foreach (array_keys($this->game->tokens->getTokensOfTypeInLocation("card_colo", "display_colonies")) as $colony) {
            $this->game->tokens->moveToken($this->game->createPlayerMarker(self::FIRST), $colony, 0);
        }
        foreach ($inPlay as $card) {
            $this->putInPlay(self::FIRST, $card);
        }
        $this->setTrackers(["v" => 14]);
        $this->driver->loadState($this->driver->saveState()); // undo goes back to here
    }

    private function assertNoButtonToSkipColony(): void {
        [$colony] = array_values($this->driver->getOfferedOperations($this->getPlayerId(self::FIRST)));
        $this->assertSame("colony", $colony["type"]);
        $this->assertArrayNotHasKey("skipname", $colony["args"]);
    }

    private function runOperation(string $type): void {
        $this->game->_setCurrentPlayerId($this->getPlayerId(self::FIRST));
        $this->driver->runStep("debug_op", ["type" => $type]);
    }
}
