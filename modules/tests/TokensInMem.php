<?php

declare(strict_types=1);

/**
 * Stub class for tokens overriding db function to be in memory
 */

class TokensInMem extends DbTokens {


    static function record($arr) {
        return [
            "key" => $arr[0],
            "location" => $arr[1],
            "state" => $arr[2],
        ];
    }

    function clear_cache() {
        // 
    }
    function getTokenInfo($token_key) {
        self::checkKey($token_key);
        return isset($this->keyindex[$token_key]) ? self::asRow($this->keyindex[$token_key]) : null;
    }

    /** The database returns every value as a string */
    private static function asRow(array $record): array {
        return array_map(strval(...), $record);
    }

    function DbCreateTokens($values) {
        foreach ($values as $row) {
            $rec = static::record($row);
            $key = $rec["key"];
            if (array_key_exists($key, $this->keyindex)) {
                throw new Exception("Dupicate key $key in " . toJson($row));
            }

            $this->keyindex[$key] = $rec;
        }
    }

    function setTokenState($token_key, $state) {
        self::checkState($state);
        self::checkKey($token_key);
        if (!array_key_exists($token_key, $this->keyindex)) {
            return;
        }
        $this->keyindex[$token_key]["state"] = $state;
        return $state;
    }

    function incTokenState($token_key, $by) {
        self::checkState($by);
        self::checkKey($token_key);
        if (!array_key_exists($token_key, $this->keyindex)) {
            return;
        }
        $this->keyindex[$token_key]["state"] =   $this->keyindex[$token_key]["state"] + $by;
        return;
    }

    function moveToken($token_key, $location, $state = 0) {
        self::checkLocation($location);
        self::checkState($state, true);
        self::checkKey($token_key);
        // tests move cards of any expansion without creating them first, SQL would ignore those
        $this->keyindex[$token_key] ??= self::record([$token_key, $location, 0]);
        $this->keyindex[$token_key]["location"] = $location;
        if ($state !== null) $this->keyindex[$token_key]["state"] = $state;
    }

    /** Same matching as the SQL: type is always a prefix, location is exact unless it has a % */
    static function matchLike(string $pattern, string $value): bool {
        return preg_match("/^" . str_replace("%", ".*", $pattern) . '$/i', $value) === 1;
    }

    function getTokensOfTypeInLocation($type, $location = null, $state = null, $order_by = null) {
        $result = [];
        $prefix = $type === null ? "" : rtrim($type, "%");
        $isPattern = $location !== null && strpos($location, "%") !== false;
        $operator = $this->extractStateOperator($state);
        foreach ($this->keyindex as $key => $rec) {
            if ($location !== null) {
                if (!$isPattern && $rec["location"] !== $location) {
                    continue;
                }
                if ($isPattern && !self::matchLike($location, $rec["location"])) {
                    continue;
                }
            }
            if ($prefix !== "" && !str_starts_with($key, $prefix)) {
                continue;
            }
            if ($state !== null && !self::compareState((int) $rec["state"], $operator, (int) $state)) {
                continue;
            }
            $result[$key] = self::asRow($rec);
        }
        if ($order_by === null) {
            return $result;
        }
        [$field, $direction] = explode(" ", trim($order_by) . " ASC");
        $field = str_replace("token_", "", $field);
        uasort($result, fn($a, $b) => strtoupper($direction) == "DESC" ? $b[$field] <=> $a[$field] : $a[$field] <=> $b[$field]);
        return array_values($result);
    }

    private static function compareState(int $actual, string $operator, int $expected): bool {
        return match ($operator) {
            ">=" => $actual >= $expected,
            ">" => $actual > $expected,
            "<=" => $actual <= $expected,
            "<" => $actual < $expected,
            "<>", "!=" => $actual != $expected,
            default => $actual == $expected,
        };
    }

    function countTokensInLocation($location, $state = null) {
        self::checkState($state, true);
        return count($this->getTokensOfTypeInLocation(null, $location, $state));
    }

    function countTokensInLocations() {
        return array_count_values(array_column($this->keyindex, "location"));
    }

