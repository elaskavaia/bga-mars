<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** The end of a solo game: the last generation decides, not the parameters. */
final class Campaign_SoloTest extends AbstractCampaignTestCase {
    private const LAST_GENERATION = 14;
    private const TERRAFORMED = ["o" => 14, "t" => 8, "w" => 9];
    private const LOST = -1;

    public function testTerraformedInTimeWins(): void {
        $this->startSolo();
        $this->playGeneration(self::LAST_GENERATION, self::TERRAFORMED);

        $this->assertScoreAfterEnd(14);
    }

    public static function provideOneStepShort(): array {
        return ["oxygen" => [["o" => 13]], "temperature" => [["t" => 6]], "oceans" => [["w" => 8]]];
    }

    #[DataProvider("provideOneStepShort")]
    public function testOneStepShortLoses(array $parameter): void {
        $this->startSolo();
        $this->playGeneration(self::LAST_GENERATION, $parameter + self::TERRAFORMED);

        $this->assertScoreAfterEnd(self::LOST);
    }

    public function testGameGoesOnUntilLastGenerationEvenWhenTerraformed(): void {
        $this->startSolo();
        $this->playGeneration(self::LAST_GENERATION - 1, self::TERRAFORMED);

        $this->assertTracker(self::LAST_GENERATION, "gen");
        $this->assertAwaited([self::FIRST], "research");
    }

    public function testRating63Wins(): void {
        $this->startSolo(["solo_flavour" => 1]);
        $this->playGeneration(self::LAST_GENERATION, ["tr_" . self::FIRST => 63]);

        $this->assertScoreAfterEnd(63);
    }

    public function testRating62LosesEvenWhenTerraformed(): void {
        $this->startSolo(["solo_flavour" => 1]);
        $this->playGeneration(self::LAST_GENERATION, ["tr_" . self::FIRST => 62] + self::TERRAFORMED);

        $this->assertScoreAfterEnd(self::LOST);
    }

    public function testPreludeIsTwoGenerationsShorter(): void {
        $this->driver->start(1, ["prelude" => 1]);
        $this->assertSame(self::LAST_GENERATION - 2, $this->game->getLastGeneration());
    }

    private function startSolo(array $options = []): void {
        $this->startWith([self::FIRST => ["card_corp_8"]], $options);
        $this->respond(self::FIRST, "confnocards");
        $this->assertTrackers(self::FIRST, ["tr" => 14]);
    }

    private function playGeneration(int $generation, array $trackers): void {
        $this->setTrackers(["gen" => $generation] + $trackers);
        $this->respond(self::FIRST, "pass");
    }

    private function assertScoreAfterEnd(int $score): void {
        $this->respond(self::FIRST, "confirm"); // only in Studio
        $this->assertTrue($this->driver->isOver());
        $this->assertSame($score, $this->game->dbGetScore($this->getPlayerId(self::FIRST)));
    }
}
