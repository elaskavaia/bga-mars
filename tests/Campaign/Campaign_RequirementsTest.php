<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** Requirements of project cards, and the cards that bend them. */
final class Campaign_RequirementsTest extends AbstractCampaignTestCase {
    /** Global requirements are +2 or -2 steps */
    private const INVENTRIX = "card_corp_6";
    private const ECOLINE = "card_corp_3";
    /** Venus requirements are +2 or -2 steps, one step is 2% */
    private const MORNING_STAR = "card_corp_17";
    /** The same for the next card this generation */
    private const SPECIAL_DESIGN = "card_main_206";
    /** At least 4% oxygen */
    private const WORMS = "card_main_130";
    /** At most 5% oxygen */
    private const COLONIZER_TRAINING_CAMP = "card_main_1";
    /** At least 4 degrees */
    private const FARMING = "card_main_118";
    /** At most -18 degrees */
    private const ARCHAEBACTERIA = "card_main_42";
    /** At least 4 oceans */
    private const GREAT_DAM = "card_main_136";
    /** At most 3 oceans */
    private const DUST_SEALS = "card_main_119";
    /** At least 12% Venus */
    private const STRATOSPHERIC_BIRDS = "card_main_249";
    /** At most 14% Venus */
    private const ROTATOR_IMPACTS = "card_main_243";
    /** At least 2 Venus tags */
    private const VENUS_GOVERNOR = "card_main_255";
    /** At least 3 science tags */
    private const GENE_REPAIR = "card_main_91";
    /** A plant, a microbe and an animal tag */
    private const ADVANCED_ECOSYSTEMS = "card_main_135";

    public static function provideGlobalRequirements(): array {
        return [
            "oxygen min" => [self::WORMS, "o", 4, 1, -1],
            "oxygen max" => [self::COLONIZER_TRAINING_CAMP, "o", 5, 1, 1],
            "temperature min" => [self::FARMING, "t", 4, 2, -1],
            "temperature max" => [self::ARCHAEBACTERIA, "t", -18, 2, 1],
            "oceans min" => [self::GREAT_DAM, "w", 4, 1, -1],
            "oceans max" => [self::DUST_SEALS, "w", 3, 1, 1],
        ];
    }

    /** @param int $direction where the requirement is not met */
    #[DataProvider("provideGlobalRequirements")]
    public function testGlobalRequirement(string $card, string $parameter, int $limit, int $step, int $direction): void {
        $this->start(self::ECOLINE);
        $this->assertLastPlayable($limit, $card, $parameter, $step * $direction);
    }

    #[DataProvider("provideGlobalRequirements")]
    public function testInventrixBendsItTwoSteps(string $card, string $parameter, int $limit, int $step, int $direction): void {
        $this->start(self::INVENTRIX);
        $this->assertLastPlayable($limit + 2 * $step * $direction, $card, $parameter, $step * $direction);
    }

    public function testInventrixDoesNotBendTagRequirement(): void {
        $this->start(self::INVENTRIX);
        $this->assertTrackers(self::FIRST, ["pdelta" => 2, "tagScience" => 1]);
        $this->assertSame(MA_ERR_PREREQ, $this->game->precondition(self::FIRST, self::GENE_REPAIR));
    }

    public function testWildTagCountsForTagRequirement(): void {
        $this->start(self::ECOLINE);
        $this->setTrackers(["tagScience_" . self::FIRST => 2]);
        $this->assertSame(MA_ERR_PREREQ, $this->game->precondition(self::FIRST, self::GENE_REPAIR));

        $this->setTrackers(["tagWild_" . self::SECOND => 1]);
        $this->assertSame(MA_ERR_PREREQ, $this->game->precondition(self::FIRST, self::GENE_REPAIR), "it belongs to the other player");

        $this->setTrackers(["tagWild_" . self::FIRST => 1]);
        $this->assertSame(MA_OK, $this->game->precondition(self::FIRST, self::GENE_REPAIR));
    }

    public static function provideDifferentTags(): array {
        return [
            "one of each" => [["Plant" => 1, "Microbe" => 1, "Animal" => 1], true],
            "one is missing" => [["Plant" => 1, "Microbe" => 1], false],
            "the same tag does not count again" => [["Plant" => 3, "Microbe" => 1], false],
            "a wild tag is one of them" => [["Plant" => 1, "Microbe" => 1, "Wild" => 1], true],
            "a wild tag is only one of them" => [["Plant" => 1, "Wild" => 1], false],
            "a wild tag does not help the same tag" => [["Plant" => 5, "Wild" => 1], false],
            "2 wild tags are two of them" => [["Animal" => 1, "Wild" => 2], true],
            "only 2 wild tags" => [["Wild" => 2], false],
            "only 3 wild tags" => [["Wild" => 3], true],
        ];
    }

    #[DataProvider("provideDifferentTags")]
    public function testAdvancedEcosystemsNeedsDifferentTags(array $tags, bool $isMet): void {
        $this->start(self::INVENTRIX); // it does not bend this
        $this->setTrackers(["tagWild_" . self::SECOND => 3]);
        foreach ($tags as $tag => $count) {
            $this->setTrackers(["tag{$tag}_" . self::FIRST => $count]);
        }
        $this->assertSame($isMet ? MA_OK : MA_ERR_PREREQ, $this->game->precondition(self::FIRST, self::ADVANCED_ECOSYSTEMS));
    }

