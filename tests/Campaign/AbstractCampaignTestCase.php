<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/** Scripts real turns through the harness: real states, operations and notifications, see misc/docs/HARNESS.md */
abstract class AbstractCampaignTestCase extends TestCase {
    /** Colors in turn order, as in gameinfos.inc.php */
    protected const FIRST = "ff0000";
    protected const SECOND = "008000";
    protected const THIRD = "0000ff";
    /** Trackers when all parameters are at maximum */
    protected const TERRAFORMED = ["o" => 14, "t" => 8, "w" => 9];

    protected MarsDriver $driver;
    protected GameWrapper $game;

    protected function setUp(): void {
        $this->expectOutputRegex("//"); // the stubs echo the BGA log
        $this->game = new GameWrapper();
        $this->driver = new MarsDriver($this->game, sys_get_temp_dir());
        $this->driver->setVerbose(0);
    }

    public static function provideOneStepShort(): array {
        return ["oxygen" => [["o" => 13]], "temperature" => [["t" => 6]], "oceans" => [["w" => 8]]];
    }

    protected function assertPostConditions(): void {
        $this->assertSame([], $this->driver->getErrors(), "errors that the game caught and only logged");
    }

    /**
     * Starts a game and answers the setup pick of every player, in turn order.
     * @param array $picks by color: the corporation, then the cards to buy
     * @param array $options as in GameWrapper::setupForTest
     */
    protected function startWith(array $picks, array $options = []): void {
        $this->driver->start(count($picks), $options);
        foreach ($picks as $color => $cards) {
            $this->game->tokens->moveTokens($cards, "draw_$color");
        }
        foreach ($picks as $color => $cards) {
            $this->respond((string) $color, "setuppick", $cards); // PHP makes a number of 773300
        }
    }

    protected function respond(string $color, string $type, string|array|null $target = null): void {
        $this->respondWith($color, $type, $target === null ? [] : ["target" => $target]);
    }

    /** @param array $args as the client sends them, for more than a target */
    protected function respondWith(string $color, string $type, array $args): void {
        $id = (int) $this->getOperation($color, $type)["id"];
        $this->driver->resolve($this->getPlayerId($color), $id, $args);
    }

    protected function skip(string $color, string $type): void {
        $id = (int) $this->getOperation($color, $type)["id"];
        $this->driver->act($this->getPlayerId($color), "skip", ["oparr" => [$id]]);
    }

    protected function quit(string $color): void {
        $this->game->_setPlayerZombie($this->getPlayerId($color));
        $this->runZombies();
    }

    /** BGA calls the zombie hook every time the game waits for a player who quit */
    protected function runZombies(): void {
        for ($turn = 0; $turn < 20; $turn++) {
            $playerIds = array_values(array_filter($this->driver->getAwaitedPlayerIds(), $this->game->isZombiePlayer(...)));
            if (!$playerIds) {
                return;
            }
            $this->driver->runZombie($playerIds[0]);
        }
        $this->fail("the game does not go on without the players who quit");
    }

    /** A move that the client does not offer, the game also logs it as an error */
    protected function assertRefused(string $color, string $type, string $target): void {
        $this->assertNotContains($target, $this->getTargets($color, $type));
        $this->assertRefusedWith($color, $type, ["target" => $target]);
    }

    /** @param array $args as in respondWith */
    protected function assertRefusedWith(string $color, string $type, array $args): void {
        $errors = $this->game->_errors;
        try {
            $this->respondWith($color, $type, $args);
        } catch (BgaUserException) {
            $this->game->_errors = $errors;
            return;
        }
        $this->fail("$type is accepted with " . json_encode($args));
    }

    /** What the client of this player is offered */
    protected function getTargets(string $color, string $type): array {
        return $this->getOperation($color, $type)["args"]["target"];
    }

    private function getOperation(string $color, string $type): array {
        $operations = array_column($this->driver->getOfferedOperations($this->getPlayerId($color)), null, "type");
        $this->assertArrayHasKey($type, $operations, "operation offered to $color");
        return $operations[$type];
    }

    /** @param array $states by tracker name without the prefix, colors included, i.e. ["o" => 14, "tr_ff0000" => 35] */
    protected function setTrackers(array $states): void {
        foreach ($states as $name => $state) {
            $this->assertTokenExists("tracker_$name");
            $this->game->tokens->setTokenState("tracker_$name", $state);
        }
    }

    /** The token store silently ignores a mistyped name */
    private function assertTokenExists(string $token): void {
        $this->assertNotNull($this->game->tokens->getTokenInfo($token), "$token is not in this game");
    }

    protected function placeTile(string $color, string $type, string $hex): void {
        $tile = $this->game->tokens->getTokenOfTypeInLocation("{$type}_", "limbo");
        $this->game->tokens->moveToken($tile["key"], $hex, $this->game->getPlayerNoById($this->getPlayerId($color)));
    }

    /** For cards that are not what the test is about: in play, without their immediate effects */
    protected function putInPlay(string $color, string $card): void {
        $this->assertArrayHasKey($card, $this->game->token_types);
        $this->game->tokens->moveToken($card, "tableau_$color", MA_CARD_STATE_TAGUP);
    }

    protected function getPlayerId(string $color): int {
        return (int) $this->game->getPlayerIdByColor($color);
    }

    protected function assertAwaited(array $colors, string $message = ""): void {
        $this->assertSame(array_map($this->getPlayerId(...), $colors), $this->driver->getAwaitedPlayerIds(), $message);
    }

    protected function assertLocation(string $location, string $token, string $message = ""): void {
        $this->assertSame($location, $this->game->tokens->getTokenLocation($token), $message);
    }

    protected function assertTracker(int $expected, string $type, string $message = ""): void {
        $this->assertTokenExists("tracker_$type");
        $this->assertSame($expected, (int) $this->game->tokens->getTokenState("tracker_$type"), $message);
    }

    /** @param array $expected by tracker type, i.e. ["m" => 36, "pm" => 1] */
    protected function assertTrackers(string $color, array $expected, string $message = ""): void {
        $actual = [];
        foreach (array_keys($expected) as $type) {
            $actual[$type] = (int) $this->game->getTrackerValue($color, $type);
        }
        $this->assertSame($expected, $actual, $message);
    }
}
