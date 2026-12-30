<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class HarnessTest extends TestCase {
    private MarsDriver $driver;

    protected function setUp(): void {
        $this->expectOutputRegex("//"); // the stubs echo the BGA log
        $this->driver = new MarsDriver(new GameWrapper(), sys_get_temp_dir());
    }

    private function play(int $moves, int $seed = 1): void {
        $player = new RandomPlayer($this->driver, $seed);
        $player->play($moves);
        $this->assertSame([], $this->driver->getErrors());
        $this->assertSame([], $player->softBlocks);
    }

    private function getOperationId(int $playerId, string $type): int {
        $operations = array_column($this->driver->getOperations($playerId), "id", "type");
        $this->assertArrayHasKey($type, $operations);
        return (int) $operations[$type];
    }

    public function testStartStopsAtSetupPick() {
        $this->driver->start(3, ["prelude" => 1]);
        $this->assertEquals([10, 12, 14], $this->driver->getAwaitedPlayerIds());
        foreach ([10, 12, 14] as $playerId) {
            $this->assertEquals("multiplayerChoice", $this->driver->getPlayerState($playerId)["name"]);
            $this->getOperationId($playerId, "setuppick");
        }
        $this->assertEquals(10 + 2 + 4, $this->driver->game->tokens->countTokensInLocation("draw_ff0000"));
    }

    public function testSameSeedSameGame() {
        $this->driver->start(2, [], 5);
        $this->play(40, 5);
        $first = $this->driver->saveState();
        $this->driver = new MarsDriver(new GameWrapper(), sys_get_temp_dir());
        $this->driver->start(2, [], 5);
        $this->play(40, 5);
        $this->assertEquals($first, $this->driver->saveState());

        $this->driver->start(2, [], 6);
        $this->play(40, 6);
        $this->assertNotEquals($first["tokens"], $this->driver->saveState()["tokens"]);
    }

    public function testSaveAndLoadContinuesTheGame() {
        $this->driver->start(2, ["colonies" => 1]);
        $this->play(30);
        $saved = json_decode(json_encode($this->driver->saveState()), true);
        $this->play(30, 7);
        $expected = $this->driver->saveState();

        $this->driver = new MarsDriver(new GameWrapper(), sys_get_temp_dir());
        $this->driver->loadState($saved);
        $this->assertEquals($saved, $this->driver->saveState());
        $this->play(30, 7);
        $this->assertEquals($expected, $this->driver->saveState());
    }

    public function testSavedFileKeepsWhoQuitAndWhoIsAwaited() {
        $this->driver->start(3);
        $this->driver->game->_setPlayerZombie(12);
        $this->play(1);
        $directory = sys_get_temp_dir() . "/harness_test_" . getmypid();
        $driver = new MarsDriver($this->driver->game, $directory);
        $driver->saveDbToJson();
        $expected = $driver->saveState();

        $loaded = new MarsDriver(new GameWrapper(), $directory);
        $loaded->loadDbFromJson("$directory/db.json");
        unlink("$directory/db.json");
        rmdir($directory);
        $this->assertEquals($expected, $loaded->saveState());
        $this->assertTrue($loaded->game->isZombiePlayer(12));
        $this->assertSame($driver->getAwaitedPlayerIds(), $loaded->getAwaitedPlayerIds());
        $loaded->undo();
        $this->assertEquals($expected, $loaded->saveState());
    }

    public function testFailedActionIsRolledBack() {
        $this->driver->start(2);
        $before = $this->driver->saveState();
        $notifications = $this->driver->getNotifications(10);
        $id = $this->getOperationId(10, "setuppick");
        $cards = $this->driver->getOperations(10)[$id]["args"]["target"];
        $corporations = array_values(array_filter($cards, fn($card) => str_starts_with($card, "card_corp")));
        $this->assertCount(2, $corporations);
        try {
            $this->driver->resolve(10, $id, ["target" => $corporations]);
            $this->fail("two corporations accepted");
        } catch (BgaUserException) {
        }
        $this->assertEquals($before, $this->driver->saveState());
        $this->assertEquals($notifications, $this->driver->getNotifications(10));
    }

    public function testOnlyActivePlayerCanAct() {
        $this->driver->start(2);
        (new RandomPlayer($this->driver))->play(100, fn($driver) => $driver->getPlayerState(10)["name"] == "playerTurnChoice");
        [$active] = $this->driver->getAwaitedPlayerIds();
        $this->expectException(BgaUserException::class);
        $this->expectExceptionMessage("not active");
        $this->driver->resolve($active == 10 ? 12 : 10, $this->getOperationId($active, "pass"));
    }

    public function testUndoAfterLoadStaysInTheLoadedGame() {
        $this->driver->start(2);
        $saved = $this->driver->saveState();
        $this->driver->start(3);
        $this->driver->loadState($saved);
        $this->driver->undo();
        $this->assertEquals($saved, $this->driver->saveState());
    }

    public function testUndoGoesBackToLastBarrier() {
        $this->driver->start(1);
        $this->play(1);
        $barriers = $this->driver->getBarrierCount();
        $this->driver->undo();
        $before = $this->driver->saveState();
        $player = new RandomPlayer($this->driver);
        for ($i = 0; $i < 50 && $this->driver->saveState() == $before; $i++) {
            $player->play(1);
        }
        $this->assertEquals($barriers, $this->driver->getBarrierCount());
        $this->assertNotEquals($before, $this->driver->saveState());
        $this->driver->undo();
        $this->assertEquals($before, $this->driver->saveState());
    }

    public function testEmptyDeckIsReshuffledFromDiscard() {
        $this->driver->start(1);
        $tokens = $this->driver->game->tokens;
        $tokens->moveAllTokensInLocation("deck_main", "discard_main");
        $this->assertCount(3, $tokens->pickTokensForLocation(3, "deck_main", "hand_ff0000"));
        $this->assertEquals(0, $tokens->countTokensInLocation("discard_main"));

        $tokens->moveAllTokensInLocation("deck_main", "discard_main");
        $this->assertNull($tokens->getTokenOnTop("deck_main"));
        $this->assertNotNull($tokens->getTokenOnTop("deck_main", false));

        $tokens->moveAllTokensInLocation("deck_main", "limbo");
        $this->assertNull($tokens->getTokenOnTop("deck_main", false));
    }

    public function testActionMustBePossibleInState() {
        $this->driver->start(2);
        $this->expectException(BgaSystemException::class);
        $this->driver->act(10, "confirm");
    }

    public function testStepsAreForTheCurrentPlayer() {
        $this->driver->game->_setCurrentPlayerId(12);
        $this->driver->runSteps([["endpoint" => "debug_setup"]]);
        $this->assertEquals(12, $this->driver->game->getCurrentPlayerId());

        $this->driver->runSteps([["endpoint" => "debug_play", "moves" => 2]]);
        $this->assertEquals(10, $this->driver->game->getCurrentPlayerId());
        $this->driver->runSteps([["endpoint" => "debug_play", "moves" => 0, "player_id" => 12]]);
        $this->assertEquals(12, $this->driver->game->getCurrentPlayerId());
        $this->expectException(InvalidArgumentException::class);
        $this->driver->runSteps([["endpoint" => "debug_play", "moves" => 0, "player_id" => 14]]);
    }

    public function testStepsOfPlayersAreChecked() {
        $this->driver->start(2);
        $this->expectException(BgaSystemException::class);
        $this->expectExceptionMessage("confirm is not possible");
        $this->driver->runSteps([["endpoint" => "action_confirm"]]);
    }

    public function testStepsSetResourcesAndFinishTheGame() {
        $this->driver->runSteps([
            ["endpoint" => "debug_setup", "players" => 1],
            ["endpoint" => "debug_play", "moves" => 1],
            ["endpoint" => "debug_resources", "resources" => ["u" => 7]],
        ]);
        $this->assertEquals(7, $this->driver->game->getTrackerValue("ff0000", "u"));

        $this->driver->runSteps([["endpoint" => "debug_op", "type" => "2nu"]]);
        $this->assertEquals(5, $this->driver->game->getTrackerValue("ff0000", "u"));

        $this->driver->runSteps([["endpoint" => "debug_finish"]]);
        $this->assertTrue($this->driver->isOver());
        $this->assertSame([], $this->driver->getErrors());
    }

    public function testUndoGoesBackBeforeRandomMoves() {
        $this->driver->start(2);
        $before = $this->driver->saveState();
        $this->driver->runSteps([["endpoint" => "debug_play", "moves" => 1]]);
        $this->assertNotEquals($before, $this->driver->saveState());
        $this->driver->undo();
        $this->assertEquals($before, $this->driver->saveState());
    }

    public function testOperationCanStartDuringTheSetupPick() {
        $this->driver->runSteps([["endpoint" => "debug_setup"], ["endpoint" => "debug_op", "type" => "2nu/2ns"]]);
        $this->assertEquals("playerTurnChoice", $this->driver->getPlayerState(10)["name"]);
    }

    public function testEndlessStatesAreFound() {
        $game = new class extends GameWrapper {
            function st_gameDispatch() {
                $this->gamestate->jumpToState(STATE_MULTIPLAYER_DISPATCH);
            }
            function st_gameDispatchMultiplayer() {
                $this->gamestate->jumpToState(STATE_GAME_DISPATCH);
            }
        };
        $this->expectException(BgaSystemException::class);
        $this->expectExceptionMessage("does not get to a player");
        (new MarsDriver($game, sys_get_temp_dir()))->start();
    }

    public function testUnknownOption() {
        $this->expectException(InvalidArgumentException::class);
        $this->driver->start(2, ["mercury" => 1]);
    }

    public function testGamedatasShowsOnlyOwnHand() {
        $this->driver->start(2);
        $tokens = $this->driver->game_getAllDatas()["tokens"];
        $locations = array_count_values(array_column($tokens, "location"));
        $this->assertEquals(12, $locations["draw_ff0000"]);
        $this->assertArrayNotHasKey("draw_008000", $locations);
    }
}
