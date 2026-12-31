# Bug Triage - project config and state

Game-specific configuration and running state for the `game-bug-triage` skill.
The skill itself is game-independent; everything project-specific lives here.
Read this file at the start of every triage run.

## Game reference

- **BGA game id:** 1924 (Terraforming Mars)
- **Bug list:** https://boardgamearena.com/bugs?game=1924
- **Single report:** https://boardgamearena.com/bug?id=<REPORT_ID>
- **Studio project:** https://studio.boardgamearena.com/studiogame?game=terraformingmars
- **Studio error log:** https://studio.boardgamearena.com/studioissues?game=terraformingmars - studio short name is `terraformingmars`, not the numeric id above. Add `&tableId=<TABLE_ID>` for one table, `&id=<ERROR_ID>` for one error, `&projects=frontend|backend` to filter.

The list is large (5000+ reports, mostly closed). Use the skill's bulk JSON endpoints, never page through the UI.

## Rules sources (for `rules`-type reports)

Check a reporter's claim against these before assuming the code is wrong:

1. [RULES.md](RULES.md) - base rulebook - you must read this no matter what you doing.
2. [RULES_FAQ.md](RULES_FAQ.md) - official FAQ and errata, designer rulings.
3. [RULES_PRELUDE.md](RULES_PRELUDE.md), [RULES_COLONIES.md](RULES_COLONIES.md), [RULES_HELLAS_ELYSIUM.md](RULES_HELLAS_ELYSIUM.md) - expansions and maps.

Game blocking (draw before a payment, undo barriers, south pole) is a known design problem, see [GAME_BLOCKING.md](GAME_BLOCKING.md) before triaging any "stuck" / "cannot undo" / "cannot place" report.

## Deploy model

Each deployed version gets a git tag `v<version>` and a [CHANGELOG.md](../../CHANGELOG.md) entry. To decide if a fix is live:

- Find the fix commit: `git log --oneline -i --grep='#<reportid>'` (commit messages reference `BGA #<id>`, older ones `Bug #<id>` or `#<id>:`).
- Is it in the latest tag: `git merge-base --is-ancestor <commit> <latest-tag> && echo LIVE`.
- List tags containing it: `git tag --contains <commit> --sort=creatordate | head`.

In the latest deployed tag -> **Fixed**. Committed/tagged but that tag not deployed -> **Waiting for deploy**. When unsure whether a tag is deployed, ask.

## Investigation and tests

- PHPUnit tests in `modules/tests/`, per op `Operation_<type>Test.php`; blocking scenarios in `DeadlockTest.php`.
- Run one: `npm run test -- --filter <method> modules/tests/<File>.php`.
- A reproducing test must be **green**, asserting the current buggy behavior, with a comment pinning it for `BGA #<id>` (flip the assertion when the fix lands) - see the skill's CONFIRMED note.

## Bug triage last checked

**not set** - no full triage run yet (2026-10-18 was a partial run, see the log). The first full run sets this line to `date` at run start.

## Tracked bugs

Internal record of triaged reports (root cause, fix, test) - never put this detail in a public bug comment. Blocking bugs are described in more detail in [GAME_BLOCKING.md](GAME_BLOCKING.md).