    function countTokensByState($location) {
        return array_count_values(array_column($this->getTokensOfTypeInLocation(null, $location), "state"));
    }

    function getTokensInfo($tokens_array) {
        self::checkTokenKeyArray($tokens_array);
        $result = array_intersect_key($this->keyindex, array_flip($tokens_array));
        if (count($result) != count($tokens_array)) {
            throw new feException("getTokens: Some cards have not been found !");
        }
        return array_map(self::asRow(...), $result);
    }

    function getExtremePosition($getMax, $location, $token_key = null) {
        $states = array_column($this->getTokensOfTypeInLocation($token_key, $location), "state");
        if (!$states) {
            return 0;
        }
        return $getMax ? max($states) : min($states);
    }

    function getTokensOnTop($nbr, $location) {
        return array_slice($this->getTokensInLocation($location, null, "token_state DESC"), 0, (int) $nbr);
    }

    function pickTokensForLocation($nbr, $from_location, $to_location, $state = 0, $no_deck_reform = false, &$was_reshuffled = null) {
        $tokens = $this->getTokensOnTop($nbr, $from_location);
        foreach ($tokens as $i => $token) {
            $this->moveToken($token["key"], $to_location, $state);
            $tokens[$i] = $this->getTokenInfo($token["key"]);
        }
        $missing = $nbr - count($tokens);
        $discard = $this->autoreshuffle_custom[$from_location] ?? null;
        if ($missing > 0 && $discard && $this->autoreshuffle && !$no_deck_reform && $this->countTokensInLocation($discard) > 0) {
            $this->reformDeckFromDiscard($from_location);
            array_push($tokens, ...$this->pickTokensForLocation($missing, $from_location, $to_location, $state, true));
            $was_reshuffled = true;
        }
        return $tokens;
    }

    // the next three are here only because the originals call the SQL versions with self::
    function getTokenOnTop($location, $no_deck_reform = true) {
        $tokens = $this->getTokensOnTop(1, $location);
        if (!$tokens && !$no_deck_reform && $this->autoreshuffle && isset($this->autoreshuffle_custom[$location])) {
            $this->reformDeckFromDiscard($location);
            $tokens = $this->getTokensOnTop(1, $location);
        }
        return $tokens[0] ?? null;
    }

    function reformDeckFromDiscard($from_location) {
        $this->moveAllTokensInLocation($this->autoreshuffle_custom[$from_location], $from_location);
        $this->shuffle($from_location);
    }

    function insertTokenOnExtremePosition($token_key, $location, $bOnTop) {
        $position = $this->getExtremePosition($bOnTop, $location);
        $this->insertToken($token_key, $location, $bOnTop ? $position + 1 : $position - 1);
    }

    /** php shuffle follows mt_srand, so a seeded game always deals the same cards */
    function shuffle($location) {
        $keys = array_keys($this->getTokensOfTypeInLocation(null, $location));
        shuffle($keys);
        foreach ($keys as $position => $key) {
            $this->keyindex[$key]["state"] = $position;
        }
    }

    function moveTokens($tokens, $location, $state = 0) {
        self::checkTokenKeyArray($tokens);
        foreach ($tokens as $key) {
            $this->moveToken($key, $location, $state);
        }
    }

    function moveAllTokensInLocation($from_location, $to_location, $from_state = null, $to_state = 0) {
        foreach (array_keys($this->getTokensOfTypeInLocation(null, $from_location, $from_state)) as $key) {
            $this->moveToken($key, $to_location, $to_state);
        }
    }

    function moveAllTokensInLocationKeepOrder($from_location, $to_location) {
        $this->moveAllTokensInLocation($from_location, $to_location, null, null);
    }

    function insertToken($token_key, $location, $state = 0) {
        foreach ($this->getTokensOfTypeInLocation(null, $location, ">=$state") as $key => $rec) {
            $this->keyindex[$key]["state"] = $rec["state"] + 1;
        }
        $this->moveToken($token_key, $location, $state);
    }

    function deleteAll() {
        $this->keyindex = [];
    }

    function toJson(): array {
        return $this->keyindex;
    }

    function fromJson(array $tokens): void {
        $this->keyindex = $tokens;
    }
}
