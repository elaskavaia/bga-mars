# Harness

Plays the real game code in memory, without BGA and without a database, and renders the page with the real
client code. Ported from `../bga-euro`, adapted to `states.inc.php` and dojo.

## Usage

- `npm run play` - play the default scenario, then render it
- `npm run play:only -- tests/Harness/plays/midgame.json <dir>` - play a scenario into a directory
- `npm run play:render -- <dir>` - render what was played there
- Without a directory both use `tests/Harness/staging` (not in git)

Output:

- `snapshot.png`, `snapshot.html` - the page as the player sees it
- `gamedatas.json` - what the client gets on page load
- `notifications.json` - what the client got during the game
- `state.json` - the whole game, `GameDriver::loadState` continues from it

Both commands print errors and exit with 1 if there are any, a PHP warning stops `play:only`. It also prints soft
blocks and the moves that were offered but the server refused, those do not change the exit code. Set `HARNESS_WIDTH` and `HARNESS_HEIGHT` for the
screenshot size, `CHROME_BIN` for the browser.

## Scenario

JSON in `tests/Harness/plays`, all fields are optional:

- `players` - number of players
- `options` - by `$varname` from `gameoptions.json`, i.e. `{ "prelude": 1, "map": 2 }`
- `seed` - a seed always gives the same game
- `moves` - number of random moves to make
- `generation` - play random moves until this generation
- `seat` - id of the player to render: 10, 12, 14 and so on, the first awaited one by default
- `prefs` - user preferences by id, i.e. `{ "100": 2 }` for the cardboard theme

## In tests

```php
$driver = new GameDriver(new GameWrapper());
$driver->start(2, ["colonies" => 1], $seed);
$driver->resolve($playerId, $operationId, ["target" => $card]);
(new RandomPlayer($driver, $seed))->play(100);
$driver->getErrors(); // errors that the game caught and only logged, should be empty
```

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
- Notifications are recorded but not replayed in the client, there are no animations
- The page has only the BGA elements and styles that the game needs, colors and spacing around the game differ
- A framework function that is not faked does nothing, `render.js` lists the ones that were called
