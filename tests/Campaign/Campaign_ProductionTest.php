<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

/** Changes of production, and what they trigger */
final class Campaign_ProductionTest extends AbstractCampaignTestCase {
    private const MANUTECH = "card_corp_16";
    /** Costs 1 plant for 1 plant production */
    private const MOSS = "card_main_122";
    /** 6 MC production, then pay 6 MC */
    private const BUSINESS_EMPIRE = "card_prelude_P06";
    /** 1 MC production when anyone places a city */
    private const IMMIGRANT_CITY = "card_main_200";
    private const ROBOTIC_WORKFORCE = "card_main_86";
    private const ROBINSON = "card_corp_20";
    private const RESOURCES = ["m" => 50, "s" => 5, "u" => 5, "p" => 5, "e" => 5, "h" => 5];

    public static function provideProductions(): array {
        return ["MC" => ["pm"], "steel" => ["ps"], "titanium" => ["pu"], "plants" => ["pp"], "energy" => ["pe"], "heat" => ["ph"]];
    }

    #[DataProvider("provideProductions")]
    public function testProductionChangesNoResources(string $production): void {
        $this->start(self::ROBINSON);
        $this->runOperation("2$production");
        $this->assertTrackers(self::FIRST, [$production => 3 + 2] + self::RESOURCES);
        $this->runOperation("n$production");
        $this->assertTrackers(self::FIRST, [$production => 3 + 2 - 1] + self::RESOURCES);

        $this->assertTrackers(self::SECOND, [$production => 3] + self::RESOURCES);
        $this->assertAwaited([self::FIRST]);
    }

    public function testLowestProductionChangesNoResources(): void {
        $this->start(self::ROBINSON);
        $this->setTrackers(["ps_" . self::FIRST => 1]);
        $this->runOperation("pL");
        $this->assertTrackers(self::FIRST, ["ps" => 2] + self::RESOURCES);
    }

    #[DataProvider("provideProductions")]
    public function testManutechGainsWhatItsProductionGoesUp(string $production): void {
        $resource = substr($production, 1);
        $this->start(self::MANUTECH, ["venus" => 1]);
        $this->runOperation("2$production");
        $gained = [$resource => self::RESOURCES[$resource] + 2] + self::RESOURCES;
        $this->assertTrackers(self::FIRST, [$production => 3 + 2] + $gained);
        $this->runOperation("n$production");
        $this->assertTrackers(self::FIRST, [$production => 3 + 2 - 1] + $gained, "nothing is lost");

        $this->assertTrackers(self::SECOND, [$production => 3] + self::RESOURCES);
        $this->assertAwaited([self::FIRST]);
    }

    public function testManutechGainsForItsStartingProduction(): void {
        $this->startWith([self::FIRST => [self::MANUTECH, "card_main_1"], self::SECOND => ["card_corp_8", "card_main_84"]], ["venus" => 1]);
        $this->assertTrackers(self::FIRST, ["m" => 35 - 3, "ps" => 1, "s" => 1]);
    }

    /** The production of this variant is there before the corporations */
    public function testManutechGainsNothingForProductionOfTheBasicVariant(): void {
        $this->startWith([self::FIRST => [self::MANUTECH, "card_main_1"], self::SECOND => ["card_corp_8", "card_main_84"]], ["venus" => 1, "corporate_era" => 0]);
        $this->assertTrackers(self::FIRST, ["ps" => 1 + 1, "s" => 1, "pp" => 1, "p" => 0, "ph" => 1, "h" => 0]);
    }

    public function testManutechGainsForCopiedProduction(): void {
        $this->start(self::MANUTECH, ["venus" => 1]);
        $this->game->tokens->moveToken(self::ROBOTIC_WORKFORCE, "hand_" . self::FIRST);
        $this->respond(self::FIRST, "card", self::ROBOTIC_WORKFORCE);
        $this->respond(self::FIRST, "copybu", self::MANUTECH);
        $this->assertTrackers(self::FIRST, ["ps" => 3 + 1, "s" => self::RESOURCES["s"] + 1]);
    }

    public function testManutechGainsInTheTurnOfAnotherPlayer(): void {
        $this->start(self::ROBINSON, ["venus" => 1]);
        foreach ([self::MANUTECH, self::IMMIGRANT_CITY] as $card) $this->putInPlay(self::SECOND, $card);
        $this->game->clearEventListenerCache();
        $this->runOperation("city");
        $this->respond(self::FIRST, "city", $this->getTargets(self::FIRST, "city")[0]);
        $this->respond(self::FIRST, "pm");
        $this->assertTrackers(self::SECOND, ["pm" => 3 + 1, "m" => self::RESOURCES["m"] + 1]);
    }

    public function testManutechGainsNothingForOthers(): void {
        $this->start(self::ROBINSON, ["venus" => 1]);
        $this->putInPlay(self::SECOND, self::MANUTECH);
        $this->game->clearEventListenerCache();
        $this->runOperation("2ps");
        $this->assertTrackers(self::SECOND, self::RESOURCES);
        $this->assertTrackers(self::FIRST, self::RESOURCES);
    }

    public function testManutechGetsThePlantOfMossBack(): void {
        $this->startMoss(1);
        $this->respond(self::FIRST, "card", self::MOSS);
        $this->assertTrackers(self::FIRST, ["p" => 1, "pp" => 3 + 1]);
    }

    /** Wrong, see TODO_VENUS.md: by RULES_FAQ.md the plant of the new production can pay for the card */
    public function testManutechCannotPlayMossWithoutPlants(): void {
        $this->startMoss(0);
        $this->assertRefused(self::FIRST, "card", self::MOSS);
    }

    /** Wrong, see TODO_VENUS.md: the new production pays for the card */
    public function testManutechCannotPlayBusinessEmpireWithoutMoney(): void {
        $this->start(self::MANUTECH, ["venus" => 1]);
        $this->setTrackers(["m_" . self::FIRST => 6]);
        $this->assertSame(MA_OK, $this->game->postcondition(self::FIRST, self::BUSINESS_EMPIRE));
        $this->setTrackers(["m_" . self::FIRST => 5]);
        $this->assertSame(MA_ERR_MANDATORYEFFECT, $this->game->postcondition(self::FIRST, self::BUSINESS_EMPIRE));
    }

    private function startMoss(int $plants): void {
        $this->start(self::MANUTECH, ["venus" => 1]);
        $this->setTrackers(["w" => 3, "p_" . self::FIRST => $plants]);
        $this->game->tokens->moveToken(self::MOSS, "hand_" . self::FIRST);
    }

    /** Both players have the same resources and 3 of every production */
    private function start(string $corporation, array $options = []): void {
        $this->startWith([self::FIRST => [$corporation, "card_main_1"], self::SECOND => ["card_corp_8", "card_main_84"]], $options);
        foreach ([self::FIRST, self::SECOND] as $color) {
            foreach (self::RESOURCES as $type => $count) {
                $this->setTrackers(["{$type}_$color" => $count, "p{$type}_$color" => 3]);
            }
        }
    }

    private function runOperation(string $type): void {
        $this->game->_setCurrentPlayerId($this->getPlayerId(self::FIRST));
        $this->driver->runStep("debug_op", ["type" => $type]);
    }
}
