<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** Which cards are in the game for the options that change them. */
final class Campaign_DecksTest extends AbstractCampaignTestCase {
    private const BASIC = ["main Basic" => 137, "corp Basic" => 10];
    private const CORPORATE = ["main Corporate" => 71, "corp Corporate" => 2];
    private const PRELUDE = ["main Prelude" => 7, "prelude Prelude" => 35];
    private const COLONIES = ["main Colonies" => 49];
    private const VENUS = ["main Venus" => 49];

    public static function provideOptions(): array {
        $corporateEra = self::BASIC + self::CORPORATE;
        $expansions = self::PRELUDE + self::COLONIES + ["corp Prelude" => 5, "corp Colonies" => 5];
        return [
            "standard game" => [2, ["corporate_era" => 0], self::BASIC],
            "standard game with expansions" => [2, ["corporate_era" => 0, "prelude" => 1, "colonies" => 1], self::BASIC + $expansions],
            "prelude and colonies" => [2, ["prelude" => 1, "colonies" => 1], $corporateEra + $expansions],
            "corporate era" => [2, [], $corporateEra],
            "solo is always corporate era" => [1, ["corporate_era" => 0], $corporateEra],
            "prelude" => [2, ["prelude" => 1], $corporateEra + self::PRELUDE + ["corp Prelude" => 5]],
            "prelude without corporations" => [2, ["prelude" => 1, "prelude_corps" => 1], $corporateEra + self::PRELUDE],
            "colonies" => [2, ["colonies" => 1], $corporateEra + self::COLONIES + ["corp Colonies" => 5]],
            "colonies without corporations" => [2, ["colonies" => 1, "colonies_corps" => 1], $corporateEra + self::COLONIES],
            "venus" => [2, ["venus" => 1], $corporateEra + self::VENUS + ["corp Venus" => 5]],
            "venus without corporations" => [2, ["venus" => 1, "venus_corps" => 1], $corporateEra + self::VENUS],
            "all expansions, only venus without corporations" => [
                2,
                ["prelude" => 1, "colonies" => 1, "venus" => 1, "venus_corps" => 1],
                $corporateEra + $expansions + self::VENUS
            ],
        ];
    }

    /** @param array $expected number of cards by type and deck */
    #[DataProvider("provideOptions")]
    public function testCardsInGame(int $playersNumber, array $options, array $expected): void {
        $this->driver->start($playersNumber, $options);
        $actual = [];
        foreach (["main", "corp", "prelude"] as $type) {
            foreach ($this->game->tokens->getTokensOfTypeInLocation("card_{$type}_") as $card => $info) {
                if ($info["location"] != "limbo") {
                    $deck = "$type " . $this->game->getRulesFor($card, "deck");
                    $actual[$deck] = ($actual[$deck] ?? 0) + 1;
                }
            }
        }
        $this->assertEquals($expected, $actual);
    }

    public static function provideStandardProjects(): array {
        return [
            "base" => [2, [], [1, 2, 3, 4, 5, 6]],
            "colonies" => [2, ["colonies" => 1], [1, 2, 3, 4, 5, 6, 8]],
            "solo goal does not matter for two players" => [2, ["solo_flavour" => 1], [1, 2, 3, 4, 5, 6]],
            "solo" => [1, [], [1, 2, 3, 4, 5, 6]],
            "venus" => [2, ["venus" => 1], [1, 2, 3, 4, 5, 6, 9]],
            "solo with rating 63" => [1, ["solo_flavour" => 1], [1, 2, 3, 4, 5, 6, 7]],
        ];
    }

    #[DataProvider("provideStandardProjects")]
    public function testStandardProjects(int $playersNumber, array $options, array $expected): void {
        $this->driver->start($playersNumber, $options);
        $actual = array_keys($this->game->tokens->getTokensOfTypeInLocation("card_stanproj_"));
        $this->assertEqualsCanonicalizing(array_map(fn($number) => "card_stanproj_$number", $expected), $actual);
    }

    public function testBoardIsTheSameWithAllExpansions(): void {
        $this->driver->start(2, ["prelude" => 1, "colonies" => 1]);
        $this->assertCount(5, $this->game->tokens->getTokensOfTypeInLocation("milestone_"));
        $this->assertCount(5, $this->game->tokens->getTokensOfTypeInLocation("award_"));
        $this->assertCount(61 + 3, array_filter(array_keys($this->game->getPlanetMap()), fn($hex) => str_starts_with($hex, "hex_")));
        $parameters = array_keys($this->game->tokens->getTokensInLocation("params"));
        $this->assertEqualsCanonicalizing(["tracker_o", "tracker_t", "tracker_w", "tracker_gen"], $parameters);
    }
}
