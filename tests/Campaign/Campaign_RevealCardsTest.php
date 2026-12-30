<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** Cards are revealed from the deck until the right ones are found */
final class Campaign_RevealCardsTest extends AbstractCampaignTestCase {
    private const SEARCH_FOR_LIFE = "card_main_5";
    private const CELESTIC = "card_corp_15";
    private const MORNING_STAR = "card_corp_17";
    private const HAS_TAG = '${player_name} reveals ${token_name}: it has a ${tag_name} tag';
    private const HAS_NO_TAG = '${player_name} reveals ${token_name}: it does not have a ${tag_name} tag';
    private const HAS_FLOATER = '${player_name} reveals ${token_name}: it has a floater icon';
    private const HAS_NO_FLOATER = '${player_name} reveals ${token_name}: it does not have a floater icon';

    protected function setUp(): void {
        parent::setUp();
        $this->game = new class extends GameWrapper {
            /** Number of cards revealed until each time the messages are sent */
            public array $sent = [];
            public int $undoPoints = 0;

            function sendNotifications() {
                $this->sent[] = count(array_filter($this->notify->_getNotifications(), fn($notif) => str_contains($notif["log"], " reveals ")));
                parent::sendNotifications();
            }

            function doUndoSavePoint(): void {
                $this->undoPoints++;
                parent::doUndoSavePoint();
            }
        };
        $this->driver = new MarsDriver($this->game, sys_get_temp_dir());
        $this->driver->setVerbose(0);
    }

    public static function provideTags(): array {
        return [
            // Colonizer Training Camp, Asteroid, Black Polar Dust, Comet
            "space, also on events" => ["Space", ["1" => false, "9" => true, "22" => false, "10" => true]],
            // Algae, Tardigrades, Eos Chasma National Park
            "plant, also with other tags" => ["Plant", ["47" => true, "49" => false, "26" => true]],
        ];
    }

    /** @param array $revealed card numbers in the order of the deck, and if it is taken */
    #[DataProvider("provideTags")]
    public function testDrawCardsWithTag(string $tag, array $revealed): void {
        $this->start();
        $this->putOnDeck([...array_keys($revealed), 11]);
        $this->driver->runStep("debug_op", ["type" => "2draw($tag)"]);

        foreach ($revealed as $number => $isTaken) {
            $this->assertLocation($isTaken ? "hand_" . self::FIRST : "discard_main", "card_main_$number");
        }
        $this->assertLocation("deck_main", "card_main_11", "it stops after 2 cards");
        $expected = [];
        foreach ($revealed as $number => $isTaken) $expected[] = ["card_main_$number", $isTaken ? self::HAS_TAG : self::HAS_NO_TAG, $tag];
        $this->assertSame($expected, $this->getRevealed(self::SECOND), "the opponent sees all cards");
    }

    public static function provideLongSearches(): array {
        $cases = [];
        foreach (["Space" => "card_prelude_P35", "Plant" => "card_prelude_P12"] as $tag => $prelude) {
            foreach ([[1, 45], [20, 40], [21, 41], [23, 47], [44, 45], [70, 95]] as $positions) {
                $cases["$tag, " . implode(" and ", $positions)] = [$prelude, $tag, $positions];
            }
        }
        return $cases;
    }

    /** @param array $positions of the cards with the tag in the deck, all others above the last one do not have it */
    #[DataProvider("provideLongSearches")]
    public function testLongSearchOfPrelude(string $prelude, string $tag, array $positions): void {
        $this->startPrelude($prelude);
        $deck = $this->buildDeck($tag, $positions);
        $handSize = $this->game->tokens->countTokensInLocation("hand_" . self::FIRST);
        $this->respond(self::FIRST, "cardpre", $prelude);

        $expected = [];
        foreach (array_slice($deck, 0, end($positions)) as $index => $card) {
            $isTaken = in_array($index + 1, $positions);
            $this->assertLocation($isTaken ? "hand_" . self::FIRST : "discard_main", $card);
            array_push($expected, [$card, $isTaken ? self::HAS_TAG : self::HAS_NO_TAG, $tag], $isTaken ? 1000 : 500);
        }
        $this->assertLocation("deck_main", end($deck), "the next card is not touched");
        $this->assertSame($handSize - 1 + 2, $this->game->tokens->countTokensInLocation("hand_" . self::FIRST), "the prelude is played");
        $this->assertSame($expected, $this->getRevealedWithPauses(self::SECOND), "each card with its pause");
        if ($tag == "Space") $this->assertTrackers(self::FIRST, ["u" => 6]);
        else $this->assertNotEmpty($this->getTargets(self::FIRST, "forest"), "the greenery is next");
    }

