<?php

declare(strict_types=1);

/** Cards of Venus Next that have an operation of their own */
final class Campaign_VenusCardsTest extends AbstractCampaignTestCase {
    private const COMET_FOR_VENUS = "card_main_218";
    private const CORRODER_SUITS = "card_main_219";
    private const DIRIGIBLES = "card_main_222";
    /** Costs 27, Space and Venus tags */
    private const GIANT_SOLAR_SHADE = "card_main_229";
    /** Has a Venus tag, its action costs 2 */
    private const FLOATING_HABS = "card_main_225";
    private const MAXWELL_BASE = "card_main_238";
    /** Needs a Venus, an Earth and a Jovian tag */
    private const MINING_QUOTA = "card_main_239";
    private const SPONSORED_ACADEMIES = "card_main_247";
    private const FLOATERS_VENUS = "card_main_248";
    private const ANIMALS_VENUS = "card_main_249";
    private const MICROBES_VENUS = "card_main_260";
    /** Costs 12, and a floater */
    private const STRATOSPHERIC_BIRDS = self::ANIMALS_VENUS;
    private const FLOATERS_NO_VENUS = "card_main_C18";

    public function testWildTagIsOnlyOneOfDifferentTags(): void {
        $this->start();
        foreach (["Venus" => 1, "Earth" => 0, "Jovian" => 0, "Wild" => 1] as $tag => $count) $this->setTrackers(["tag{$tag}_" . self::FIRST => $count]);
        $this->assertSame(MA_ERR_PREREQ, $this->game->precondition(self::FIRST, self::MINING_QUOTA));

        $this->setTrackers(["tagJovian_" . self::FIRST => 1]);
        $this->assertSame(MA_OK, $this->game->precondition(self::FIRST, self::MINING_QUOTA));
    }

    public function testCometTakesFromPlayerWithVenusTag(): void {
        $this->start();
        $this->setTrackers(["m_" . self::SECOND => 10, "tagVenus_" . self::SECOND => 1]);
        $this->play(self::COMET_FOR_VENUS);
        $this->assertEqualsCanonicalizing([self::SECOND, "none"], $this->getTargets(self::FIRST, "nm_AnyVenus"), "no Venus tag here");

        $this->respond(self::FIRST, "nm_AnyVenus", self::SECOND);
        $this->assertTracker(2, "v");
        $this->assertTrackers(self::SECOND, ["m" => 6]);
        $this->assertTrackers(self::FIRST, ["m" => 100 - 11], "it is not stolen");
    }

    public function testCometTakesLessWhenThereIsLess(): void {
        $this->start();
        $this->setTrackers(["m_" . self::SECOND => 3, "tagVenus_" . self::SECOND => 1]);
        $this->play(self::COMET_FOR_VENUS);
        $this->respond(self::FIRST, "nm_AnyVenus", self::SECOND);

        $this->assertTrackers(self::SECOND, ["m" => 0]);
    }

    public function testCometIsNotForWildTags(): void {
        $this->start();
        $this->setTrackers(["m_" . self::SECOND => 10, "tagWild_" . self::SECOND => 1]);
        $this->play(self::COMET_FOR_VENUS);
        $this->assertSame(["none"], $this->getTargets(self::FIRST, "nm_AnyVenus"));

        $this->respond(self::FIRST, "nm_AnyVenus", "none");
        $this->assertTrackers(self::SECOND, ["m" => 10]);
    }

    public function testCorroderSuitsAddsToAnyVenusCard(): void {
        $this->start();
        $holders = [self::FLOATERS_VENUS, self::ANIMALS_VENUS, self::MICROBES_VENUS];
        foreach ([...$holders, self::FLOATERS_NO_VENUS] as $card) $this->putInPlay(self::FIRST, $card);
        $this->play(self::CORRODER_SUITS);
        $this->assertEqualsCanonicalizing($holders, $this->getTargets(self::FIRST, "oresVenus"));

        $this->respond(self::FIRST, "oresVenus", self::ANIMALS_VENUS);
        $this->assertSame(1, $this->countResources(self::ANIMALS_VENUS));
        $this->assertTrackers(self::FIRST, ["pm" => 2]);
    }

    public function testCorroderSuitsWithoutVenusCards(): void {
        $this->start();
        $this->putInPlay(self::FIRST, self::FLOATERS_NO_VENUS);
        $this->play(self::CORRODER_SUITS);
        $this->respond(self::FIRST, "oresVenus", "none");

        $this->assertSame(0, $this->countResources(self::FLOATERS_NO_VENUS));
        $this->assertTrackers(self::FIRST, ["pm" => 2]);
    }

