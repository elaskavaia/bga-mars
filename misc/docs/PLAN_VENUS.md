# Venus Next expansion

Status: active on branch `venus` since 2026-12-29. The cards will need placeholder graphics.

## Progress

- [x] Safety net: harness and tests of the existing game, `main` is at that commit (details below)
- [ ] Graphics
  - [x] Request the art (Victoria did), waiting for the files
  - [ ] Replace the placeholders
- [x] Venus parameter, option and setup
  - [x] Game option, Venus material only in Venus games
  - [x] Venus scale: operation `v`, bonuses at 8% and 16%
  - [x] Air Scrapping standard project
  - [x] Requirement adjustment is 2% per step
  - [x] Solo game is won only with maximum Venus
  - [x] Client: Venus in the panel with the parameters
  - [x] Venus tag counter
  - [x] Hoverlord milestone and Venuphile award, at the sides of the Venus board in both themes. Backup plan if that does
        not work out: standing on the upper edge of the milestones and awards strip, never over the headlines
  - [x] World Government option
  - [x] Venus corporations option, with the corporations
- [x] World Government
  - [x] End of generation stops for the choice of the first player: operation `gov`, then `solar` does the rest
  - [x] Parameter and ocean without rewards, triggers still work. The ocean at 0 C and the temperature step at 8% oxygen
    still happen, the rulebook is not clear about it, the open source version does the same
- [x] The 39 simple cards
  - [x] Material for the cards
  - [x] Look of the cards until the art comes: both themes draw them like the digital theme draws the base game, with a
    plain background instead of the art
  - [x] 4 city areas outside of Mars, the cards that use them come later
  - [x] Asteroid resource, its icon is a drawn stand-in until there is art
- [x] New operations: 4 projects, 1 corporation
  - [x] Sponsored Academies: `drawOpp`
  - [x] Corroder Suits, Maxwell Base: `oresVenus`
  - [x] Comet for Venus: `nm_AnyVenus`
  - [x] Viron: `reactivate`
- [x] Shared code changes: 6 projects, 4 corporations
  - [x] Dirigibles: next to Psychrophiles in `Operation_nmM`, two cards do not need a general solution
  - [x] Luxury Foods, Mining Quota, Omnicourt, Sister Planet Support, Solarnet: a wild tag is only one of several different tags
  - [x] Aphrodite: event `raise_v`, `effect_increaseParam` sends one for every parameter
  - [x] Morning Star Inc.: event `onPre_delta_v`, every requirement sends one for its parameter next to `onPre_delta`
  - [x] Celestic: `draw(Floater)` finds the floater icon, which is not a tag
  - [x] Manutech: event `raise_ps` and so on, `effect_incProduction` sends one for every production
- [ ] Client
  - [x] Look of the corporations until the art comes: name, texts and tag on a plain card. The tag and the logo are in
    `Venus.scss` for each corporation. Victory points are only in the tooltip
  - [x] Names of the 5 corporations in `value_labels` of `stats.json`
  - [x] Standard projects panel from the printed card, with rows for a colony and Buffer Gas
    - [x] "17: build colony" that is printed on the colonies tile does the same as the panel
  - [ ] Venus board under the main board
    - [x] The hexes are as big as on the map: board width is `var(--hex-width) / 0.1478`, so it also follows the map zoom
    - [x] Both themes: the whole printed board, `venus_board_0-30.png`, with a cube on the scale
    - [ ] Later, digital theme: no board picture, only the scale cut out of it and 4 city placeholders, as the main board
      has its oxygen scale and the areas of Phobos and Ganymede
  - [ ] Amazonis has its own Venus board, up to 33%
  - [x] City areas: the art has no names. Luna and Dawn City are next to the Moon and Mercury in the picture, the order of
    Stratopolis and Maxwell Base is from the open source version
  - [x] Icons, requirements and tooltips of the 39 simple cards
  - [ ] Icons, requirements and tooltips of the other cards. Fix the requirement of C48 first (see TODO_VENUS.md), it breaks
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

