<?php

declare(strict_types=1);

use Random\Engine\Mt19937;
use Random\Randomizer;

/** Makes random legal moves, a seed always plays the same game. */
class RandomPlayer {
    private const MAX_REJECTED_MOVES = 200;
    private const SKIP = ["count" => 0];
    private const MAX_UNDOS = 20;

    private Randomizer $random;
    /** Types of operations played, with counts */
    public array $played = [];
    /** Moves that were offered but the server refused, with counts */
    public array $refused = [];
    /** Dead ends that undo got out of, by the barrier count they happened at */
    public array $softBlocks = [];

    function __construct(private MarsDriver $driver, int $seed = 1) {
        $this->random = new Randomizer(new Mt19937($seed));
    }

    /** Returns the number of moves made */
    function play(int $maxMoves, ?callable $until = null): int {
        for ($move = 0; $move < $maxMoves; $move++) {
            if ($this->driver->isOver() || ($until && $until($this->driver))) {
                return $move;
            }
            $this->move($this->pick($this->driver->getAwaitedPlayerIds()));
        }
        return $maxMoves;
    }

    function move(int $playerId): void {
        $state = $this->driver->getPlayerState($playerId);
        if ($state["name"] == "playerConfirm") {
            throw new BgaSystemException("The dispatcher does not stop, see machineDistpatch");
        }
        $rejected = [];
        for ($try = 0; $try < self::MAX_REJECTED_MOVES; $try++) {
            $operations = $this->driver->getOfferedOperations($playerId);
            $enabled = array_filter($operations, fn($op) => empty($op["args"]["postpone"]) && empty($op["args"]["void"]));
            if (!$enabled) {
                $rejected["all operations are disabled: " . implode(", ", array_column($operations, "type"))] = true;
                break;
            }
            $operation = $this->pick($enabled);
            $args = $this->pickArgs($operation);
            try {
                if ($args === self::SKIP && count($this->driver->getOperations($playerId)) == 1) {
                    $this->driver->act($playerId, "skip", ["oparr" => [(int) $operation["id"]]]);
                } else {
                    $this->driver->resolve($playerId, (int) $operation["id"], $args);
                }
                $this->played[$operation["type"]] = ($this->played[$operation["type"]] ?? 0) + 1;
                return;
            } catch (BgaUserException $e) {
                $rejected["{$operation["type"]} " . json_encode($args) . ": {$e->getMessage()}"] = true;
                $refusal = "{$operation["type"]}: {$e->getMessage()}";
                $this->refused[$refusal] = ($this->refused[$refusal] ?? 0) + 1;
            }
        }
        $block = "No legal move for $playerId in {$state["name"]}: " . implode("; ", array_slice(array_keys($rejected), 0, 5));
        $barrier = $this->driver->getBarrierCount();
        $this->softBlocks[$barrier][] = $block;
        if (count($this->softBlocks[$barrier]) > self::MAX_UNDOS) {
            throw new BgaSystemException("Undo does not help. $block");
        }
        $this->driver->undo();
    }

    /** Same arguments as the client sends */
    private function pickArgs(array $operation): array {
        $args = $operation["args"];
        $targets = array_values(array_diff($args["target"] ?? [], ["payment"]));
        if (isset($args["skipname"]) && (!$targets || $this->random->getInt(0, 3) == 0)) {
            return self::SKIP;
        }
        if ($operation["type"] == "setuppick") {
            return ["target" => $this->pickSetup($targets)];
        }
        if ($args["ttype"] == "token_array") {
            $count = $this->random->getInt(1, max(1, min(count($targets), (int) $operation["count"])));
            return ["target" => $this->pickSome($targets, $count)];
        }
        return $args["ttype"] && $targets ? ["target" => $this->pick($targets)] : [];
    }

    private function pickSetup(array $cards): array {
        $ofType = fn($type) => array_values(array_filter($cards, fn($card) => str_starts_with($card, "card_$type")));
        return array_merge($this->pickSome($ofType("corp"), 1), $this->pickSome($ofType("prelude"), 2), $this->pickSome($ofType("main"), 4));
    }

    private function pickSome(array $list, int $count): array {
        return array_slice($this->random->shuffleArray($list), 0, $count);
    }

    private function pick(array $list): mixed {
        if (!$list) {
            throw new BgaSystemException("Nothing to pick from");
        }
        return array_values($list)[$this->random->getInt(0, count($list) - 1)];
    }
}