    public function testDirigiblesPayForVenusCard(): void {
        $this->start();
        $this->putFloaters(self::DIRIGIBLES, 3);
        $this->play(self::CORRODER_SUITS);
        $this->assertEqualsCanonicalizing(["payment", "2resFloater2m", "3resFloater", "8m"], $this->getTargets(self::FIRST, "nm"));
        $this->respond(self::FIRST, "nm", "2resFloater2m");

        $this->assertLocation("tableau_" . self::FIRST, self::CORRODER_SUITS);
        $this->assertTrackers(self::FIRST, ["m" => 98]);
        $this->assertSame(1, $this->countResources(self::DIRIGIBLES));
    }

    public function testDirigiblesWithTitanium(): void {
        $this->start();
        $this->putFloaters(self::DIRIGIBLES, 4);
        $this->setTrackers(["u_" . self::FIRST => 2]);
        $this->play(self::GIANT_SOLAR_SHADE);
        $payment = ["u" => 2, "resFloater" => 4, "m" => 9];
        $this->respondWith(self::FIRST, "nm", ["target" => "payment", "payment" => $payment]);

        $this->assertTrackers(self::FIRST, ["m" => 91, "u" => 0]);
        $this->assertSame(0, $this->countResources(self::DIRIGIBLES));
    }

    public function testDirigiblesPayOnlyForVenusCards(): void {
        $this->start();
        $this->putFloaters(self::DIRIGIBLES, 10);
        $this->putFloaters(self::FLOATERS_NO_VENUS, 10);
        $this->setTrackers(["m_" . self::FIRST => 0]);
        $hand = [self::CORRODER_SUITS, self::GIANT_SOLAR_SHADE, "card_main_84", "card_main_96"];
        foreach ($hand as $card) $this->game->tokens->moveToken($card, "hand_" . self::FIRST);

        $playable = $this->getTargets(self::FIRST, "card");
        $this->assertSame([self::CORRODER_SUITS, self::GIANT_SOLAR_SHADE], array_values(array_intersect($hand, $playable)));

        $this->game->tokens->moveToken(self::DIRIGIBLES, "tableau_" . self::SECOND);
        $this->assertSame(MA_ERR_COST, $this->game->playability(self::FIRST, self::CORRODER_SUITS), "it is not yours");
    }

    public function testDirigiblesDoNotPayForActions(): void {
        $this->start();
        $this->putFloaters(self::DIRIGIBLES, 9);
        $this->putFloaters(self::FLOATING_HABS, 0);
        $this->setTrackers(["m_" . self::FIRST => 1]);
        $this->assertNotContains(self::FLOATING_HABS, $this->getTargets(self::FIRST, "activate"));

        $this->setTrackers(["m_" . self::FIRST => 2]);
        $this->assertContains(self::FLOATING_HABS, $this->getTargets(self::FIRST, "activate"));
    }

    public function testDirigiblesKeepTheFloaterThatBirdsNeed(): void {
        $this->start();
        $this->putFloaters(self::DIRIGIBLES, 4);
        $this->setTrackers(["v" => 12, "m_" . self::FIRST => 2]);
        $this->game->tokens->moveToken(self::STRATOSPHERIC_BIRDS, "hand_" . self::FIRST);
        $this->assertSame(MA_ERR_COST, $this->game->playability(self::FIRST, self::STRATOSPHERIC_BIRDS), "3 floaters and 2 are 11");

        $this->setTrackers(["m_" . self::FIRST => 3]);
        $this->respond(self::FIRST, "card", self::STRATOSPHERIC_BIRDS);
        $this->respond(self::FIRST, "nm", "3resFloater3m");
        $this->assertLocation("tableau_" . self::FIRST, self::STRATOSPHERIC_BIRDS);
        $this->assertSame(0, $this->countResources(self::DIRIGIBLES));
    }

    public function testDirigiblesPayAllWhenBirdsTakeAnotherFloater(): void {
        $this->start();
        $this->putFloaters(self::DIRIGIBLES, 4);
        $this->putFloaters(self::FLOATERS_NO_VENUS, 1);
        $this->setTrackers(["v" => 12, "m_" . self::FIRST => 0]);
        $this->play(self::STRATOSPHERIC_BIRDS);
        $this->respond(self::FIRST, "nm", "4resFloater");

        $this->assertSame([0, 0], [$this->countResources(self::DIRIGIBLES), $this->countResources(self::FLOATERS_NO_VENUS)]);
    }

    public function testDirigiblesActionAddsToAnyCard(): void {
        $this->start();
        $this->putFloaters(self::DIRIGIBLES, 0);
        $this->putFloaters(self::FLOATERS_NO_VENUS, 0);
        $this->respond(self::FIRST, "activate", self::DIRIGIBLES);
        $this->respond(self::FIRST, "ores(Floater)", self::FLOATERS_NO_VENUS);

        $this->assertSame(1, $this->countResources(self::FLOATERS_NO_VENUS));
    }

