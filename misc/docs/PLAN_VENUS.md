# Venus Next expansion

Status: ON HOLD until we have the Venus graphics. Scoping done 2026-12-25, no code started.

Next step: request the graphics from FryxGames (list below).

## Permission

- Feb 2025: FryxGames said they would love to have Venus and Colonies on BGA if development costs stay reasonable
- Colonies was done first, no Venus contract found
- Gmail thread: "Terraforming Mars art assets for map expansions"

## Rules

- Exact rulebook text: [RULES_VENUS.md](RULES_VENUS.md), this wins over the reference
- Paraphrased reference: [VENUS_REFERENCE.md](VENUS_REFERENCE.md)
- Official PDF: `~/Develop/bga/bga-assets/Mars/Venus/TM_VENUS_ENG_RULESi.pdf`, from https://fryxgames.se/wp-content/uploads/2023/07/TM_VENUS_ENG_RULESi.pdf

## Graphics

No Venus art found, and no sign it was ever requested or sent.
Searched mostly by file name: local Mars assets, Downloads, Documents, Pictures, Gmail, Dropbox, Google Drive.

Venus-related files we do have, in `~/Develop/bga/bga-assets/Mars`:

- `Venus-Headline_JacobFryxelius.psd` - logo, in `Prelude/TM_PRELUDE - kopia/TM_PRELUDE_BOXFRONT/Links`
- `PunchboardVenusEXTRA_BG1.jpg`, `PunchboardVenusEXTRA_BG2.jpg` - punchboard backgrounds, in `TM_AMAZONIS_ALL_LANGUAGES/TM_Amazonis_Punchboard/Links`
- `Colonies/floater.png` - floater icon

To request from FryxGames:

- Venus board
- All project and corporation cards, with text and without text
- Venus tiles, milestone and award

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

## Proposed plan

Start only when the graphics are here.

1. Tests for the current end of generation, then World Government
2. Venus parameter, option and setup
3. The 39 simple cards
4. New operations, then shared code changes
5. Client: board, scale, city areas, cards
