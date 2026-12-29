# Venus Next expansion

Status: active on branch `venus` since 2026-12-29, with placeholder graphics.

## Progress

- [x] Safety net: harness and tests of the existing game, `main` is at that commit (details below)
- [ ] Graphics
  - [ ] Request from FryxGames
  - [ ] Replace the placeholders
- [ ] Venus parameter, option and setup
  - [x] Game option, Venus material only in Venus games
  - [x] Venus scale: operation `v`, bonuses at 8% and 16%
  - [x] Air Scrapping standard project
  - [x] Requirement adjustment is 2% per step
  - [x] Solo game is won only with maximum Venus
  - [x] Client: Venus in the panel with the parameters
  - [ ] Venus tag counter
  - [ ] Hoverlord milestone and Venuphile award
  - [ ] Venus corporations option, World Government option (both variants in the rules)
- [ ] World Government
  - [ ] End of generation stops for the choice of the first player
  - [ ] Parameter and ocean without rewards, triggers still work
- [ ] The 39 simple cards
  - [ ] Material for the cards
  - [ ] 4 city areas outside of Mars
  - [ ] Asteroid resource
- [ ] New operations: 4 projects, 2 corporations
- [ ] Shared code changes: 6 projects, 3 corporations
- [ ] Client
  - [x] Standard projects panel from the printed card, with rows for a colony and Buffer Gas
    - [ ] The colonies tile still has "17: build colony" printed, but in Venus games the project is only in the panel
  - [ ] Venus board under the main board (mockup in `staging/scratch/venus-board`)
    - [ ] The hexes are as big as on the map: board width is `var(--hex-width) / 0.1478`, so it also follows the map zoom
    - [ ] Cardboard theme: the whole printed board, `venus_board_0-30.png`, with a cube on the scale
    - [ ] Digital theme: no board picture, only the scale cut out of it and 4 city placeholders, as the main board
      has its oxygen scale and the areas of Phobos and Ganymede
  - [ ] City areas: check which name goes to which place, the art has no names
  - [ ] Cards, requirements and tooltips. Fix the requirement of C48 first (see TODO_VENUS.md), it breaks
    more with an icon for `v`
- [ ] Bugs of the existing game in [TODO_VENUS.md](TODO_VENUS.md), on `main`

## Ground rules

- No rewrite of the old code, change shared files as little as possible
- Venus code goes in its own files (material CSV, PHP, TypeScript, SCSS), shared files only get small hooks
- Do not deploy option 111 before the cards and World Government are done, players could switch it on
- Placeholder graphics stay minimal, they will be replaced by the real art

## Permission

- Feb 2025: FryxGames said they would love to have Venus and Colonies on BGA if development costs stay reasonable
- Colonies was done first, no Venus contract found
- Gmail thread: "Terraforming Mars art assets for map expansions"

## Rules

- Exact rulebook text: [RULES_VENUS.md](RULES_VENUS.md)
- Official PDF: `~/Develop/bga/bga-assets/Mars/Venus/TM_VENUS_ENG_RULESi.pdf`, from https://fryxgames.se/wp-content/uploads/2023/07/TM_VENUS_ENG_RULESi.pdf

## Graphics

The Venus board and the icons are found, the cards are not, and no sign they were ever requested or sent.
Searched mostly by file name: local Mars assets, Downloads, Documents, Pictures, Gmail, Dropbox, Google Drive.

Venus-related files we do have, in `~/Develop/bga/bga-assets/Mars`:

- `Venus-Headline_JacobFryxelius.psd` - logo, in `Prelude/TM_PRELUDE - kopia/TM_PRELUDE_BOXFRONT/Links`
- `Venus/VenusBoard` - collected from the Amazonis punchboard and the rulebook PDF:
  - `PunchboardVenusEXTRA_BG1.jpg`, `PunchboardVenusEXTRA_BG2.jpg` - originals, print quality
  - `venus_board_0-30.png` - normal board, bonus at 8 (card) and 16 (TR)
  - `venus_board_0-33.png` - board with a longer scale, bonus at 8 (card), 16 (colony) and 22 (TR)
  - Venus icon, Venus tag, floater, wild resource, Hoverlord, Venuphile - small, from the PDF
- `Colonies/floater.png` - floater icon

To request from FryxGames:

- All project and corporation cards, with text and without text
- Milestone, award and icons in print quality

## Where existing assets came from

- `Terraforming Mars.zip` (20 GB, in the Mars assets folder) - from Asmodee, WeTransfer link, Apr 2023
  - Has base game, Prelude, Hellas/Elysium; nothing for Venus except the logo above
  - Link has likely expired, treat the local zip as the only copy
  - Only partly extracted: `Prelude`, and at least some of `Assets/Boardgame` (as `Original/Boardgame`); not compared file by file
- Maps (Amazonis/Vastitas, Hellas/Elysium) - from FryxGames, Dropbox links, Nov 2024
- Colonies, plus base game and Colonies cards without text - from FryxGames, Dropbox links, Mar 2025

## Already in code

- 5 Venus corporations (Aphrodite, Celestic, Manutech, Morning Star Inc., Viron) commented out in `misc/cards_material.csv`
- `tagVenus` tracker in `misc/tracker_material.csv`
- World government step is only a comment in `modules/PGameXBody.php` ("step 2: world goverment: venus only")
- Card data for all 49 projects (213-261) and 5 corporations in `misc/other/data.txt`: cost, tags, requirements, effect text. Source unknown, check wording against the real cards

## Code scoping

From reading the code, nothing prototyped yet. No change expected in the core engine (machine, token store).
`v` below is the proposed name for the Venus parameter: op `v`, tracker `tracker_v`, max 30, 2 per step.

