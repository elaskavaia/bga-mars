<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class Operation_colonyTest extends TestCase {
    private const COLONY = "card_colo_2";
    private GameUT $game;

    protected function setUp(): void {
        $this->game = new GameUT();
        $this->game->init(0, 1);
    }

    /** The constants do not exist yet when this runs, so names */
    public static function providePlaces(): array {
        return [
            "free" => ["colony", 1, [], "MA_OK"],
            "own colony" => ["colony", 1, ["PCOLOR"], "MA_ERR_OCCUPIED"],
            "own colony, two are allowed" => ["colony(double)", 1, ["PCOLOR"], "MA_OK"],
            "colony of another player" => ["colony", 1, ["BCOLOR"], "MA_OK"],
            "full" => ["colony(double)", 3, ["BCOLOR", "BCOLOR", "BCOLOR"], "MA_ERR_MAXREACHED"],
            "not active yet" => ["colony", -1, [], "MA_ERR_PREREQ"],
        ];
    }

    #[DataProvider("providePlaces")]
    public function testColonyIsNeverAutomatic(string $type, int $level, array $owners, string $error): void {
        $this->addColonyTile($level, array_map("constant", $owners));
        $operation = $this->game->getOperationInstanceFromType($type, PCOLOR);

        $this->assertSame(constant($error), $operation->arg()["info"][self::COLONY]["q"]);
        $this->assertSame($error != "MA_OK", $operation->isVoid());
        $this->assertFalse($operation->canResolveAutomatically());
        $this->assertFalse($this->resolveAutomatically($operation));
    }

    public function testNothingToBuildOnWithoutColonies(): void {
        $this->game->init(0, 0);
        $operation = $this->game->getOperationInstanceFromType("colony", PCOLOR);

        $this->assertFalse($operation->isVoid());
        $this->assertTrue($this->resolveAutomatically($operation));
    }

    private function addColonyTile(int $level, array $owners = []): void {
        $this->game->tokens->moveToken(self::COLONY, "display_colonies", $level);
        foreach ($owners as $place => $color) {
            $this->game->tokens->moveToken($this->game->createPlayerMarker($color), self::COLONY, $place);
        }
    }

    private function resolveAutomatically(AbsOperation $operation): bool {
        $count = 1;
        return $operation->auto(PCOLOR, $count);
    }
}