    /** The messages of one request are limited, and an undo point there would have a card in hand that is still to be drawn */
    #[DataProvider("provideLongSearches")]
    public function testLongSearchIsSentInParts(string $prelude, string $tag, array $positions): void {
        $this->startPrelude($prelude);
        $this->buildDeck($tag, $positions);
        $this->game->sent = [];
        $this->game->undoPoints = 0;
        $barriers = $this->driver->getBarrierCount();
        $this->respond(self::FIRST, "cardpre", $prelude);

        $this->assertSame(range(20, end($positions), 20), $this->game->sent, "number of cards revealed so far");
        $this->assertSame(1, $this->game->undoPoints, "only after the search");
        $this->assertGreaterThan($barriers, $this->driver->getBarrierCount(), "no undo after it");
    }

    public function testDrawWithTagWhenDeckRunsOut(): void {
        $this->start();
        foreach (["deck_main", "discard_main"] as $location) {
            $this->game->tokens->moveTokens(array_keys($this->game->tokens->getTokensInLocation($location)), "limbo");
        }
        $this->putOnDeck([9]);
        $this->driver->runStep("debug_op", ["type" => "2draw(Space)"]);

        $this->assertLocation("hand_" . self::FIRST, "card_main_9");
        $this->assertCount(1, $this->getRevealed(self::FIRST));
        $this->assertAwaited([self::FIRST], "the game goes on");
    }

    public static function provideSearchForLife(): array {
        return ["microbe" => [49, 1, self::HAS_TAG], "no microbe" => [47, 0, self::HAS_NO_TAG]];
    }

    #[DataProvider("provideSearchForLife")]
    public function testSearchForLifeDiscardsTheCard(int $number, int $resources, string $log): void {
        $this->start();
        $this->putInPlay(self::FIRST, self::SEARCH_FOR_LIFE);
        $this->putOnDeck([$number]);
        $this->respond(self::FIRST, "activate", self::SEARCH_FOR_LIFE);
        $this->respond(self::FIRST, "acard5");

        $this->assertLocation("discard_main", "card_main_$number");
        $this->assertSame($resources, $this->game->tokens->countTokensInLocation(self::SEARCH_FOR_LIFE));
        $this->assertSame([["card_main_$number", $log, "Microbe"]], $this->getRevealed(self::SECOND));
    }

    public static function provideFloaterIcons(): array {
        return [
            "holds" => [221, true],
            "adds to another card" => [215, true],
            "requires" => [214, true],
            "spends" => [249, true],
            "action on another card" => ["C12", true],
            "adds any resource" => [219, false],
            "Venus tag" => [240, false],
        ];
    }

    #[DataProvider("provideFloaterIcons")]
    public function testFloaterIcon(int|string $number, bool $expected): void {
        $this->driver->start(2, ["venus" => 1, "colonies" => 1]);
        $this->assertArrayHasKey("card_main_$number", $this->game->token_types);
        $this->assertSame($expected, $this->game->hasFloaterIcon("card_main_$number"));
    }

    public function testCelesticStartsWithTwoFloaterCards(): void {
        $this->startWith([self::FIRST => [self::CELESTIC, "card_main_84"], self::SECOND => ["card_corp_3", "card_main_85"]], ["venus" => 1]);
        $this->assertTrackers(self::FIRST, ["m" => 42 - 3]);
        $revealed = ["240" => false, "221" => true, "219" => false, "214" => true];
        $this->putOnDeck([...array_keys($revealed), 215]);
        $this->respond(self::FIRST, "2draw(Floater)");

        $expected = [];
        foreach ($revealed as $number => $isTaken) {
            $this->assertLocation($isTaken ? "hand_" . self::FIRST : "discard_main", "card_main_$number");
            $expected[] = ["card_main_$number", $isTaken ? self::HAS_FLOATER : self::HAS_NO_FLOATER, "Floater"];
        }
        $this->assertLocation("deck_main", "card_main_215", "it stops after 2 cards");
        $this->assertSame($expected, $this->getRevealed(self::SECOND));
    }

