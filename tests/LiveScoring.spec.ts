import { expect } from "chai";
import * as fs from "fs";

const ENDED = 9;
const DB_SCORE = 20;
const TR = 20;
const TOTAL = 22;

describe("Live scoring after page load", () => {
  let GameXBody: any;

  before(() => {
    const source = fs.readFileSync("terraformingmars.js", "utf8");
    GameXBody = new Function("define", "$", "_", source + "\nreturn GameXBody;")(
      () => {},
      () => ({ dataset: {} }),
      (text: string) => text
    );
  });

  /** Replays the framework load sequence, returns what the score panel shows */
  function loadPage(options: { pref?: number; tableOption?: number; ended?: boolean; dbScore?: number }) {
    const dbScore = options.dbScore ?? DB_SCORE;
    const counter = { value: dbScore, setValue: (value: any) => (counter.value = Number(value)) };
    const game = Object.create(GameXBody.prototype);
    Object.assign(game, {
      isDoingSetup: true,
      CON: { MA_STAGE_ENDED: ENDED },
      prefs: { 105: { value: options.pref ?? 1 } },
      scoreCtrl: { 1: counter },
      gamedatas: {
        gamestage: options.ended ? ENDED : 5,
        table_options: { 105: { value: options.tableOption ?? 1 } },
        players: { 1: { id: 1, color: "ff0000", name: "p1", score: String(dbScore) } }
      },
      getPlayerColor: () => "ff0000"
    });
    game.createScoringTableHTML({ 1: { total: TOTAL, total_details: { tr: TR }, details: {} } });
    counter.setValue(dbScore); // framework resets counters after setup
    game.restoreScoreCounters();
    return counter.value;
  }

  it("shows total VP when live scoring is on", () => {
    expect(loadPage({})).to.equal(TOTAL);
  });

  it("shows TR when the player hides live scoring", () => {
    expect(loadPage({ pref: 2 })).to.equal(TR);
  });

  it("shows TR when live scoring is disabled for the table", () => {
    expect(loadPage({ tableOption: 2 })).to.equal(TR);
  });

  it("shows the final score of a finished game when live scoring is hidden", () => {
    expect(loadPage({ ended: true, pref: 2, dbScore: 75 })).to.equal(75);
  });

  it("shows the negated score of a lost solo game", () => {
    expect(loadPage({ ended: true, dbScore: -1 })).to.equal(-1);
  });
});
