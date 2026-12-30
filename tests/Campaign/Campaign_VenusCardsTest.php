<?php

declare(strict_types=1);

/** Cards of Venus Next that have an operation of their own */
final class Campaign_VenusCardsTest extends AbstractCampaignTestCase {
    private const COMET_FOR_VENUS = "card_main_218";
    private const CORRODER_SUITS = "card_main_219";
    private const MAXWELL_BASE = "card_main_238";
    private const SPONSORED_ACADEMIES = "card_main_247";
    private const FLOATERS_VENUS = "card_main_248";
    private const ANIMALS_VENUS = "card_main_249";
    private const MICROBES_VENUS = "card_main_260";
    private const FLOATERS_NO_VENUS = "card_main_C18";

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
        $state = $this->driver->saveState();
        $state["players"][$this->getPlayerId(self::SECOND)]["player_zombie"] = 1;
        $this->driver->loadState($state);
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

    private function countResources(string $card): int {
        return $this->game->tokens->countTokensInLocation($card);
    }

    private function countHand(string $color): int {
        return $this->game->tokens->countTokensInLocation("hand_$color");
    }
}
