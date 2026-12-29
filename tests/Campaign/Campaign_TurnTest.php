<?php

declare(strict_types=1);

/** One generation of the base game: setup, both actions of a turn, passing, production and research. */
final class Campaign_TurnTest extends AbstractCampaignTestCase {
    /** 42 MC, 1 titanium production, and 1 MC production for every Jovian tag in play including its own */
    private const SATURN_SYSTEMS = "card_corp_8";
    /** 36 MC, 3 plants, 2 plant production */
    private const ECOLINE = "card_corp_3";
    /** Costs 8, Building and Jovian tags, at most 5% oxygen, no immediate effect */
    private const COLONIZER_TRAINING_CAMP = "card_main_1";
    /** Requires 8% oxygen */
    private const HERBIVORES = "card_main_147";
    private const AQUIFER = "card_stanproj_4";
    /** Reserved for ocean, gives 2 steel */
    private const OCEAN_HEX = "hex_4_1";
    /** No bonus: with a card there is no "confturn", a draw cannot be undone */
    private const OTHER_OCEAN_HEX = "hex_7_1";

    protected function setUp(): void {
        parent::setUp();
        $this->startWith([
            self::FIRST => [self::SATURN_SYSTEMS, self::COLONIZER_TRAINING_CAMP, self::HERBIVORES],
            self::SECOND => [self::ECOLINE],
        ]);
        $this->respond(self::SECOND, "confnocards"); // asks twice when no cards are bought
    }

    public function testSetupGivesCorporationAndSellsCards(): void {
        $this->assertTrackers(self::FIRST, ["m" => 42 - 2 * 3, "pu" => 1, "pm" => 1, "tr" => 20], "each card costs 3");
        $this->assertTrackers(self::SECOND, ["m" => 36, "p" => 3, "pp" => 2, "tr" => 20], "no cards bought");
        $this->assertLocation("tableau_" . self::FIRST, self::SATURN_SYSTEMS);
        $this->assertLocation("hand_" . self::FIRST, self::HERBIVORES);
        $this->assertSame(0, $this->game->tokens->countTokensInLocation("draw_%"), "cards not bought are gone");
        $this->assertAwaited([self::FIRST], "the starting player begins");
    }

    public function testPlayedCardIsPaidAndTriggersCorporation(): void {
        $this->respond(self::FIRST, "card", self::COLONIZER_TRAINING_CAMP);

        $this->assertLocation("tableau_" . self::FIRST, self::COLONIZER_TRAINING_CAMP);
        $this->assertTrackers(self::FIRST, ["m" => 36 - 8, "pm" => 2, "tagJovian" => 2, "tagBuilding" => 1]);
    }

    public function testCardWithoutItsRequirementIsRefused(): void {
        $this->assertSame([self::COLONIZER_TRAINING_CAMP], $this->getTargets(self::FIRST, "card"));

        $this->assertRefused(self::FIRST, "card", self::HERBIVORES);
        $this->assertLocation("hand_" . self::FIRST, self::HERBIVORES);
        $this->assertTrackers(self::FIRST, ["m" => 36]);
    }

    public function testAquiferPlacesOceanForTerraformRatingAndBonus(): void {
        $this->respond(self::FIRST, "stan", self::AQUIFER);
        $this->respond(self::FIRST, "w", self::OCEAN_HEX);

        $this->assertCount(1, $this->game->tokens->getTokensOfTypeInLocation("tile_3", self::OCEAN_HEX));
        $this->assertSame(1, (int) $this->game->tokens->getTokenState("tracker_w"));
        $this->assertTrackers(self::FIRST, ["m" => 36 - 18, "tr" => 21, "s" => 2]);
    }

    public function testTurnPassesAfterTwoActionsOrASkip(): void {
        $this->respond(self::FIRST, "card", self::COLONIZER_TRAINING_CAMP);
        $this->assertAwaited([self::FIRST], "the second action");
        $this->respond(self::FIRST, "skipsec");
        $this->assertAwaited([self::SECOND]);

        foreach ([self::OCEAN_HEX, self::OTHER_OCEAN_HEX] as $hex) {
            $this->assertAwaited([self::SECOND]);
            $this->respond(self::SECOND, "stan", self::AQUIFER);
            $this->respond(self::SECOND, "w", $hex);
        }
        $this->respond(self::SECOND, "confturn");
        $this->assertAwaited([self::FIRST], "both actions are used");
    }

    public function testGenerationEndsWithProductionAndResearch(): void {
        $this->game->tokens->setTokenState("tracker_e_" . self::FIRST, 3);
        $this->respond(self::FIRST, "pass");
        $this->assertSame(1, (int) $this->game->tokens->getTokenState("tracker_gen"), "the other player still plays");
        $this->respond(self::SECOND, "pass");

        $this->assertSame(2, (int) $this->game->tokens->getTokenState("tracker_gen"));
        $this->assertTrackers(self::FIRST, ["m" => 36 + 20 + 1, "u" => 1, "e" => 0, "h" => 3], "energy turns into heat");
        $this->assertTrackers(self::SECOND, ["m" => 36 + 20, "p" => 3 + 2]);
        $this->assertLocation("tableau_" . self::SECOND, "starting_player");

        $this->assertAwaited([self::FIRST, self::SECOND], "research is simultaneous");
        $cards = $this->getTargets(self::FIRST, "buycard");
        $this->assertCount(4, $cards);
        $this->respond(self::FIRST, "buycard", [$cards[0]]);
        $this->skip(self::SECOND, "buycard");

        $this->assertLocation("hand_" . self::FIRST, $cards[0]);
        $this->assertLocation("discard_main", $cards[1]);
        $this->assertTrackers(self::FIRST, ["m" => 57 - 3]);
        $this->assertTrackers(self::SECOND, ["m" => 56]);
        $this->assertAwaited([self::SECOND], "the new starting player begins");
    }
}
