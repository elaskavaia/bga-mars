<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** 5 points for the first place of an award, 2 for the second. Ties are friendly, no second place after a shared first or with 2 players */
final class Campaign_AwardsTest extends AbstractCampaignTestCase {
    private const PICKS = [
        self::FIRST => ["card_corp_8"],
        self::SECOND => ["card_corp_3"],
        self::THIRD => ["card_corp_7"],
        "ffa500" => ["card_corp_4"],
        "773300" => ["card_corp_5"]
    ];
    /** The highest MC production, the only one that can be negative */
    private const BANKER = "award_2";

    public static function provideProductions(): array {
        return [
            "all different" => [[3, 2, 1], [5, 2, 0]],
            "not in turn order" => [[1, 2, 3], [0, 2, 5]],
            "shared first" => [[3, 3, 1], [5, 5, 0]],
            "shared second" => [[3, 2, 2], [5, 2, 2]],
            "all the same" => [[3, 3, 3], [5, 5, 5]],
            "4 players, shared first" => [[3, 3, 1, 1], [5, 5, 0, 0]],
            "5 players, shared second" => [[1, 2, 3, 2, 1], [0, 2, 5, 2, 0]],
            "2 players" => [[3, 1], [5, 0]],
            "2 players, shared" => [[3, 3], [5, 5]],
            // BGA #220957
            "second with 0" => [[3, 0, -1], [5, 2, 0]],
            "shared second with 0" => [[3, 0, 0], [5, 2, 2]],
            "first with 0" => [[-1, 0, -1], [2, 5, 2]],
            "4 players, shared first before 0" => [[3, 3, 0, 0], [5, 5, 0, 0]],
            "5 players, shared second with 0" => [[0, 3, 0, 0, -1], [2, 5, 2, 2, 0]],
            "all with 0" => [[0, 0, 0], [5, 5, 5]],
            "second with a negative count" => [[3, -1, -2], [5, 2, 0]],
            "all negative" => [[-3, -2, -1], [0, 2, 5]],
            "2 players, one with 0" => [[3, 0], [5, 0]],
            "2 players, both with 0" => [[0, 0], [5, 5]],
        ];
    }

    #[DataProvider("provideProductions")]
    public function testPoints(array $productions, array $points): void {
        $picks = array_slice(self::PICKS, 0, count($productions), true);
        $this->startWith($picks);
        $colors = array_map(strval(...), array_keys($picks));
        $playerIds = array_map($this->getPlayerId(...), $colors);
        foreach ($colors as $index => $color) {
            $this->setTrackers(["pm_$color" => $productions[$index]]);
        }

        $table = [];
        $this->game->scoreAward(self::BANKER, $table);
        $this->assertSame($points, array_map(fn($id) => $table[$id]["total"], $playerIds), "in the score table");
        $places = array_map(fn($id) => $table[$id]["details"]["awards"][self::BANKER]["place"] ?? 0, $playerIds);
        $this->assertSame(array_map(fn($count) => [5 => 1, 2 => 2, 0 => 0][$count], $points), $places, "a medal only with points");

        $before = array_map($this->game->dbGetScore(...), $playerIds);
        $this->game->scoreAward(self::BANKER);
        $gained = array_map(fn($id, $score) => $this->game->dbGetScore($id) - $score, $playerIds, $before);
        $this->assertSame($points, $gained, "at the end of the game");
    }
}
