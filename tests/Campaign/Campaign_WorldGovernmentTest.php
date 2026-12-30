<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** World Government Terraforming, step 2 of the solar phase, see RULES_VENUS.md */
final class Campaign_WorldGovernmentTest extends AbstractCampaignTestCase {
    private const OPTIONS = ["venus" => 1, "colonies" => 1];
    private const LUNA = "card_colo_9";
    private const ARCTIC_ALGAE = "card_main_23";
    private const NOT_REWARDED = ["tr" => 20, "ph" => 0, "s" => 0];
    /** Ocean area with a bonus of 2 steel */
    private const OCEAN_HEX = "hex_4_1";
    private const NEXT_HEX = "hex_5_1";

    public static function provideParameters(): array {
        return [
            "temperature, passes a bonus" => ["t", -26, -24],
            "oxygen" => ["o", 3, 4],
            "Venus, passes the card" => ["v", 6, 8],
            "Venus, passes the rating" => ["v", 14, 16],
        ];
    }

    #[DataProvider("provideParameters")]
    public function testFirstPlayerRaisesWithoutRewards(string $type, int $before, int $after): void {
        $this->start();
        $this->setTrackers([$type => $before]);
        $this->passAll();
        $this->assertAwaited([self::FIRST], "the first player has not changed yet");
        $this->assertTracker(1, "gen");
        $cards = $this->countHand();
        $this->respond(self::FIRST, $type);
        $this->confirmTurn();

        $this->assertTracker($after, $type);
        $this->assertTrackers(self::FIRST, self::NOT_REWARDED);
        $this->assertSame($cards, $this->countHand());
        $this->assertNextGeneration();
    }

    public function testColoniesAdvanceAfterTheChoice(): void {
        $this->start();
        $this->game->tokens->moveToken(self::LUNA, "display_colonies", 1);
        $this->passAll();
        $this->assertSame(1, (int) $this->game->tokens->getTokenState(self::LUNA));
        $this->respond(self::FIRST, "o");
        $this->confirmTurn();

        $this->assertSame(2, (int) $this->game->tokens->getTokenState(self::LUNA));
    }

    public function testOceanGivesNothingButTriggersCards(): void {
        $this->start();
        $this->putInPlay(self::SECOND, self::ARCTIC_ALGAE);
        $this->placeTile(self::FIRST, "tile_3", self::NEXT_HEX);
        $this->passAll();
        $credits = $this->game->getTrackerValue(self::FIRST, "m");
        $plants = $this->game->getTrackerValue(self::SECOND, "p");
        $this->respond(self::FIRST, "w", self::OCEAN_HEX);
        $this->confirmTurn();

        $this->assertTracker(1, "w");
        $this->assertStringStartsWith("tile_3_", $this->game->tokens->getTokenOnLocation(self::OCEAN_HEX)["key"]);
        $this->assertTrackers(self::FIRST, ["m" => $credits] + self::NOT_REWARDED);
        $this->assertTrackers(self::SECOND, ["p" => $plants + 2], "Arctic Algae");
        $this->assertNextGeneration();
    }

    public function testVenusTriggersAphrodite(): void {
        $this->start();
        $this->putInPlay(self::SECOND, "card_corp_14");
        $this->passAll();
        $credits = $this->game->getTrackerValue(self::SECOND, "m");
        $this->respond(self::FIRST, "v");
        $this->confirmTurn();

        $this->assertTrackers(self::SECOND, ["m" => $credits + 2]);
        $this->assertTrackers(self::FIRST, self::NOT_REWARDED);
        $this->assertNextGeneration();
    }

    public function testOceanAt0DegreesIsPlacedWithoutRewards(): void {
        $this->start();
        $this->setTrackers(["t" => -2]);
        $this->passAll();
        $this->respond(self::FIRST, "t");
        $this->respond(self::FIRST, "w", self::OCEAN_HEX);
        $this->confirmTurn();

        $this->assertTracker(1, "w");
        $this->assertTrackers(self::FIRST, self::NOT_REWARDED);
        $this->assertNextGeneration();
    }

