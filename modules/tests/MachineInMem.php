<?php

declare(strict_types=1);

/**
 * Test class for machine overriding db function to be in memory
 */
class MachineInMem extends DbMachine {
    public $xtable;

    function __construct($game = null, $table = "machine", $pool = "main", &$xtable_ref = null) {
        parent::__construct($game, $table, $pool);
        $this->xtable = [];
        if (func_num_args() > 3) {
            $this->xtable = &$xtable_ref;
        }
    }

    function escapeStringForDB($string) {
        return $string;
    }

    function getExtremeRank($getMax, $owner = null, $pool = null) {
        $ranks = [];
        foreach ($this->xtable as $row) {
            if ($row["rank"] > 0 && (!$owner || $row["owner"] === $owner) && (!$pool || $row["pool"] === $pool)) {
                $ranks[] = $row["rank"];
            }
        }
        if (!$ranks) {
            return 0;
        }
        return $getMax ? max($ranks) : min($ranks);
    }

    /** Keyed by id, and every value is a string, as the database returns them */
    private static function asRows(array $records): array {
        return array_column(array_map(fn($record) => array_map(strval(...), $record), $records), null, "id");
    }

    function all() {
        return $this->xtable;
    }

    function getOperationsByRank($rank = null, $owner = null, $pool = null) {
        if ($rank === null) {
            $rank = $this->getTopRank($owner, $pool);
        }
        $this->checkInt($rank);

        // pool only selects the rank, as in the real query
        return self::asRows(array_filter($this->xtable, fn($elem) => $elem["rank"] == $rank && (!$owner || $elem["owner"] == $owner)));
    }

    function getOperations($owner = null, $pool = null) {
        $operations = array_filter($this->xtable, function ($elem) use ($owner, $pool) {
            return $elem["rank"] >= 0 && (!$owner || $elem["owner"] == $owner) && (!$pool || $elem["pool"] === $pool);
        });
        usort($operations, fn($a, $b) => $a["rank"] <=> $b["rank"]);
        return self::asRows($operations);
    }

    function reflag($list, $from, $to) {
        $ids = $this->ids($list);
        foreach ($this->xtable as &$row) {
            if (in_array($row["id"], $ids) && $row["flags"] == $from) {
                $row["flags"] = $to;
            }
        }
    }

    function toJson(): array {
        return $this->xtable;
    }

    function fromJson(array $rows): void {
        $this->xtable = $rows;
    }

    function DbGetLastId() {
        return max([0, ...array_column($this->xtable, "id")]);
    }
    public static function DbQuery($sql, $specific_db = null, $bMulti = false) {
        //echo "dbquery: $sql\n";
        throw new feException("not implemented query");
    }

    function DbSetField($field, $value, $idOrList, $quoted = false) {
        $ids = $this->ids($idOrList);
        foreach ($this->xtable as &$row) {
            if (array_search($row["id"], $ids) !== false) {
                $row[$field] = $value;
            }
        }
    }

    public static function getCollectionFromDB($sql, $bSingleValue = false, $low_priority_select = false) {
        throw new feException("not implemented query");
    }

    function insertList($rank, $list) {
        foreach ($list as $row) {
            if (!isset($row["id"])) {
                $row["id"] = $this->DbGetLastId() + 1;
            }
            $row["rank"] = $rank;
            $row["owner"] = (string) $row["owner"]; // the insert query quotes it, so null is never stored
            if (!$row["pool"]) {
                throw new feException("");
            }
            if (strlen((string) $row["data"]) > 80) {
                throw new feException("data does not fit the column: {$row["data"]}");
            }
            $this->xtable[] = $row;
        }

        return $this->DbGetLastId();
    }

    function gettablearr($table = null, $fakeid = true) {
        if (!$table) {
            $table = $this->xtable;
        }
        $res = [];
        $filds = $this->getTableFields();
        $i = 1;
        foreach ($table as $record) {
            $flat = [];

            if ($record["rank"] == -1) {
                continue;
            }

            foreach ($filds as $key) {
                if ($key == "flags") {
                    $flat[] = $this->toStringFlags($record[$key]);
                } elseif ($key == "id" && $fakeid) {
                    $flat[] = $i;
                } elseif ($key == "parent" || $key == "pool") {
                    // ignore
                } else {
                    $flat[] = $record[$key];
                }
            }
            $res[] = implode("|", $flat);
            $i = $i + 1;
        }
        return $res;
    }

    function insertX($arr, $rank = 1, $mcount = 1, $count = 1, $owner = null, $resolve = MACHINE_OP_SEQ, $cause = "") {
        foreach ($arr as $rule) {
            $this->insertMC($rule, $rank, $mcount, $count, $owner, $resolve, $cause);
        }
    }

    function findByType($type, $index = 0) {
        $arr = $this->xtable;
        $subarr = array_filter($arr, function ($elem) use ($type) {
            return $elem["type"] === $type;
        });
        $subarr = array_values($subarr);
        if (count($subarr) == 0) {
            return null;
        }
        if (count($subarr) <= $index) {
            return null;
        }
        return $subarr[$index]["id"];
    }

    /**
     * Get specific operations info
     */
    function infos($list) {
        $ids = $this->ids($list);
        $rows = self::asRows(array_filter($this->xtable, fn($elem) => in_array($elem["id"], $ids)));
        if (count($rows) != count($ids)) {
            throw new feException("infos: Some operations have not been found!");
        }
        return $rows;
    }

    function clear() {
        foreach ($this->xtable as &$row) {
            $row["rank"] = -1;
        }
    }

    function interrupt($from = 0, $count = 1) {
        foreach ($this->xtable as &$row) {
            if ($row["rank"] >= $from) {
                $row["rank"] += $count;
            }
        }
    }
    function renice($list, $rank) {
        $ids = $this->ids($list);
        foreach ($this->xtable as &$row) {
            if (array_search($row["id"], $ids) !== false) {
                $row["rank"] = $rank;
            }
        }
    }

    function normalize() {
        $top = $this->getTopRank();
        if ($top > 1) {
            foreach ($this->xtable as &$row) {
                if ($row["rank"] >= $top) {
                    $row["rank"] = $row["rank"] - $top + 1;
                }
            }
        }
    }

    /**
     * Remove operations (its not really removed from db, but rank set to -1)
     */
    function hide($list) {
        $this->renice($list, -1);
    }

    function compact() {
        $this->xtable = array_values(array_filter($this->xtable, fn($row) => $row["rank"] >= 0));
    }

    function prune() {
        foreach ($this->xtable as &$row) {
            if ($row["rank"] > 0 && $row["count"] == 0) {
                $row["rank"] = -1;
            }
        }
    }

    function setCount($list, $count, $mcount = null) {
        $ids = $this->ids($list);
        foreach ($this->xtable as &$row) {
            if (array_search($row["id"], $ids) !== false) {
                $row["count"] = $count;
                if ($mcount !== null) {
                    $row["mcount"] = $mcount;
                }
            }
        }
    }

    public function validateOptional($list) {
        $ids = $this->ids($list);
        foreach ($this->xtable as &$row) {
            if (array_search($row["id"], $ids) !== false) {
                if (!$this->isOptional($row)) {
                    return false;
                }
            }
        }
        return true;
    }
}