The Venus board and the icons are found. The cards are not, they are requested and we wait for them.
Searched mostly by file name: local Mars assets, Downloads, Documents, Pictures, Gmail, Dropbox, Google Drive.

Venus-related files we do have, in `~/Develop/bga/bga-assets/Mars`:

- `Venus-Headline_JacobFryxelius.psd` - logo, in `Prelude/TM_PRELUDE - kopia/TM_PRELUDE_BOXFRONT/Links`
- `Venus/VenusBoard` - collected from the Amazonis punchboard and the rulebook PDF:
  - `PunchboardVenusEXTRA_BG1.jpg`, `PunchboardVenusEXTRA_BG2.jpg` - originals, print quality
  - `venus_board_0-30.png` - normal board, bonus at 8 (card) and 16 (TR)
  - `venus_board_0-33.png` - for Amazonis: longer scale, bonus at 8 (card), 16 (colony) and 22 (TR). Not used yet, all maps have
    the normal one
  - Venus icon, Venus tag, floater, wild resource, Hoverlord, Venuphile - small, from the PDF
- `Colonies/floater.png` - floater icon
- `Venus/FireShot Capture 187 - TM Cards List - [ssimeonoff.github.io].pdf` - all 49 projects and 5 corporations, from a fan
  site. Reference for icons and text, not for use in the game. The 3 cards at the end are for Turmoil. Compared with
  `misc/other/data.txt` by eye: costs are the same. In `data.txt` these were wrong and are fixed: Venusian Plants (261) has a plant tag, not
  microbe. Venus Soils (257), not Venus Soil. Venusian Insects (260) holds microbes

Still missing:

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

- 5 Venus corporations (Aphrodite, Celestic, Manutech, Morning Star Inc., Viron) commented out in `misc/cards_material.csv`, all are done in `misc/venus_material.csv`
- `tagVenus` tag type in `misc/tracker_material.csv`, its tracker is in `misc/venus_material.csv`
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

39 fit existing operations, 5 need a new operation, 10 need a shared code change.

### 1. Existing operations (39 projects)

Just CSV rows once `v` and the city areas exist:

- 213-217, 220, 221, 223-236, 240, 242, 243, 246, 248-261

Watch out for:

- 220 Dawn City, 236 Luna Metropolis, 248 Stratopolis: need the reserved city areas (238 too, see below)
- 230 Gyropolis: summing Venus and Earth tags counts each wild tag twice
- 243 Rotator Impacts: new Asteroid resource type, needs material and an icon

### 2. New operation (4 projects, 1 corporation)

- 219 Corroder Suits, 238 Maxwell Base: add a resource of any type to a Venus card, one op for both
- 218 Comet for Venus: M removal limited to players with a Venus tag
- 247 Sponsored Academies: every opponent draws a card
- Viron (done): `reactivate` is `activate` for the cards already used this generation

### 3. Shared code change (6 projects, 4 corporations)

- 237 Luxury Foods, 239 Mining Quota, 241 Omnicourt, 244 Sister Planet Support, 245 Solarnet (done): need several
  different tags, and one wild tag is only one of them. Their `pre` adds `tagWild` itself, as card 135 does, see
  `isDifferentTagsRequired`. Every new combination of tags needs its text in `VenusExpansion.getRequirementText`
- 222 Dirigibles: floaters as payment, `Operation_nmM` hardcodes Psychrophiles. 249 Stratospheric Birds also cost a
  floater, one has to be kept for it
- Celestic (done): no new operation, `draw(Floater)` searches the rules of the cards for floaters, see `hasFloaterIcon`.
- Aphrodite (done): `effect_increaseParam` must fire a trigger per Venus step, for any player and World Government
- Manutech (done): `effect_incProduction` fires `raise_<production>`, as `effect_increaseParam` does for parameters
- Morning Star Inc. (done): requirement delta for Venus only, `pdelta` applies to all parameters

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
