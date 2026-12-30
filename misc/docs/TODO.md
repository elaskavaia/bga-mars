Random notes on todo items

## General

* Colonies

## Server

* Private info leak in tokensUpdate notification (PGameXBody::getTokensUpdate / notifyTokensUpdate).
  The "card" op is skipped only when `$player_id != getCurrentPlayerId()`, but the result goes out with
  notifyAllPlayers, so when the acting player is the one being updated their whole hand playability
  (card ids + info) is broadcast to everyone. State args were fixed separately via `_private`.
* [ ] The zombie check in `PGameMachine::activatePlayerAndSwitchToState` never works: it compares a color with player
  ids. So when a player who left has an effect waiting while somebody else is active, the active player resolves it.
  Mostly harmless. Do not fix only the comparison: `$operations` can have several owners, all of them would be hidden.
* [ ] Draft when the last player in turn order left: in the harness the last round ends with a stray `passdraft` prompt
  for the active player. `machineMultiplayerDistpatch` seems to go on with its loop after the state changed. Not checked
  on BGA. May get worse with the fix above.

## Studio build warnings (v261215-0159)

Build passes with 21 warnings; the red-flagged one may become blocking like the preference controls did.

* [ ] (red flag) mysql_fetch_assoc: PGameBasic.php getNextMoveId, DbTokens.php (8 sites), DbMachine.php:320, :438
* [ ] APP_DbObject base class: DbTokens.php:21, DbMachine.php:43
* [ ] table.game.php require_once: PGameBasic.php:8, PGameTokens.php:7; extend Bga\GameFramework\Table
* [ ] gamestate->table_globals: PGameTokens.php:107; use $this->bga->tableOptions->get
* [ ] gamestate->state() / state_id(): PGameBasic.php (4 sites)
* [ ] player_score via SQL: PGameBasic.php dbSetScore / dbSetAuxScore; use $this->bga->playerScore
* [ ] _() in exception: Operation_nmM.php:267; use clienttranslate
* [ ] getGameName: terraformingmars.game.php:26, delete
* [ ] JS ajaxcall: use this.bga.actions.performAction
* [ ] JS this.prefs: use this.bga.userPreferences.get
* [ ] JS this.scoreCtrl: use this.bga.playerPanels.getScoreCounter
* [ ] JS player_board_* access: use this.bga.playerPanels.getElement
* [ ] obsolete files: version.php, terraformingmars.view.php / .tpl, states 1 and 99
* [ ] gameinfos: drop is_beta, set exception_on_warning
* [ ] deprecated images game_icon.png, game_box.png, publisher.png (Game Metadata Manager)

## Client - Both layouts

* [ ] Look at the recoloring of player names in the title (upldateColorMapping, called by restoreMainBar in
  GameBasics.ts). It goes over the whole title on every notification, even when the title did not change, and
  replaces player colors with the color blind ones (#113583). Not a speed problem: about 4 microseconds in Chrome,
  but 100 ms in jsdom, so the harness runs it only once after a replay.
* [ ] Think about: the reason in the prompt goes after it, "You must choose [World Government Terraforming]". In bga-euro it
  goes first, "[World Government Terraforming] You must choose". One line in `onUpdateActionButtons_playerTurnChoice`
  (`setMainTitle` with append), but it changes the prompts of the whole game
* [ ] The points counters on cards and tiles (`data-vp`) are visible with live scoring disabled or hidden too: `getAllDatas`
  always sends `scoringTable`, and the client puts them on the cards without a check (`createScoringTableHTML`)
* [ ] A card with both an action and an effect has only one of the two texts on its face: Martian Zoo (C24), Stormcraft
  and Dirigibles (222). The icons and the tooltip show both. `createHtmlForToken` in GameXBody.ts takes
  `text_action || text_effect` (corporations the other way round), only Psychrophiles (P39) has an exception that
  joins them. Fix: always join them and remove the exception. Check with `npm run play:compare` and look whether the
  longer text fits

## Client - Digital layout

* Get assets with layout but no language and redo all cards
  * We have them, in `~/Develop/bga/bga-assets/Mars`. They have the layout, art, icons and numbers, no title and no text
  * Base game projects: `Original/Boardgame/Original_material/cards1.jpg`, `cards2.jpg`, `cards3.jpg` (1-80, 81-160, 161-208),
    same grid as `img/full/cards1.jpg` etc.
  * Base game projects and corporations in print quality, a card per page: `TMcardbaseFront_MASTER.pdf` in the same folder
  * Colonies: `Colonies/colo_cards_main_bg.jpg`, `Colonies/colo_cards_corp_bg.jpg`, print quality in
    `Colonies/TM_COLONIES_BGallcards.pdf`. The digital layout uses them already
  * Prelude: found only with English text. Venus: not found, requested

## Client - Cardboard layout


### Client Bonus Features

* Card reference - done
  * with filters - basic search added
* Sounds
* Flip animation
* Log scratch on undo

## Assets