    public function testCelesticAddsFloatersToItself(): void {
        $this->startWith([self::FIRST => [self::CELESTIC, "card_main_84"], self::SECOND => ["card_corp_3", "card_main_85"]], ["venus" => 1]);
        $this->respond(self::FIRST, "2draw(Floater)");
        $this->respond(self::FIRST, "activate", self::CELESTIC);
        $this->respond(self::FIRST, "ores(Floater)", self::CELESTIC);
        $this->assertSame(1, $this->game->tokens->countTokensInLocation(self::CELESTIC));
    }

    public function testMorningStarStartsWithThreeVenusCards(): void {
        $this->startWith([self::FIRST => [self::MORNING_STAR, "card_main_84"], self::SECOND => ["card_corp_3", "card_main_85"]], ["venus" => 1]);
        $this->assertTrackers(self::FIRST, ["m" => 50 - 3]);
        $revealed = ["240" => true, "47" => false, "256" => true, "239" => false, "257" => true];
        $this->putOnDeck([...array_keys($revealed), 219]);
        $this->respond(self::FIRST, "3draw(Venus)");

        foreach ($revealed as $number => $isTaken) $this->assertLocation($isTaken ? "hand_" . self::FIRST : "discard_main", "card_main_$number");
        $this->assertLocation("deck_main", "card_main_219", "it stops after 3 cards");
        $this->assertCount(5, $this->getRevealed(self::SECOND));
        $this->assertNotEmpty($this->getTargets(self::FIRST, "stan"), "one more action this turn");
    }

    private function start(): void {
        $this->startWith([self::FIRST => ["card_corp_8", "card_main_84"], self::SECOND => ["card_corp_3", "card_main_85"]]);
        $this->game->_setCurrentPlayerId($this->getPlayerId(self::FIRST));
    }

    private function startPrelude(string $prelude): void {
        $this->startWith(
            [self::FIRST => ["card_corp_8", $prelude, "card_prelude_P01", "card_main_84"], self::SECOND => ["card_corp_3", "card_prelude_P02", "card_prelude_P03", "card_main_85"]],
            ["prelude" => 1]
        );
        $this->setTrackers(["u_" . self::FIRST => 0]);
    }

    /** Puts the cards on the deck and one more with the tag below them */
    private function buildDeck(string $tag, array $positions): array {
        $cards = array_keys($this->game->tokens->getTokensInLocation("deck_main"));
        $withTag = array_values(array_filter($cards, fn($card) => $this->game->hasTag($card, $tag)));
        $others = array_values(array_diff($cards, $withTag));
        $deck = [];
        for ($position = 1; $position <= end($positions) + 1; $position++) {
            $deck[] = in_array($position, [...$positions, end($positions) + 1]) ? array_shift($withTag) : array_shift($others);
        }
        $this->putOnDeck(array_map(fn($card) => getPart($card, 2), $deck));
        return $deck;
    }

    /** @param array $numbers of the cards, the first one is on top */
    private function putOnDeck(array $numbers): void {
        foreach (array_reverse($numbers) as $index => $number) {
            $this->game->tokens->moveToken("card_main_$number", "deck_main", 1000 + $index);
        }
    }

    /** Card, text and tag of each message about a revealed card */
    private function getRevealed(string $color): array {
        return array_values(array_filter($this->getRevealedWithPauses($color), is_array(...)));
    }

    /** Also the milliseconds of the pause after each card */
    private function getRevealedWithPauses(string $color): array {
        $result = [];
        foreach ($this->driver->getNotifications($this->getPlayerId($color)) as ["type" => $type, "log" => $log, "args" => $args]) {
            if (str_contains($log, " reveals ")) $result[] = [$args["token_name"], $log, $args["tag_name"]];
            if ($type == "animate") $result[] = $args["time"];
        }
        return $result;
    }
}