    public function testSpecialDesignBendsOnlyTheNextCard(): void {
        $this->start(self::ECOLINE, [self::SPECIAL_DESIGN, self::WORMS, self::GREAT_DAM]);
        $this->setTrackers(["m_" . self::FIRST => 100, "o" => 2, "w" => 2]);
        $this->assertSame([self::SPECIAL_DESIGN], $this->getTargets(self::FIRST, "card"));

        $this->respond(self::FIRST, "card", self::SPECIAL_DESIGN);
        $this->assertEqualsCanonicalizing([self::WORMS, self::GREAT_DAM], $this->getTargets(self::FIRST, "card"));

        $this->respond(self::FIRST, "card", self::GREAT_DAM);
        $this->respond(self::FIRST, "confturn");
        $this->respond(self::SECOND, "pass");
        $this->assertAwaited([self::FIRST]);
        $this->assertSame(MA_ERR_PREREQ, $this->game->precondition(self::FIRST, self::WORMS));
    }

    public function testSpecialDesignEndsWithTheGeneration(): void {
        $this->start(self::ECOLINE, [self::SPECIAL_DESIGN, self::WORMS]);
        $this->setTrackers(["o" => 2]);
        $this->respond(self::FIRST, "card", self::SPECIAL_DESIGN);
        $this->assertSame(MA_OK, $this->game->precondition(self::FIRST, self::WORMS));

        $this->respond(self::FIRST, "skipsec");
        $this->respond(self::SECOND, "pass");
        $this->respond(self::FIRST, "pass");
        $this->skip(self::FIRST, "buycard");
        $this->skip(self::SECOND, "buycard");
        $this->assertTracker(2, "gen");
        $this->assertSame(MA_ERR_PREREQ, $this->game->precondition(self::FIRST, self::WORMS));
    }

    #[DataProvider("provideGlobalRequirements")]
    public function testInventrixAndSpecialDesignAddUp(string $card, string $parameter, int $limit, int $step, int $direction): void {
        $this->start(self::INVENTRIX);
        $this->putInPlay(self::FIRST, self::SPECIAL_DESIGN);
        $this->game->clearEventListenerCache();
        $this->assertLastPlayable($limit + 4 * $step * $direction, $card, $parameter, $step * $direction);
    }

    #[DataProvider("provideGlobalRequirements")]
    public function testMorningStarDoesNotBendOtherParameters(string $card, string $parameter, int $limit, int $step, int $direction): void {
        $this->start(self::MORNING_STAR, venus: true);
        $this->assertLastPlayable($limit, $card, $parameter, $step * $direction);
    }

    public static function provideVenusRequirements(): array {
        return ["min" => [self::STRATOSPHERIC_BIRDS, 12, -2], "max" => [self::ROTATOR_IMPACTS, 14, 2]];
    }

    /** @param int $step where the requirement is not met */
    #[DataProvider("provideVenusRequirements")]
    public function testMorningStarBendsVenus(string $card, int $limit, int $step): void {
        $this->start(self::MORNING_STAR, venus: true);
        $this->assertLastPlayable($limit + 2 * $step, $card, "v", $step);

        $this->putInPlay(self::FIRST, self::SPECIAL_DESIGN);
        $this->game->clearEventListenerCache();
        $this->assertLastPlayable($limit + 4 * $step, $card, "v", $step);

        $this->setTrackers(["pdelta_" . self::FIRST => 2]); // Adaptation Technology
        $this->assertLastPlayable($limit + 6 * $step, $card, "v", $step);
    }

    public function testMorningStarIsOnlyForItsOwner(): void {
        $this->start(self::MORNING_STAR, venus: true);
        $this->setTrackers(["v" => 8]);
        $this->assertSame(MA_OK, $this->game->precondition(self::FIRST, self::STRATOSPHERIC_BIRDS));
        $this->assertSame(MA_ERR_PREREQ, $this->game->precondition(self::SECOND, self::STRATOSPHERIC_BIRDS));
    }

    public function testMorningStarDoesNotBendVenusTags(): void {
        $this->start(self::MORNING_STAR, venus: true);
        $this->assertTrackers(self::FIRST, ["tagVenus" => 1]);
        $this->assertSame(MA_ERR_PREREQ, $this->game->precondition(self::FIRST, self::VENUS_GOVERNOR));
    }

    private function start(string $corporation, array $cards = [self::DUST_SEALS], bool $venus = false): void {
        $this->startWith([self::FIRST => [$corporation, ...$cards], self::SECOND => ["card_corp_8", "card_main_84"]], ["venus" => (int) $venus]);
    }

    private function assertLastPlayable(int $value, string $card, string $parameter, int $step): void {
        $this->setTrackers([$parameter => $value]);
        $this->assertSame(MA_OK, $this->game->precondition(self::FIRST, $card), "$parameter is $value");
        $value += $step;
        $this->setTrackers([$parameter => $value]);
        $this->assertSame(MA_ERR_PREREQ, $this->game->precondition(self::FIRST, $card), "$parameter is $value");
    }
}
