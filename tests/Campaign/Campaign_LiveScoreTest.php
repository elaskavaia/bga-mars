<?php

declare(strict_types=1);

/** The score that the client got last has to be the score that a reload shows */
final class Campaign_LiveScoreTest extends AbstractCampaignTestCase {
    private const HELION = "card_corp_4";
    private const THERMALIST = "award_4";

    public function testProductionChangesTheLeaderOfAnAward(): void {
        $this->startWith([self::FIRST => ["card_corp_8"], self::SECOND => [self::HELION]]);
        foreach ([self::FIRST, self::SECOND] as $color) {
            $this->respond($color, "confnocards");
        }
        $this->respond(self::FIRST, "fund", self::THERMALIST);
        $this->respond(self::FIRST, "skipsec");
        $this->respond(self::SECOND, "pass");
        $this->respond(self::FIRST, "pass");

        $this->assertTracker(3, "h_" . self::SECOND, "heat of Helion after production");
        $this->assertSame([20, 25], $this->getScores());
        $this->assertSame([20, 25], $this->getSentScores());
    }

    private function getScores(): array {
        return array_column($this->game->scoreAllTable(), "total");
    }

    private function getSentScores(): array {
        $notifications = $this->driver->getNotifications($this->getPlayerId(self::FIRST));
        $tables = array_filter($notifications, fn($notif) => $notif["type"] == "scoringTable");
        return array_column(end($tables)["args"]["data"], "total");
    }
}
