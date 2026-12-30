# Harness

Plays the real game code in memory, without BGA and without a database, and renders the page with the real
client code. Ported from `../bga-euro`, adapted to `states.inc.php` and dojo.

## Usage

- `npm run play` - play the default scenario, then render it
- `npm run play:only -- tests/Harness/plays/midgame.json <dir>` - play a scenario into a directory
- `npm run play:render -- <dir>` - render what was played there
- Without a directory both use `staging` at the top level (not in git, not synced)

Output:

- `snapshot.png`, `snapshot.html` - the page as the player sees it, with the game log, and the score summary when the
  game is over. Clicks only open the card catalog and close the dialog
- `inspect.html` - what the snapshot cannot show: all tooltips, and the elements with click handlers
- `gamedatas.json` - what the client gets on page load
- `notifications.json` - what the client got during the game
- `start.json` - the same as `gamedatas.json` but before the first move, and how many notifications came before it
- `state.json` - the whole game, `GameDriver::loadState` continues from it

Both commands print errors and exit with 1 if there are any, a PHP warning stops `play:only`. It also prints soft
blocks and the moves that were offered but the server refused, those do not change the exit code. Set
`HARNESS_WIDTH` and `HARNESS_HEIGHT` for the screenshot size, `CHROME_BIN` for the browser.

## Scenario

JSON in `tests/Harness/plays`, all fields are optional:

- `players` - number of players
- `options` - by `$varname` from `gameoptions.json`, i.e. `{ "prelude": 1, "map": 2 }`
- `seed` - a seed always gives the same game
- `moves` - number of random moves to make
- `generation` - play random moves until this generation
- `finish` - then set the global parameters to the maximum and play to the end, see `endgame.json`. A whole random
  game takes about 7 seconds, this takes 2
- `resources` - then give every player this much, i.e. `{ "u": 5, "pu": 1 }`
- `operation` - then offer this operation to the player whose turn it is, i.e. `3nu_Any/4ns_Any/7nm_Any/nop` of Sabotage
- `seat` - id of the player to render: 10, 12, 14 and so on, the first awaited one by default
- `prefs` - user preferences by id, i.e. `{ "100": 2 }` for the cardboard theme

## In tests

Scripted turns are in `tests/Campaign`, on top of `AbstractCampaignTestCase`. The driver itself:

```php
$driver = new GameDriver(new GameWrapper());
$driver->start(2, ["colonies" => 1], $seed);
$driver->resolve($playerId, $operationId, ["target" => $card]);
(new RandomPlayer($driver, $seed))->play(100);
$driver->getErrors(); // errors that the game caught and only logged, should be empty
```

Tests of the client are in `tests/ClientPage.spec.ts`. They play a few games with `play:only`, load the page with
`loadPage` from `page.js` and check what it shows. `replay` sends notifications to the page: after all of them it has
to show the same as a page loaded at the end. A change of the server can make a different game from the same seed. If
the test then says that something is missing in the game, pick another seed. The last argument of `loadPage` is a
function that translates, to see what stays in English.

A failed action is rolled back, as on BGA. When the random player has no legal move it uses undo and records it in
`$softBlocks`. If undo does not help the game is hard blocked (see [GAME_BLOCKING.md](GAME_BLOCKING.md)) and it
throws.

## Limits

- The undo of the game does nothing, it copies tables with SQL. `GameDriver::undo` goes back to the last undo
  barrier instead
- The random player never uses custom payment, partial counts, advanced pass, "Skip All", or zombie turns, and
  always buys up to 4 cards at setup
- Arguments are not checked for allowed characters as in `terraformingmars.action.php`
- `bga_rand` always returns the minimum, so the random map is always the first one
- A game continued from `state.json` shuffles differently than the original, the random state is not saved
- The tie-break score is not kept
- Moving a token that does not exist creates it, on the server nothing happens
- In the snapshot notifications only fill the game log. Tests replay them, but without animations
- The page has only the BGA elements that the game needs. Their styles are in `tests/Harness/common.css`, copied from
  `../bga-viscounts`, which took the values from a Studio table
- FontAwesome comes from `node_modules` (4.7, free license), only for the snapshot: on BGA the page already has it
- A framework function that is not faked does nothing, `render.js` lists the ones that were called
