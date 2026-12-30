<?php

require_once __DIR__ . '/../misc/BgaFrameworkStubs.php';

spl_autoload_register(function ($class_name) {
    switch ($class_name) {
        case "MachineInMem":
            include "tests/MachineInMem.php";
            break;
        case "GameWrapper":
        case "GameDriver":
        case "HarnessGameInterface":
        case "LegacyState":
        case "MarsDriver":
        case "RandomPlayer":
            require_once __DIR__ . "/../tests/Harness/$class_name.php";
            break;
        case "AbstractCampaignTestCase":
            require_once __DIR__ . "/../tests/Campaign/$class_name.php";
            break;
        case "GameUT":
            include "tests/GameUT.php";
            break;
        case "terraformingmars":
            include "modules/terraformingmars.game.php";
        default:
            if (strpos($class_name, "Operation_") === 0) {
                include "modules/operations/" . $class_name . ".php";
            } elseif (file_exists(__DIR__ . "/$class_name.php")) {
                include "modules/" . $class_name . ".php";
            }
            break;
    }
});