- [ ] **Experimental Forest greenery on the Hellas south pole, cards revealed then 6 MC cannot be paid, no undo (BGA #171254).** Not fixed by the `w+6nm` reorder, possibly worse: rule `2draw(Plant),forest` reveals before the greenery is placed, so the barrier comes before the 6 MC payment, and the pole is now selectable even when the payment cannot be reached. Suspected hard block, no test yet.
- [ ] **Aquifer Turbines refused with 0-2 MC although ocean adjacency would pay (BGA #173222).** Kept on purpose: reordering to `w+2pe+3nm` makes the prelude playable, which removes the 15 MC sell escape, see GAME_BLOCKING.md "Forced actions". Pinned by `DeadlockTest::testAquiferTurbinesRefused`.
- [ ] **Mars U swap must be resolved before the Research Outpost draw / Ice Moon Colony draw (BGA #204898).** Draws are postponed while a fallible op is pending. Pinned by `DeadlockTest::testMarsUSwapPostponedBeforeCity`.
- [ ] **Mars U swap blocked until Robotic Workforce copy resolves (BGA #180335).** False positive, Robotic Workforce is not playable without a target. Pinned by `DeadlockTest::testMarsUSwapPostponedBeforeCopy`.
- [ ] **Minority Refuge refused at -4 MC production with Poseidon / Luna colony (BGA #225898).** Playability ignores gains that arrive during the play. Pinned by `DeadlockTest::testMinorityRefugePoseidonRefused`.
- [ ] **Building a colony cannot be undone (BGA #243602).** Cause not investigated, possibly an unneeded barrier.
- [ ] **Two unplayable preludes give 15 MC instead of 30 (BGA #197272).** Prelude sell mechanism, not investigated.
- [ ] **Research Outpost city, then a 6 MC payment that cannot be paid, no undo after a card draw (BGA #261172).** Looks like the Hellas south pole family of #171254, reported after v261018-2203. Card and hex not verified, log is archived.
- [ ] **13 plants gone between moves 590 and 591 before the final greenery (BGA #262937).** Table 965439164, log is archived. Not investigated.
- [ ] **JS error "Cannot read properties of null (reading 'parentElement')" (no report).** Studio errors 920109, 907637, 902246 and others, about 30 events since 2026-11-29, still live on 261215-0159, stack is in our terraformingmars.js. Not investigated.
- [ ] **Undo refused with "Unexpected error" (BGA #260626).** Its table logs the server error "The stored UNDO corresponds to another player's turn : you cannot restore it" (studio error 801077, 691 events, plus 881296), from `bgaUndoRestorePoint` when `undo_moves_player` is not the active player. Not the undo hang; cause not investigated.
- [ ] **Asteroid Mining Consortium button says "Decrease Titanium Production", without "Any Player" and the gain (seen in a screenshot of BGA #175525).** `getRulesFor` cuts the key at the last `_`, so `npu_Any:pu` finds `op_npu`. Great Escarpment Consortium (`nps_Any:ps`) probably too, not checked. The client test of #175525 expects the wrong label, change it with the fix.
- [ ] **JS error "Cannot read properties of undefined (reading 'selected')" (no report).** Studio error 925902, table 970769675, on 261228-2027. Probably the custom payment dialog, `custom_pay.selected` in GameXBody.ts. Not investigated.
- [ ] **Restricted Area on the Hellas south pole with 5 MC left, Mars University triggered, then the 6 MC payment cannot be paid and undo returns to the same place (BGA #264711).** Looks like the south pole family of #171254 and #261172, table 970943194, reported on v261228-2027. Not investigated, no test.
- [ ] **Live score panel wrong when the game ends without a page reload (no report).** It shows TR when live scoring is hidden, and a positive score for a lost solo game. Seen in Studio.
- [ ] **Score reports not investigated (BGA #163819, #248867, #222261).** #163819: score above TR with live scoring off, maybe after undo.
- [ ] **"resCard" as the points text in the tooltip, "Colonies" is not translated (BGA #178635).** Not investigated.
- [ ] **Card names in log lines stay in English (BGA #195391).** Not covered by the fix of the button texts.

## Most voted reports

Top 10 unresolved bugs by votes on 2026-12-30, suggestions left out. The text is what the players say, shortened. None is investigated unless it says so.

- [ ] **Couldn't remove less than maximum plants (BGA #106981, 25 votes, Confirmed, rules).** Red cards say "remove up to X plants", but the choice is only 0 or all. Players want to pick the number, to be friendly or for tactics (leave an opponent enough for 1 forest, not 2). It was disputed in the comments, the last one says that removing less is valid.
- [ ] **Ice Asteroid rule bug (BGA #128081, 12 votes, Open, rules).** Both oceans have to be placed before the player sees the cards drawn as the placement bonus of the first one. Lake Marineris does the same.
- [ ] **Tiles and cubes not sized or located correctly (BGA #136326, 12 votes, Info needed, display).** On a phone in portrait mode, tiles on the map and cubes on the player boards are too big or misplaced, landscape or desktop mode is fine. Since January 2026 also huge player cards. Android (Galaxy S20+, Pixel), last comment 2026-12-30 from iOS with Chrome. Screenshots: https://i.postimg.cc/G2V75LRN/Screenshot-2026-08-02-08-16-34-997-com-android-chrome.jpg, https://snipboard.io/GuZPOl.jpg. #221771 and #221963 are probably duplicates, still open.
- [ ] **Firefox: 3rd prelude card is covered by a regular card, when playing as Valley Trust (BGA #158664, 11 votes, Confirmed, display).** Digital view, Headquarters in grid view, next to Automated: the grid has room for 3 cards, the third prelude goes under the green cards. F5 and a wider window do not help, Chrome is fine. One player also sees a second column of cards go below the next stack until F5. Screenshot: https://imgur.com/a/vDpQO66.
- [ ] **Missing icon of special tile on MOHOLE AREA card (BGA #123941, 10 votes, Open, display).** The icon of the special tile is not in the effect of the card, in any browser. Also on Natural Preserve (card 44), Mining Area is fine. Last comment is from May 2024. Screenshot: https://imgur.com/a/TTBocqE.
- [ ] **Dark mode makes Mars cards and scoring unreadable (BGA #230593, 8 votes, Open, display).** In the dark mode of BGA the text of the cards in hand is white on light grey, and the scoring on the right side cannot be read either. Screenshot: https://snipboard.io/Ke4TJt.jpg.
- [ ] **Hand sorting by playability is not working correctly (BGA #130905, 7 votes, Confirmed, display).** Some cards that cannot be played come first, before the playable ones. All examples are Prelude or Colonies cards: Psychophiles, Lava Tube Settlement, Space Hotels, Sub-Zero Salt Fish, Sky Docks. One comment: all Colonies cards come first, then the rest in the right order. Screenshot: https://imgur.com/a/mXcZVqG.
- [ ] **Solo setup incorrect, only one greenery placed (BGA #114408, 6 votes, Open, rules).** The log has two greeneries, but both are on the same hex. The second one should skip the hex that is taken. One comment: the starting cities were next to each other (table 490144890). Screenshot: https://imgur.com/a/UOUphlq.
- [ ] **Prelude project card shows before Prelude cards in starting hand (BGA #127136, 5 votes, Open, display).** The order is corporations, Prelude project card (P40), preludes, other projects. With the hand sorted by playability such a card is always first, see #130905. Screenshot: https://imgur.com/a/3yOGcF4.
- [ ] **Card not awarded from tile when using Mars University and Olympus Conference (BGA #129638, 5 votes, Open, rules).** Solo, table 533845178, moves 158-163. Restricted Area placed on a hex with a card bonus. The player wanted to draw first, the game refused ("before any option that could fail"). After both card effects the log says that a card is drawn, but none came.

## Triage run log

One or two lines per run: what was covered, what to recheck. No lists of closed reports or duplicates, BGA has them. What is still open goes to Tracked bugs.

- 2026-10-18 (partial): reports fixed by the pole and card rule reorder in v261018-2203, 4 Fixed.
- 2026-12-14 (partial): undo hang cluster, 25 Fixed after v261215-0159. No new report of it by 2026-12-28.
- 2026-12-28 (partial): live score cluster (#258477), Fixed after v261228-2027, 9 duplicates. 26 reports from BGA outages closed as Works for me.
- 2026-12-30 (partial): 4 Fixed after v261230-1733. Top 40 by votes: 11 duplicates, 9 reports from BGA outages closed, other games swept too. Recheck: new award and score reports.
- 2026-12-30 (partial): 9 Fixed after v261231-0249. Not checked in Studio: "requirements not met" icon of Urban Decomposers, points of Jovian Lanterns in the "Pile Contents" view.