    public function testMaxwellBaseAddsToAnotherVenusCard(): void {
        $this->start();
        $this->putInPlay(self::FIRST, self::MICROBES_VENUS);
        $this->setTrackers(["v" => 12, "pe_" . self::FIRST => 1]);
        $this->play(self::MAXWELL_BASE);
        $this->respond(self::FIRST, "city('Maxwell Base')", "hex_0_7");
        $this->assertTrackers(self::FIRST, ["pe" => 0, "city" => 1]);

        $this->respond(self::FIRST, "activate", self::MAXWELL_BASE);
        $this->assertSame([self::MICROBES_VENUS], $this->getTargets(self::FIRST, "oresVenus"));
        $this->respond(self::FIRST, "oresVenus", self::MICROBES_VENUS);
        $this->assertSame(1, $this->countResources(self::MICROBES_VENUS));
    }

    public function testSponsoredAcademiesDiscardsThenEveryoneDraws(): void {
        $this->start();
        $opponentCards = $this->countHand(self::SECOND);
        $this->play(self::SPONSORED_ACADEMIES);
        $rest = $this->countHand(self::FIRST);
        $this->assertSame($opponentCards, $this->countHand(self::SECOND), "nobody draws before the discard");

        $discarded = "card_main_1";
        $this->respond(self::FIRST, "discard", $discarded);
        $this->respond(self::FIRST, "discard", $discarded); // asks again
        $this->respond(self::FIRST, "draw");

        $this->assertAwaited([self::FIRST], "the opponent is not asked");
        $this->assertSame($rest - 1 + 3, $this->countHand(self::FIRST));
        $this->assertSame($opponentCards + 1, $this->countHand(self::SECOND));
        $this->assertSame("discard_main", $this->game->tokens->getTokenLocation($discarded));
    }

    public function testSponsoredAcademiesSkipsWhoLeftAndHidesTheCards(): void {
        $this->start([self::THIRD => ["card_corp_4", "card_main_85"]]);
        $this->quit(self::SECOND);
        $before = [$this->countHand(self::SECOND), $this->countHand(self::THIRD)];
        $thirdHand = $this->game->tokens->getTokensInLocation("hand_" . self::THIRD);

        $this->play(self::SPONSORED_ACADEMIES);
        $this->respond(self::FIRST, "discard", "card_main_1");
        $this->respond(self::FIRST, "discard", "card_main_1"); // asks again
        $this->respond(self::FIRST, "draw");
        $this->assertSame([$before[0], $before[1] + 1], [$this->countHand(self::SECOND), $this->countHand(self::THIRD)]);

        $drawn = array_key_first(array_diff_key($this->game->tokens->getTokensInLocation("hand_" . self::THIRD), $thirdHand));
        $this->assertStringContainsString("\"$drawn\"", json_encode($this->driver->getNotifications($this->getPlayerId(self::THIRD))));
        $this->assertStringNotContainsString("\"$drawn\"", json_encode($this->driver->getNotifications($this->getPlayerId(self::FIRST))));
    }

    public function testSponsoredAcademiesNeedsAnotherCardToDiscard(): void {
        $this->start();
        $hand = "hand_" . self::FIRST;
        foreach (array_keys($this->game->tokens->getTokensInLocation($hand)) as $card) $this->game->tokens->moveToken($card, "discard_main");
        $this->game->tokens->moveToken(self::SPONSORED_ACADEMIES, $hand);
        $this->assertSame(MA_ERR_MANDATORYEFFECT, $this->game->playability(self::FIRST, self::SPONSORED_ACADEMIES));

        $this->game->tokens->moveToken("card_main_1", $hand);
        $this->assertSame(MA_OK, $this->game->playability(self::FIRST, self::SPONSORED_ACADEMIES));
    }

    private function start(array $morePlayers = []): void {
        $this->startWith([self::FIRST => ["card_corp_8", "card_main_1"], self::SECOND => ["card_corp_3", "card_main_84"]] + $morePlayers, ["venus" => 1, "colonies" => 1]);
        $this->setTrackers(["m_" . self::FIRST => 100, "pm_" . self::FIRST => 0]);
    }

    private function play(string $card): void {
        $this->game->tokens->moveToken($card, "hand_" . self::FIRST);
        $this->respond(self::FIRST, "card", $card);
    }

    private function putFloaters(string $card, int $count): void {
        $this->putInPlay(self::FIRST, $card);
        for ($i = 0; $i < $count; $i++) $this->game->tokens->moveToken($this->game->createPlayerResource(self::FIRST), $card);
    }

    private function countResources(string $card): int {
        return $this->game->tokens->countTokensInLocation($card);
    }

    private function countHand(string $color): int {
        return $this->game->tokens->countTokensInLocation("hand_$color");
    }
}
