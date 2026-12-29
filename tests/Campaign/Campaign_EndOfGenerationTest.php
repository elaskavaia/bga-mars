<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** What happens between the last pass and research, with Colonies. */
final class Campaign_EndOfGenerationTest extends AbstractCampaignTestCase {
    private const PICKS = [
        self::FIRST => ["card_corp_8"],
        self::SECOND => ["card_corp_3"],
        self::THIRD => ["card_corp_7"],
    ];
    private const LUNA = "card_colo_9";
    private const CALLISTO = "card_colo_3";
    /** Not in play until there is a card that holds floaters */
    private const TITAN = "card_colo_6";

    protected function setUp(): void {
        parent::setUp();
        $this->startWith(self::PICKS, ["colonies" => 1]);
        foreach (array_keys(self::PICKS) as $color) {
            $this->respond($color, "confnocards");
        }
        foreach ([self::LUNA => 1, self::CALLISTO => 6, self::TITAN => -1] as $colony => $level) {
            $this->game->tokens->moveToken($colony, "display_colonies", $level);
        }
    }

    public function testColoniesAdvanceAndFleetsReturn(): void {
        $this->setTrackers(["m_" . self::FIRST => 9]);
        $this->respond(self::FIRST, "trade", self::LUNA);
        $this->assertTrackers(self::FIRST, ["m" => 2], "paid 9, Luna gives 2 at level 1");
        $fleet = array_key_first($this->game->tokens->getTokensOfTypeInLocation("fleet_" . self::FIRST));
        $this->assertLocation(self::LUNA, $fleet);
        $this->assertSame(0, $this->getLevel(self::LUNA), "back to the start after a trade");
        $this->respond(self::FIRST, "skipsec");

        $this->passAll([self::SECOND, self::THIRD, self::FIRST]);

        $this->assertLocation("colo_fleet", $fleet);
        $this->assertSame(1, $this->getLevel(self::LUNA));
        $this->assertSame(6, $this->getLevel(self::CALLISTO), "at the end of the track");
        $this->assertSame(-1, $this->getLevel(self::TITAN), "not in play");
    }

    public function testStepsAreInOrder(): void {
        $this->setTrackers(["e_" . self::FIRST => 1]);
        $playerId = $this->getPlayerId(self::FIRST);
        $before = count($this->driver->getNotifications($playerId));
        $this->passAll([self::FIRST, self::SECOND, self::THIRD]);

        $steps = ["heat transfer", "Trade income level", "is starting player for this generation", "New generation"];
        $found = [];
        foreach (array_slice($this->driver->getNotifications($playerId), $before) as $notif) {
            array_push($found, ...array_filter($steps, fn($step) => str_contains($notif["log"], $step)));
        }
        $this->assertSame($steps, array_values(array_unique($found)));
    }

    public function testStartingPlayerGoesAround(): void {
        foreach ([self::FIRST, self::SECOND, self::THIRD] as $index => $color) {
            $this->assertAwaited([$color]);
            $this->assertTracker($index + 1, "gen");
            $colors = array_keys(self::PICKS);
            $this->passAll([...array_slice($colors, $index), ...array_slice($colors, 0, $index)]);
            $this->skipResearch();
        }
        $this->assertAwaited([self::FIRST]);
        $this->assertLocation("tableau_" . self::FIRST, "starting_player");
    }

    public function testNoColonyProductionAfterLastGeneration(): void {
        $this->setTrackers(["o" => 14, "t" => 8, "w" => 9]);
        $this->passAll([self::FIRST, self::SECOND, self::THIRD]);

        $this->assertSame(1, $this->getLevel(self::LUNA));
        $this->assertLocation("tableau_" . self::FIRST, "starting_player");
        $this->assertTracker(1, "gen");
    }

    public static function provideOneStepShort(): array {
        return ["oxygen" => [["o" => 13]], "temperature" => [["t" => 6]], "oceans" => [["w" => 8]]];
    }

    #[DataProvider("provideOneStepShort")]
    public function testGameContinuesUntilAllParametersAreAtMaximum(array $parameter): void {
        $this->setTrackers($parameter + ["o" => 14, "t" => 8, "w" => 9]);
        $this->passAll([self::FIRST, self::SECOND, self::THIRD]);

        $this->assertTracker(2, "gen");
        $this->assertAwaited(array_keys(self::PICKS), "research");
    }

    private function getLevel(string $colony): int {
        return (int) $this->game->tokens->getTokenState($colony);
    }

    private function passAll(array $colors): void {
        foreach ($colors as $color) {
            $this->respond($color, "pass");
        }
    }

    private function skipResearch(): void {
        foreach (array_keys(self::PICKS) as $color) {
            $this->skip($color, "buycard");
        }
    }
}