    public function testNoOceanAt0DegreesWhenAllArePlaced(): void {
        $this->start();
        $this->setTrackers(["t" => -2, "w" => 9]);
        $this->passAll();
        $this->respond(self::FIRST, "t");
        $this->confirmTurn();

        $this->assertTracker(9, "w");
        $this->assertNextGeneration();
    }

    public function testTemperatureStepAt8PercentOxygen(): void {
        $this->start();
        $this->setTrackers(["o" => 7, "t" => -26]);
        $this->passAll();
        $this->respond(self::FIRST, "o");
        $this->confirmTurn();

        $this->assertTracker(-24, "t");
        $this->assertTrackers(self::FIRST, self::NOT_REWARDED);
    }

    public function testOnlyParametersBelowMaximumAreOffered(): void {
        $this->start();
        $this->setTrackers(["t" => 8, "v" => 30]);
        $this->passAll();

        $offered = array_column($this->driver->getOfferedOperations($this->getPlayerId(self::FIRST)), "type");
        $this->assertSame(["o", "w"], array_values($offered));
    }

    public function testNoChoiceWhenOneParameterIsLeft(): void {
        $this->start();
        $this->setTrackers(["o" => 13, "v" => 30] + self::TERRAFORMED);
        $this->passAll();
        $this->confirmTurn();

        $this->assertTracker(14, "o");
        $this->assertNextGeneration();
    }

    public function testLastOceanStillNeedsAPlaceAndConfirmation(): void {
        $this->start();
        $this->setTrackers(["w" => 8, "v" => 30] + self::TERRAFORMED);
        $this->passAll();
        $this->respond(self::FIRST, "w", self::OCEAN_HEX);
        $this->assertTracker(1, "gen");
        $this->confirmTurn();

        $this->assertTracker(9, "w");
        $this->assertNextGeneration();
    }

    public function testFirstPlayerWhoPassesLastCanUndoOnlyTheChoice(): void {
        $this->start();
        $this->respond(self::FIRST, "fund", "award_1");
        $this->respond(self::FIRST, "skipsec");
        $this->respond(self::SECOND, "pass");
        $this->respond(self::FIRST, "pass");
        $this->respond(self::FIRST, "o");
        $this->driver->undo();
        $this->assertTracker(0, "o", "back to the choice, not to the pass");
        $this->respond(self::FIRST, "v");
        $this->confirmTurn();

        $this->assertTracker(2, "v");
        $this->assertNextGeneration();
    }

    public function testChoiceCanBeUndone(): void {
        $this->start();
        $this->passAll();
        $this->respond(self::FIRST, "o");
        $this->driver->undo();
        $this->assertTracker(0, "o");
        $this->respond(self::FIRST, "v");
        $this->confirmTurn();

        $this->assertTracker(0, "o");
        $this->assertTracker(2, "v");
    }

    public function testNoConfirmationWhenThePlayerTurnedItOff(): void {
        $this->start();
        $this->game->userPrefs[$this->getPlayerId(self::FIRST)][MA_PREF_CONFIRM_TURN] = 0;
        $this->passAll();
        $this->respond(self::FIRST, "o");

        $this->assertTracker(1, "o");
        $this->assertNextGeneration();
    }

    public function testGameEndsBeforeWorldGovernment(): void {
        $this->start();
        $this->setTrackers(["v" => 10] + self::TERRAFORMED);
        $this->passAll();
        $this->respond(self::SECOND, "confirm"); // only in Studio, after the scoring

        $this->assertTrue($this->driver->isOver());
        $this->assertTracker(10, "v");
    }

    public function testVariantWithoutWorldGovernment(): void {
        $this->start(["world_government" => 1]);
        $this->passAll();
        $this->assertNextGeneration();
    }

