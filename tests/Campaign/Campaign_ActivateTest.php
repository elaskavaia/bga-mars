<?php

declare(strict_types=1);

/** Actions of blue cards and corporations, each once per generation */
final class Campaign_ActivateTest extends AbstractCampaignTestCase {
    /** Pays 1 for its action */
    private const SEARCH_FOR_LIFE = "card_main_5";
    /** Adds a microbe or spends 2 */
    private const REGOLITH_EATERS = "card_main_33";
    private const ALGAE = "card_main_47";
    /** Pays 4 energy for its action */
    private const IRONWORKS = "card_main_101";
    /** Works only after the rating was raised */
    private const UNITED_NATIONS = "card_corp_13";
    private const VIRON = "card_corp_18";

    public function testWhichCardsAreOffered(): void {
        $this->start(self::UNITED_NATIONS);
        $this->putInPlay(self::SECOND, self::REGOLITH_EATERS);
        $this->putInPlay(self::FIRST, self::SEARCH_FOR_LIFE);
        $this->putInPlay(self::FIRST, self::ALGAE);
        $this->putInPlay(self::FIRST, self::IRONWORKS);
        $expected = [
            self::UNITED_NATIONS => MA_ERR_NOTAPPLICABLE,
            self::SEARCH_FOR_LIFE => MA_OK,
            self::ALGAE => MA_ERR_NOTAPPLICABLE,
            self::IRONWORKS => MA_ERR_ACTIONCOST
        ];
        $this->assertEquals($expected, $this->getReasons("activate"));

        $this->setUsed(self::SEARCH_FOR_LIFE, self::IRONWORKS, self::UNITED_NATIONS);
        $expected = [self::ALGAE => MA_ERR_NOTAPPLICABLE] + array_fill_keys(array_keys($expected), MA_ERR_ALREADYUSED);
        $this->assertEquals($expected, $this->getReasons("activate"), "used is the first reason");
        $this->assertTrue($this->game->isVoidSingle("activate", self::FIRST));
    }

    public function testCardIsUsedOncePerGeneration(): void {
        $this->start(self::UNITED_NATIONS);
        $this->putInPlay(self::FIRST, self::REGOLITH_EATERS);
        $this->respond(self::FIRST, "activate", self::REGOLITH_EATERS);
        $this->assertSame(1, $this->countResources(self::REGOLITH_EATERS), "added to the card itself");
        $this->assertSame(MA_CARD_STATE_ACTION_USED, (int) $this->game->tokens->getTokenState(self::REGOLITH_EATERS));
        $this->assertSame(MA_ERR_ALREADYUSED, $this->getReasons("activate")[self::REGOLITH_EATERS]);
        $this->assertSame([self::REGOLITH_EATERS], $this->getActivated());

        $this->respond(self::FIRST, "skipsec");
        $this->respond(self::SECOND, "pass");
        $this->respond(self::FIRST, "pass");
        $this->skip(self::FIRST, "buycard");
        $this->skip(self::SECOND, "buycard");
        $this->assertSame(MA_OK, $this->getReasons("activate")[self::REGOLITH_EATERS], "next generation");
    }

    public function testVironUsesTheOtherActionOfUsedCard(): void {
        $this->start(self::VIRON, ["venus" => 1]);
        $this->assertTrackers(self::FIRST, ["m" => 48 - 3, "tagMicrobe" => 1]);
        $this->putInPlay(self::FIRST, self::REGOLITH_EATERS);
        $this->putInPlay(self::FIRST, self::SEARCH_FOR_LIFE);
        $this->game->tokens->moveToken($this->game->createPlayerResource(self::FIRST), self::REGOLITH_EATERS);
        $this->assertSame(MA_ERR_ACTIONCOST, $this->getReasons("activate")[self::VIRON], "nothing is used yet");

        $this->respond(self::FIRST, "activate", self::REGOLITH_EATERS);
        $this->assertSame(2, $this->countResources(self::REGOLITH_EATERS));
        $this->respond(self::FIRST, "activate", self::VIRON);
        $this->respond(self::FIRST, "2nres:o");
        $this->assertSame(0, $this->countResources(self::REGOLITH_EATERS));
        $this->assertTracker(1, "o");
        $this->assertSame([self::REGOLITH_EATERS, self::VIRON, self::REGOLITH_EATERS], $this->getActivated());
        $this->assertSame(MA_ERR_ALREADYUSED, $this->getReasons("activate")[self::VIRON]);
    }

    public function testVironNeedsUsedCardThatYouCanPayFor(): void {
        $this->start(self::VIRON, ["venus" => 1]);
        $this->putInPlay(self::FIRST, self::IRONWORKS);
        $this->setTrackers(["e_" . self::FIRST => 4]);
        $this->assertSame(MA_ERR_ACTIONCOST, $this->getReasons("activate")[self::VIRON], "not used yet");

        $this->setUsed(self::IRONWORKS);
        $this->assertSame(MA_OK, $this->getReasons("activate")[self::VIRON]);

        $this->setTrackers(["e_" . self::FIRST => 3]);
        $this->assertSame(MA_ERR_ACTIONCOST, $this->getReasons("activate")[self::VIRON], "too expensive");
    }

    public function testVironChoosesOnlyFromYourUsedCards(): void {
        $this->start(self::VIRON, ["venus" => 1]);
        foreach ([self::REGOLITH_EATERS, self::SEARCH_FOR_LIFE, self::IRONWORKS, self::ALGAE, "card_main_157"] as $card) $this->putInPlay(self::FIRST, $card);
        $this->putInPlay(self::SECOND, "card_main_34");
        $this->setUsed(self::REGOLITH_EATERS, self::SEARCH_FOR_LIFE, self::IRONWORKS, "card_main_34");
        $this->respond(self::FIRST, "activate", self::VIRON);

        $this->assertEqualsCanonicalizing([self::REGOLITH_EATERS, self::SEARCH_FOR_LIFE], $this->getTargets(self::FIRST, "reactivate"));
        $this->assertSame(MA_ERR_ACTIONCOST, $this->getReasons("reactivate")[self::IRONWORKS]);
        $this->assertRefused(self::FIRST, "reactivate", self::VIRON);
        $this->respond(self::FIRST, "reactivate", self::REGOLITH_EATERS);
        $this->assertSame(1, $this->countResources(self::REGOLITH_EATERS));
    }

    private function start(string $corporation, array $options = []): void {
        $this->startWith([self::FIRST => [$corporation, "card_main_84"], self::SECOND => ["card_corp_3", "card_main_85"]], $options);
        $this->game->_setCurrentPlayerId($this->getPlayerId(self::FIRST));
    }

    private function setUsed(string ...$cards): void {
        foreach ($cards as $card) $this->game->tokens->setTokenState($card, MA_CARD_STATE_ACTION_USED);
    }

    /** Error code by card */
    private function getReasons(string $operation): array {
        $cards = $this->game->getOperationInstanceFromType($operation, self::FIRST)->argPrimaryDetails();
        return array_map(fn($info) => (int) $info["q"], $cards);
    }

    private function countResources(string $card): int {
        return $this->game->tokens->countTokensInLocation($card);
    }

    /** Cards as the opponent reads in the log */
    private function getActivated(): array {
        $notifications = $this->driver->getNotifications($this->getPlayerId(self::SECOND));
        $activated = array_filter($notifications, fn($notif) => str_contains($notif["log"], " activates "));
        return array_values(array_map(fn($notif) => $notif["args"]["token_name"], $activated));
    }
}
