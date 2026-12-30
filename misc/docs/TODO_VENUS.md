# Venus branch notes

Things found while working on the Venus branch. Nothing here is fixed yet.
The Venus work itself is planned in [PLAN_VENUS.md](PLAN_VENUS.md).

## Venus cards

* [ ] Manutech cannot play Moss (122) with 0 plants, Nitrophilic Moss (146) with less than 2, or the prelude Business
  Empire (P06) with less than 6 MC (it is sold for 15 MC instead, and the setup warns about it, `bc`). By RULES_FAQ.md
  ("What order do you resolve the effects/triggers of a card that you play?") the production may come first, and what it
  gives pays for the card. Same kind of problem as Viral Enhancers (BGA #109234), which has an exception in
  `Operation_nR::noValidTargets`. `testManutechCannotPlay...` in Campaign_ProductionTest.php pin the wrong behavior,
  change them with the fix.

## Bugs in the existing game, found by the harness

They are also on `main`, so each fix gets its own commit, without any Venus code.

* [ ] Local Heat Trapping (190) with Helion: the card cost can be paid with heat, which can leave less than
  the 5 heat the card needs. Soft block, undo gets out.
  Seen with 5 heat: 1 paid for the card, 4 left.
* [ ] Herbivores (147) can be played when no player has plant production, then `npp_Any` has no target.
  Soft block, undo gets out. Other cards with `npp_Any` may have the same problem, not checked.
* [ ] Server accepts operations of an ordered chain (`,`) out of order. Invention Contest (192):
  `prediscard` was accepted before `keep`, which left `keep` with no cards.
  The client offers only the first one, so it takes a hand-made request.
* [ ] Typos in colo_material.csv: Luna Governor (C20) "Earch", Impactor Swarm (C16) "Requries", Molecular Printing (C27)
  "fo each", Titan Floating Launch-Pad (C44) "foaters"
* [ ] Colonies cards in the synthetic view of a stack (icons only), digital theme. The full view hides these icons, the art
  has its own. Fix: own icons per card (`customcard_action_...`), as in VenusExpansion.ts
  * Raw code instead of icons: C07, C19, C24, C35, C41, C44, C45, C46, C47, C49
  * Two actions mixed into one line: Atmo Collectors (C03, also wider than the card), Red Spot Observatory (C32), Titan
    Air-Scrapping (C43), and C19, C44, C45 of the list above. Martian Zoo (C24) has only the action, not the effect
  * Sky Docks (C36) shows 1 instead of -1, Warp Drive (C49) 4 instead of -4
  * Points shown as `*`: Jovian Lanterns (C18), Refugee Camps (C33), Sub-Zero Salt Fish (C42)
  * No silver background behind the icons of blue cards
* [ ] CEO's Favorite Project (149) played with no card to add to (`none`): a resource is moved to the location
  `none`, the log says "moves Resource into none" and the client reports an unknown place. Not counted anywhere, so
  no effect on the score. `Operation_acard149::effect` needs the same check for `none` as `Operation_ores`.
* [ ] Draw until a tag (`Operation_draw`): the card that a player reveals and takes stays in the reveal area on the
  pages of all other players until it is played or they reload. `getPlaceRedirect` in
  GameXBody.ts returns `nop` for the hand of another player, so the card stays in `#reveal`. It should go to `limbo`.
  After the fix, remove the exception for `reveal` in ClientPage.spec.ts.
* [ ] Pioneer Settlement (C29), digital theme: the frame of the requirement is red, but "max 1" is missing. The art has no
  text there, and `.prereq_content` is hidden for all Colonies cards. The cardboard art has it printed.
* [ ] `getCountOfUniqueTags` allows one tag type too many in games without Venus: with all 10 types and a wild tag it
  returns 11. `tagVenus` in tracker_material.csv counts as a type in every game.
* [ ] A corporation with a mandatory first action (`a1`) that passes instead never gets it. By RULES_FAQ.md it is then the
  first action of generation 2. `Operation_turn::getSpecialAction` only looks at `game_actions == 1`.
* [ ] Draw until a tag never ends if no card with the tag is left in the deck and discard: the discard is shuffled into the
  deck again and again (`Operation_draw`, `effect_drawAndRevealTag`). Hardly possible in a real game.
* [ ] The buttons of a choice stay on the page while the cards of a long search are revealed, i.e. "Draw Card in Hand x 2"
  and "Pass" at the first action of Celestic. They go away when the search ends. A click on them meanwhile is not tried.
  When a card is clicked instead (preludes) the title is empty during the search. See `onNotif` in GameXBody.ts.
* [ ] "Uncaught (in promise)" without a message in the browser console, seen a few times in Studio (table 1023919). Source
  not found, nothing visible breaks.
