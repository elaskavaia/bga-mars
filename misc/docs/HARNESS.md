# Harness

Plays the real game code in memory, without BGA and without a database, and renders the page with the real
client code.

The PHP side is the harness of `../bga-euro`, so that fixes can be merged both ways:

- `GameDriver.php`, `HarnessGameInterface.php` - Euro's files, only changed where this game needs it. Compare with
  `diff ../bga-euro/tests/Harness/GameDriver.php tests/Harness/GameDriver.php` and keep the difference small
- `LegacyState.php` - makes a state of `states.inc.php` look like one of Euro's state classes
- `GameWrapper.php` - the game in memory, with the functions that `GameDriver` calls
- `MarsDriver.php`, `RandomPlayer.php` - only here: random play, undo, and actions that are checked and rolled back

The page (`page.js`, `render.js`, `inspect.js`, `compare.js`) is our own, for dojo.

## Usage

- `npm run play` - play the default scenario, then render it
- `npm run play:only -- tests/Harness/plays/midgame.json --output <dir>` - play a scenario into a directory
- `npm run play:render -- <dir>` - render what was played there
- `npm run play:only -- <scenario> --db <dir>/db.json` - continue from a saved game. The scenario must not
  have `debug_setup`, that starts a new one, and so does `--db` without a scenario
- `npm run play:compare` - after a change of `src/CustomRenders.ts` or the tooltips and `npm run build:ts`: the cards whose
  HTML or tooltip is not the same as in the last commit. `npm run play:compare -- main` compares with a branch, tag or
  commit. It does not see changes of the styles
- Without a directory `play:only` and `play:render` use `staging` at the top level (not in git, not synced)

Output:

- `snapshot.png`, `snapshot.html` - the page as the player sees it, with the game log, and the score summary when the
  game is over. Clicks only open the card catalog and close the dialog
- `inspect.html` - what the snapshot cannot show: all tooltips, and the elements with click handlers
- `gamedatas.json` - what the client gets on page load
- `notifications.json` - what the client got during the game
- `start.json` - `gamedatas` before the first move, and `notifications`, how many of them came before it
- `db.json` - the whole game, for `--db`
- `harness.json` - the player and the preferences to render with

Both commands print errors and exit with 1 if there are any, a PHP warning stops `play:only`. It also prints soft
blocks and the moves that were offered but the server refused, those do not change the exit code. Set
`HARNESS_WIDTH` and `HARNESS_HEIGHT` for the screenshot size, `CHROME_BIN` for the browser.

## Scenario

JSON in `tests/Harness/plays`:

```json
{
  "steps": [
    { "endpoint": "debug_setup", "players": 3, "options": { "prelude": 1, "map": 2 }, "seed": 1 },
    { "endpoint": "debug_play", "generation": 6 },
    { "endpoint": "debug_resources", "resources": { "u": 5, "pu": 1 } },
    { "endpoint": "debug_op", "type": "3nu_Any/4ns_Any/7nm_Any/nop" }
  ],
  "prefs": { "100": 2 }
}
```

- `current_player_id` - who does the steps: 10 (default), 12, 14 and so on. The page is for this player too, unless
  `debug_play` or `debug_finish` changes it
- `prefs` - user preferences by id, 100 is the theme (2 is cardboard)
- `steps` - `endpoint` is an action of the player (`action_resolve`, `action_skip`), or any `debug_` function of the
  game. The other fields are its parameters, for an action it is `args` as in
  `{ "endpoint": "action_resolve", "args": { "ops": [{ "op": 12, "target": "card_main_1" }] } }`

The steps that exist only in the harness:

- `debug_setup` - `players`, `options` by `$varname` from `gameoptions.json`, `seed` (the same seed gives the same game)
- `debug_play` - random moves: `moves` is how many, `generation` stops there, without both it plays to the end. `seed`
  is for the moves. The next steps and the page are for `player_id`, or for the first player the game waits for
- `debug_finish` - sets the global parameters to the maximum and plays to the end, see `endgame.json`. `seed` and
  `player_id` are as in `debug_play`. A whole random game takes about 7 seconds, this takes 2
- `debug_resources` - `resources` that every player has then

## In tests

Scripted turns are in `tests/Campaign`, on top of `AbstractCampaignTestCase`. The driver itself:

```php
$driver = new MarsDriver(new GameWrapper(), $outputDir);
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

- The undo of the game does nothing, it copies tables with SQL. `MarsDriver::undo` goes back to the last undo
  barrier instead
- The random player never uses custom payment, partial counts, advanced pass, "Skip All", or zombie turns, and
  always buys up to 4 cards at setup
- Arguments are not checked for allowed characters as in `terraformingmars.action.php`
- `bga_rand` always returns the minimum, so the random map is always the first one
- The undo point is not in `db.json`, undo in a continued game goes back to what was loaded
- A game continued from `db.json` shuffles differently than the original, the random state is not saved
- The tie-break score is not kept
- Moving a token that does not exist creates it, on the server nothing happens
- In the snapshot notifications only fill the game log. Tests replay them, but without animations
- The page has only the BGA elements that the game needs. Their styles are in `tests/Harness/common.css`, copied from
  `../bga-viscounts`, which took the values from a Studio table
- FontAwesome comes from `node_modules` (4.7, free license), only for the snapshot: on BGA the page already has it
- A framework function that is not faked does nothing, `render.js` lists the ones that were called