    public function testNothingIsRaisedWhenTheStartingPlayerLeftBefore(): void {
        $this->start();
        $this->respond(self::FIRST, "pass");
        $this->quit(self::FIRST);
        $this->respond(self::SECOND, "pass");
        $this->runZombies();

        $this->assertNothingIsRaised();
    }

    public function testNothingIsRaisedWhenTheActivePlayerLeftToo(): void {
        $picks = [self::FIRST => ["card_corp_8"], self::SECOND => ["card_corp_3"], self::THIRD => ["card_corp_4"]];
        $this->startWith($picks, self::OPTIONS);
        foreach (array_keys($picks) as $color) {
            $this->respond($color, "confnocards");
        }
        $this->respond(self::FIRST, "pass");
        $this->quit(self::FIRST);
        $this->respond(self::SECOND, "pass");
        $this->quit(self::THIRD);

        $this->assertNothingIsRaised();
    }

    public function testNothingIsRaisedWhenThePlayerLeavesDuringTheChoice(): void {
        $this->start();
        $this->passAll();
        $this->quit(self::FIRST);

        $this->assertNothingIsRaised();
    }

    public function testOxygenRaisesTemperatureThatPlacesOcean(): void {
        $this->start();
        $this->setTrackers(["o" => 7, "t" => -2]);
        $this->passAll();
        $this->respond(self::FIRST, "o");
        $this->respond(self::FIRST, "w", self::OCEAN_HEX);
        $this->confirmTurn();

        $this->assertTracker(0, "t");
        $this->assertTracker(1, "w");
        $this->assertTrackers(self::FIRST, self::NOT_REWARDED);
        $this->assertNextGeneration();
    }

    public function testVenusGoesUpByItselfInSoloWhenMarsIsDone(): void {
        $this->startWith([self::FIRST => ["card_corp_8"]], ["venus" => 1]);
        $this->respond(self::FIRST, "confnocards");
        $this->setTrackers(["v" => 10] + self::TERRAFORMED);
        $this->respond(self::FIRST, "pass");
        $this->confirmTurn();

        $this->assertTracker(12, "v");
        $this->assertTracker(2, "gen");
    }

    public function testNothingToChooseWhenAllIsDoneInSolo(): void {
        $this->startWith([self::FIRST => ["card_corp_8"]], ["venus" => 1]);
        $this->respond(self::FIRST, "confnocards");
        $this->setTrackers(["v" => 30] + self::TERRAFORMED);
        $this->respond(self::FIRST, "pass");
        $logs = array_column($this->driver->getNotifications($this->getPlayerId(self::FIRST)), "log");
        $this->assertCount(1, preg_grep("/nothing to increase/", $logs));
        $this->confirmTurn();

        $this->assertTracker(2, "gen");
        $this->assertAwaited([self::FIRST], "research");
    }

    private function start(array $options = []): void {
        $this->startWith([self::FIRST => ["card_corp_8"], self::SECOND => ["card_corp_3"]], $options + self::OPTIONS);
        $this->respond(self::FIRST, "confnocards");
        $this->respond(self::SECOND, "confnocards");
    }

    private function passAll(): void {
        $this->respond(self::FIRST, "pass");
        $this->respond(self::SECOND, "pass");
    }

    private function confirmTurn(): void {
        $this->respond(self::FIRST, "confturn");
    }

    private function countHand(): int {
        return $this->game->tokens->countTokensInLocation("hand_" . self::FIRST);
    }

    private function assertNothingIsRaised(): void {
        foreach (["t" => -30, "o" => 0, "w" => 0, "v" => 0] as $type => $value) {
            $this->assertTracker($value, $type);
        }
        $this->assertTracker(2, "gen");
        $this->assertAwaited([self::SECOND], "research");
        $this->assertLocation("tableau_" . self::SECOND, "starting_player");
    }

    private function assertNextGeneration(): void {
        $this->assertTracker(2, "gen");
        $this->assertAwaited([self::FIRST, self::SECOND], "research");
        $this->assertLocation("tableau_" . self::SECOND, "starting_player");
    }
}
