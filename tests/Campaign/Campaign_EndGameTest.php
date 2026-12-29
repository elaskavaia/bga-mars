<?php

declare(strict_types=1);

/** The last generation of a two player game: final production, last greeneries and scoring. */
final class Campaign_EndGameTest extends AbstractCampaignTestCase {
    /** 42 MC */
    private const SATURN_SYSTEMS = "card_corp_8";
    /** 2 plant production, a greenery costs 7 plants */
    private const ECOLINE = "card_corp_3";
    /** Costs 6, 1 VP */
    private const TRANS_NEPTUNE_PROBE = "card_main_84";
    /** Terraform rating of at least 35 */
    private const TERRAFORMER = "milestone_1";
    /** The highest MC production */
    private const BANKER = "award_2";
    private const CITY_HEX = "hex_4_3";
    /** Next to both the city and the greenery of the second player */
    private const LAST_GREENERY_HEX = "hex_4_4";

    protected function setUp(): void {
        parent::setUp();
        $this->startWith([
            self::FIRST => [self::SATURN_SYSTEMS, self::TRANS_NEPTUNE_PROBE],
            self::SECOND => [self::ECOLINE],
        ]);
        $this->respond(self::SECOND, "confnocards");

        $this->setTrackers(["o" => 14, "t" => 8, "w" => 9]);
        $this->setTrackers(["tr_" . self::FIRST => 35, "pm_" . self::FIRST => 2, "pm_" . self::SECOND => 1, "p_" . self::SECOND => 5]);
        $this->placeTile(self::FIRST, "tile_2", self::CITY_HEX);
        $this->placeTile(self::FIRST, "tile_1", "hex_5_3");
        $this->placeTile(self::SECOND, "tile_1", "hex_3_3");
    }

    public function testLastGreeneryIsPlacedAfterFinalProduction(): void {
        $this->playLastGeneration();
        $this->assertAwaited([self::SECOND], "only this player has enough plants, and only after production");
        $this->placeLastGreenery();
        $this->finish();

        $this->assertSame(1, (int) $this->game->tokens->getTokenState("tracker_gen"), "no next generation");
        $this->assertTrackers(self::SECOND, ["p" => 1, "tr" => 20], "a plant from the hex, no rating at maximum oxygen");
    }

    public function testFinalScoring(): void {
        $this->playLastGeneration();
        $this->placeLastGreenery();
        $this->finish();

        $this->assertScore(self::FIRST, [
            "tr" => 35,
            "awards" => 5,
            "milestones" => 5,
            "cities" => 3, // greeneries of all players count
            "greeneries" => 1,
            "cards" => 1,
        ]);
        $this->assertScore(self::SECOND, [
            "tr" => 20,
            "awards" => 0, // no second place with two players
            "milestones" => 0,
            "cities" => 0,
            "greeneries" => 2,
            "cards" => 0,
        ]);
    }

    public function testLastGreeneryCanBeDeclined(): void {
        $this->playLastGeneration();
        $this->respond(self::SECOND, "nolastforest");
        $this->finish();

        $this->assertSame(20 + 1, $this->game->dbGetScore($this->getPlayerId(self::SECOND)));
    }

    private function playLastGeneration(): void {
        $this->respond(self::FIRST, "card", self::TRANS_NEPTUNE_PROBE);
        $this->respond(self::FIRST, "claim", self::TERRAFORMER);
        $this->respond(self::FIRST, "confturn");
        $this->respond(self::SECOND, "pass");
        $this->respond(self::FIRST, "fund", self::BANKER);
        $this->respond(self::FIRST, "skipsec");
        $this->respond(self::FIRST, "pass");
    }

    private function placeLastGreenery(): void {
        $this->respond(self::SECOND, "convp");
        $this->respond(self::SECOND, "forest", self::LAST_GREENERY_HEX);
    }

    private function finish(): void {
        $this->respond(self::SECOND, "confirm"); // only in Studio, after the scoring
        $this->assertTrue($this->driver->isOver());
    }

    /** @param array $states by tracker name without the prefix */
    private function setTrackers(array $states): void {
        foreach ($states as $name => $state) {
            $this->game->tokens->setTokenState("tracker_$name", $state);
        }
    }

    private function placeTile(string $color, string $type, string $hex): void {
        $tile = $this->game->tokens->getTokenOfTypeInLocation("{$type}_", "limbo");
        $this->game->tokens->moveToken($tile["key"], $hex, $this->game->getPlayerNoById($this->getPlayerId($color)));
    }

    /** @param array $expected by category of the score summary */
    private function assertScore(string $color, array $expected): void {
        $playerId = $this->getPlayerId($color);
        $actual = $this->game->scoreAllTable()[$playerId]["total_details"];
        $this->assertEquals($expected, $actual);
        $this->assertSame(array_sum($expected), $this->game->dbGetScore($playerId), "the score on BGA");
    }
}