New, does not touch the main game:

- `Operation_v`, modeled on `Operation_t`
- 8% and 16% bonuses as `param_v_8` and `param_v_16` material, already read by `effect_increaseParam`
- CSV rows: cards, corporations, Air Scrapping, Hoverlord (`resFloater`), Venuphile (`tagVenus`)

Shared code, behind `isVenusVariant()`:

- Game option, setup, deck filtering in `createTokens`
- `tracker_v`, Venus tag tracker, milestone, award and the 4 city areas exist only in Venus games
- `evaluateTerm`: requirement delta is doubled only for `t`, needs the same for `v`
- Solo win check in `effect_finalScoring` must also require max Venus
- Client: Venus board and scale, city areas, tag counter, 6th milestone and award
- Do NOT add Venus to `getTerraformingProgression`, it decides game end

World Government, highest risk because every game runs this code:

- `effect_endOfTurn` runs straight through, it has to stop for the first player's choice and then continue
  with colony production, first player change and research
- `effect_increaseParam` always gives TR and bonuses, needs a mode without rewards that still fires
  triggers; ocean placement needs the same
- Add tests for non-Venus end of generation first

## Card sorting

39 fit existing operations, 6 need a new operation, 9 need a shared code change.

### 1. Existing operations (39 projects)

Just CSV rows once `v` and the city areas exist:

- 213-217, 220, 221, 223-236, 240, 242, 243, 246, 248-261

Watch out for:

- 220 Dawn City, 236 Luna Metropolis, 248 Stratopolis: need the reserved city areas (238 too, see below)
- 230 Gyropolis: summing Venus and Earth tags counts each wild tag twice
- 243 Rotator Impacts: new Asteroid resource type, needs material and an icon

### 2. New operation (4 projects, 2 corporations)

- 219 Corroder Suits, 238 Maxwell Base: add a resource of any type to a Venus card, one op for both
- 218 Comet for Venus: M removal limited to players with a Venus tag
- 247 Sponsored Academies: every opponent draws a card
- Celestic: first action searches for floater icons, needs a new material flag on cards (`holds` is not enough)
- Viron: reuse an action already used this generation

### 3. Shared code change (6 projects, 3 corporations)

- 237 Luxury Foods, 239 Mining Quota, 241 Omnicourt, 244 Sister Planet Support, 245 Solarnet: need several
  different tags, and one wild tag would satisfy all of them. `evaluateTerm` only special-cases card 135
- 222 Dirigibles: floaters as payment, `Operation_nmM` hardcodes Psychrophiles. Better to make card resource
  payment generic than add a second special case
- Aphrodite: `effect_increaseParam` must fire a trigger per Venus step, for any player and World Government
- Manutech: hook in `effect_incProduction`
- Morning Star Inc.: requirement delta for Venus only, `pdelta` applies to all parameters

## Safety net

To do before any Venus change, so we can tell if the existing game breaks. No Venus code until all of it is
committed: `main` can then fast-forward to that commit, and production fixes can use it. An existing bug found on
the way gets its own commit.

What we have: unit tests on in-memory tokens and machine, a few mocha tests, the harness, scripted turns.
Bugs found on the way are in [TODO_VENUS.md](TODO_VENUS.md).

### Harness

Plays the real server code without BGA and renders the page with the real client code to HTML and PNG.
Port from `../bga-euro` (`misc/docs/HARNESS.md`, `tests/Harness`).

Checked 2026-12-29 with a throwaway script on `GameUT`: 2-player base game setup runs in memory, dispatch stops
at the corporation pick, `getAllDatas` returns data. Not checked: playing past that point.

Server part:

- Reuse the idea of `GameDriver` (steps, save/load state, notifications), but state handling is different:
  states come from `states.inc.php` and call `st_*` / `arg_*` / `action_*`, not state classes
- `GameWrapper` on top of `GameUT`: options per scenario, player count, active player set before setup
- `TokensInMem` and `MachineInMem` need save and load to JSON
- Undo writes SQL directly, leave it stubbed at first. `BgaTestDb` alone does not lift that: the stub
  `mysql_fetch_assoc` always returns an empty row, fix it in `../bga-sharedcode` first
- The stub `error()` only records into `$game->_errors`, so the harness has to fail when it is not empty

Client part:

- Load the compiled `terraformingmars.js`, as `tests/LiveScoring.spec.ts` already does
- Fake the dojo functions we use instead of loading dojo, as `../bga-tapestry/tests/js/setup.js` does, plus
  `$`, `dijit.hideTooltip`, `ebg.popindialog`, `ebg.counter` and the `gamegui` base class with `inherited`
- Tried 2026-12-29 with a throwaway script: page setup runs without errors in both themes and the board renders.
  Not working yet: entering the corporation pick, it needs `gamedatas.gamestate`.
  Not tried: clicks, notifications, animations
- Expand `terraformingmars_terraformingmars.tpl`: one repeated block (`player_board`) and a few variables
- Screenshot with headless Chrome, same as the template

### Tests for the existing game

- [x] A few scripted turns and the final scoring of the base game (`tests/Campaign`)
- No whole games in the suite, one takes about 7 seconds. Play them by hand with the harness after a big change
- [x] End of generation: production, end of game check, colony production, first player change, research
- [x] Parameter increase: TR, bonuses, triggers, at max
- [x] Card requirements, including the temperature adjustment and wild tags
- [x] Card resources as payment (Psychrophiles)
- [x] Which cards are in the deck for each option, solo win check
- [x] Client: page load, what Venus will touch, live updates, dialogs (`tests/ClientPage.spec.ts`)
- Snapshots of the base game and Colonies: render them from the last commit before Venus and compare by eye. Not kept in
  git, the seeds always give the same game
