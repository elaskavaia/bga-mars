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
- [ ] **Two unplayable preludes give 15 MC instead of 30 (BGA #197272; duplicates #232402, #229191).** Prelude sell mechanism, not investigated.
- [ ] **Research Outpost city, then a 6 MC payment that cannot be paid, no undo after a card draw (BGA #261172).** Looks like the Hellas south pole family of #171254, reported after v261018-2203. Card and hex not verified, log is archived.
- [ ] **13 plants gone between moves 590 and 591 before the final greenery (BGA #262937).** Table 965439164, log is archived. Not investigated.
- [ ] **JS error "Cannot read properties of null (reading 'parentElement')" (no report).** Studio errors 920109, 907637, 902246 and others, about 30 events since 2026-11-29, still live on 261215-0159, stack is in our terraformingmars.js. Not investigated.
- [ ] **Undo refused with "Unexpected error" (BGA #260626).** Its table logs the server error "The stored UNDO corresponds to another player's turn : you cannot restore it" (studio error 801077, 691 events, plus 881296), from `bgaUndoRestorePoint` when `undo_moves_player` is not the active player. Not the undo hang; cause not investigated.
- [ ] **Asteroid Mining Consortium button says "Decrease Titanium Production", without "Any Player" and the gain (seen in a screenshot of BGA #175525).** `getRulesFor` cuts the key at the last `_`, so `npu_Any:pu` finds `op_npu`. Great Escarpment Consortium (`nps_Any:ps`) probably too, not checked. The client test of #175525 expects the wrong label, change it with the fix.
- [ ] **JS error "Cannot read properties of undefined (reading 'selected')" (no report).** Studio error 925902, table 970769675, on 261228-2027. Probably the custom payment dialog, `custom_pay.selected` in GameXBody.ts. Not investigated.
- [ ] **Restricted Area on the Hellas south pole with 5 MC left, Mars University triggered, then the 6 MC payment cannot be paid and undo returns to the same place (BGA #264711).** Looks like the south pole family of #171254 and #261172, table 970943194, reported on v261228-2027. Not investigated, no test.
- [ ] **Blue Colonies cards show code, wrong or missing icons in the synthetic view (BGA #207707, #173849, #170478, #199524).** Fixed in 5e1480e, not deployed yet. Set all four to Fixed after the deploy. #207707 also says that Jovian Lanterns has no VP total in the "Pile Contents" view: the view copies the card, so it should have the counter now, not tried.
- [ ] **Urban Decomposers: code in the tooltip, "requirements not met" icon in the wrong place (BGA #172745).** The client could not draw a requirement of two parts. Tooltip fixed in aa085f0, the icon in the commit with the number, not deployed yet. Set to Fixed after the deploy.
- [ ] **Arklight shows no VP total in the synthetic view (BGA #174609).** The client had the counter only on project cards. Fixed in the commit with the number, not deployed yet. Set to Fixed after the deploy.
- [ ] **Card found by "draw until a tag" stays on the map for the other players (BGA #121470, set to Fixed in April 2024 but it was not).** Fixed in e836cb1, not deployed yet. Checked in Studio with Acquired Space Agency.

## Triage run log

- 2026-10-18 (partial, fixes only): searched unresolved report titles and all 66 Confirmed reports (full text) for bugs fixed by 5afe39f (pole and card rule reorder, v261018-2203). Fixed: #220016, #202081, #168636, #189092 (default template). #184677 already Fixed. Not fixed and tracked above: #171254, #173222, #204898, #180335, #225898. Marker not set.
- 2026-12-14 (partial, undo hang cluster): read #261870, #261880, #262178, #262246, #261663, #258757, #258462; no studio log entries for their tables. Cause matched bga-scholars 1b13795, fixed in a9b5d53, verified in Studio. No report status changed yet (waits for deploy). Marker not set.
- 2026-12-14 (after deploy v261215-0159): Fixed the undo hang cluster, 25 reports (default template): #258462, #261870, #261880, #262178, #262246, #261663, #258757, #260078, #260031, #259657, #258496, #260039, #260914, #260898, #260295, #260026, #259313, #259121, #259073, #258965, #258872, #258778, #257936, plus #261561 and #260062 (opponent counters stale after undo until F5, same crashed reload). Left open: #260626 (different server error, tracked above), #259927 (BGA GS14 service error, not undo), #258886 (live score freeze, not undo). Recheck next run: no live events on 261215-0159 yet. Marker not set.
- 2026-12-28 (partial, live score cluster and reports of the last 30 days): root cause of #258477 found (framework calls `initScoreCtrl()` again after the game `setup()`, which resets the score panel to the DB score), fixed in f140395. Duplicate of #258477: #264304, #264085, #263819, #263516, #263436, #263337, #263134, #262217, #258886. Works for me, BGA platform errors with a clean table log (Dec 2, 5, 6, 14, 20, 27): #264202, #264186, #264162, #264150, #264117, #263011, #262062, #261996, #260816, #260794, #260782, #260764, #260726, #260684, #260510, #259984, #259970, #259945, #259927, #259926. Works for me, no detail, inside those windows: #264101, #262007, #260790, #260761, #260725, #260703. Not a bug: #264403 (Celebrity was a 3-3 tie). No new undo hang report since v261215-0159. Not done: other open reports, the outage sweep of the other games. Marker not set.
- 2026-12-28 (after deploy v261228-2027): Fixed #258477 (default template), no other unresolved report matches this fix. Known leftover: when the game ends without a page reload, the panel shows TR with live scoring hidden and a positive score for a lost solo game, seen in Studio. Recheck next run: no new live score reports on 261228-2027. Marker not set.
- 2026-12-30 (partial, score reports since v261228-2027, read only): no score report since the deploy, new or updated, but it is only 34 hours, recheck in a few days. Read about 125 older score reports: no open one is left over from #258477. Proposed, nothing posted: #264569 Not a bug (Inventrix and Adaptation Technology add up to 4 steps); #264485, #264486, #264499, #264522, #264512 Works for me (within 5 minutes on 2026-12-29, probably a BGA outage, no errors in the studio log). Unresolved and not investigated: #163819 (score above TR with live scoring off, maybe after undo), #248867, #222261, #199524, #174609 (VP number on a card). Marker not set.
- 2026-12-30 (after deploy v261230-1733): Fixed (default template): #220957, #176090 (silver medal after a shared first place, found by searching the titles), #175525, #173665. No report matches the live score fix; #263122 is only similar (Miner changed hands in the last production, already Not a bug). Zero award and live score checked in Studio, the medal and the translated buttons only by tests. Not triaged: #264711 (tracked above). Recheck next run: new award and score reports on 261230-1733. Marker not set.
- 2026-12-30 (partial, 40 most voted unresolved reports with more than one vote that are not tracked here): none is fixed by v261230-1733. Duplicate: #234036, #248190, #257206, #260058, #232412, #243702 of #230593 (dark mode, cards and scoring unreadable); #223786 of #136326 (tiles too big in phone portrait mode, #221771 and #221963 are probably the same, left open); #229191, #232402 of #197272; #214639 of #208087 (Robotic Workforce on Immigrant City does not lower energy production); #230490 of #169807 (trade shows an extra 3 MC). Works for me, BGA outages: #246178, #246179 (Sep 24, 504 errors); #264485, #264486, #264499, #264512, #264522 (Dec 29); #264681, #264683 (Dec 30). Studio log is empty for the December tables, except a BGA database timeout for #264681 (error 913089). #195391 (card names in log lines stay in English) is not covered by the button fix. Outage sweep of the other games, found by bug mails in Gmail (Sep 24 20:30-22:45 UTC, Dec 29 07:30-08:30 UTC, Dec 30 07:00-08:00 UTC), Works for me: galacticcruise #264517, #246357; kingdomino #264473, #246345; tapestry #246234, #246199, #246193; hive #246232. Wayfarers #246236 and #246228 were already closed. The studio log is empty for the two December tables, too old for September. Marker not set.
