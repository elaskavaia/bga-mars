import { expect } from "chai";
import { execFile } from "child_process";
import * as os from "os";
import * as path from "path";
import { promisify } from "util";

const fs = require("fs"); // the installed types are older than rmSync
const { loadPage } = require("./Harness/page");
const CARDBOARD_THEME = { "100": 2 };
const PARAMETERS = ["tracker_o", "tracker_t", "tracker_w", "tracker_gen"];

/** The real client on pages that the real server made, see misc/docs/HARNESS.md */
describe("Client page", function () {
  this.timeout(60000);
  const games: any = {};
  let output: string;

  before(async () => {
    output = fs.mkdtempSync(path.join(os.tmpdir(), "mars-client-"));
    const play = async (name: string, scenario: any) => {
      const dir = path.join(output, name);
      fs.mkdirSync(dir);
      const file = path.join(dir, "scenario.json");
      fs.writeFileSync(file, JSON.stringify(scenario));
      const { stdout } = await promisify(execFile)("npm", ["run", "-s", "play:only", "--", file, dir]).catch((error) => {
        throw new Error(`${error.message}\n${error.stdout}`);
      });
      expect(stdout).to.not.contain("SOFT BLOCK", "undo reloads the page on BGA, so updates after it cannot be compared");
      games[name] = (part: string) => JSON.parse(fs.readFileSync(path.join(dir, `${part}.json`), "utf8"));
    };
    const results = await Promise.allSettled([
      play("base", { players: 2, options: { prelude: 1 }, generation: 8, seed: 15 }),
      play("colonies", { players: 3, options: { prelude: 1, colonies: 1 }, generation: 5, seed: 5, prefs: CARDBOARD_THEME }),
      play("solo", { players: 1 })
    ]);
    for (const result of results) if (result.status == "rejected") throw result.reason;
  });

  after(() => fs.rmSync(output, { recursive: true, force: true }));

  function getResourceCount(page: any, card: string) {
    const holder = page.document.getElementById(`resource_holder_${card}`) ?? page.document.getElementById(card); // depends on the theme
    return holder?.dataset.resource_counter;
  }

  /** What the page shows: counters, and for every token the closest place with a stable id, state and number of resources */
  function describePage(page: any) {
    const result: any = {};
    for (const counter of page.document.querySelectorAll("[id^=counter_], [id^=player_score_]")) {
      result[counter.id] = counter.textContent;
    }
    for (const token of Object.keys(page.game.gamedatas.tokens)) {
      if (!/^(card|tile|tracker|marker|resource|fleet|award|milestone|starting)_/.test(token)) continue;
      for (const id of [token, `alt_${token}`]) {
        const element = page.document.getElementById(id);
        const place = element?.parentElement.closest("[id]:not([id^=gen_id])").id;
        if (!place || place == "limbo") continue;
        // the server does not notify the state of a funded award or a claimed milestone, nothing on the page uses it
        const state = /^(award|milestone)_/.test(token) ? "" : element.dataset.state;
        result[id] = `${place} state ${state} resources ${getResourceCount(page, token)}`;
      }
    }
    return result;
  }

  for (const name of ["base", "colonies"]) {
    describe(`with ${name}`, () => {
      let page: any;
      let server: any;

      before(() => {
        page = loadPage(games[name]("gamedatas"), games[name]("notifications"));
        server = games[name]("gamedatas").gamedatas;
      });

      const getElement = (id: string) => page.document.getElementById(id);
      const getServerState = (id: string) => String(server.tokens[id].state);

      it("loads without errors", () => {
        expect(page.errors).to.deep.equal([]);
      });

      it("shows the global parameters", () => {
        const shown = PARAMETERS.map((id) => getElement(`alt_${id}`).dataset.state);
        expect(shown).to.deep.equal(PARAMETERS.map(getServerState));
        expect(page.document.querySelectorAll("#map_middle .param")).to.have.length(3);
      });

      it("shows the tags of every player", () => {
        const counters = Object.keys(server.tokens).filter((id) => id.startsWith("tracker_tag"));
        expect(counters).to.have.length(12 * Object.keys(server.players).length);
        for (const id of counters) {
          expect(getElement(id).dataset.state, id).to.equal(getServerState(id));
        }
      });

      it("shows the number of resources on cards", () => {
        const resources = Object.values<any>(server.tokens).filter(({ key }) => key.startsWith("resource_"));
        const cards = resources.map(({ location }) => location).filter((location) => location.startsWith("card_"));
        expect(cards, "no resources in this game, it needs another seed").to.not.be.empty;
        for (const card of cards) {
          expect(getResourceCount(page, card), card).to.equal(String(cards.filter((other) => other == card).length));
        }
      });

      it("shows the whole board", () => {
        expect(page.document.querySelectorAll("#map_hexes > .hex")).to.have.length(61);
        expect(page.document.querySelectorAll(".hex.outer")).to.have.length(3);
        expect(page.document.querySelectorAll("#display_milestones > .milestone")).to.have.length(5);
        expect(page.document.querySelectorAll("#display_awards > .award")).to.have.length(5);
      });

      it("shows the score of every player in the summary", () => {
        page.game.showGameScoringDialog();
        const totals = [...getElement("scoretable").querySelectorAll(".scorecell.total")].map((cell: any) => cell.textContent.trim());
        expect(totals).to.deep.equal(["VP total", ...Object.values<any>(server.scoringTable).map(({ total }) => String(total))]);
      });

      it("shows the progress of every milestone and award", () => {
        const colors = Object.values<any>(server.players).map(({ color }) => color);
        for (const [type, show] of [["milestone", "onShowMilestonesProgress"], ["award", "onShowAwardsProgress"]]) {
          page.game[show](false);
          for (const color of ["x", ...colors]) {
            const cells = page.document.querySelectorAll(`[id^=scorecell_${color}_${type}_]`);
            expect(cells, `${type} of ${color}`).to.have.length(5);
          }
        }
        expect(page.errors).to.deep.equal([]);
      });

      it("shows medals only to players who get points for the award", () => {
        page.game.onShowAwardsProgress(false);
        let withoutMedal = 0;
        for (const award of [1, 2, 3, 4, 5].map((num) => `award_${num}`)) {
          const isOpen = getElement(`scorecell_x_${award}`).textContent.trim() != "All Claimed";
          const cells = Object.values<any>(server.players).map(({ color }) => getElement(`scorecell_${color}_${award}`));
          const counts = cells.map(({ dataset }: any) => Number(dataset.value));
          const [first, second] = Array.from(new Set(counts)).sort((a, b) => b - a);
          const isSecondAwarded = cells.length > 2 && counts.filter((count) => count == first).length == 1;
          const expected = counts.map((count) => (!isOpen ? 0 : count == first ? 1 : count == second && isSecondAwarded ? 2 : 0));
          const shown = cells.map(({ dataset }: any) => Number(dataset.position) || 0);
          expect(shown, `${award} with ${counts}`).to.deep.equal(expected);
          if (isOpen) withoutMedal += expected.filter((place) => !place).length;
        }
        expect(withoutMedal, "everybody gets points for every award in this game, it needs another seed").to.be.above(0);
      });

      it("is the same after all updates as after a reload", async () => {
        const start = games[name]("start");
        const updated = loadPage(games[name]("start")); // the page changes its data
        await updated.replay(games[name]("notifications").slice(start.notifications));

        expect(updated.errors).to.deep.equal([]);
        for (const id of PARAMETERS) {
          expect(getServerState(id)).to.not.equal(String(start.gamedatas.tokens[id].state), `${id} does not change in this game, it needs another seed`);
        }
        expect(describePage(updated)).to.deep.equal(describePage(page));
      });
    });
  }

  describe("in a solo game", () => {
    it("loads without errors and has no milestones and awards summary", () => {
      const page = loadPage(games.solo("gamedatas"));
      page.game.onShowMilestonesProgress(false);
      expect(page.document.getElementById("popin_pg_dialog_contents").textContent).to.equal("Not available in solo mode");
      expect(page.errors).to.deep.equal([]);
    });
  });

  for (const viewer of ["player", "spectator"]) {
    it(`removes a revealed card when another player takes it, seen by a ${viewer}`, async () => {
      const game = games.base("gamedatas");
      const page = loadPage(viewer == "spectator" ? { ...game, player_id: 1 } : game);
      const { document } = page;
      const { players, token_types } = page.game.gamedatas;
      const cards = Object.keys(token_types).filter((id) => /^card_main_\d/.test(id) && !document.getElementById(id));
      for (const { id, color } of Object.values<any>(players)) {
        const card = cards.pop();
        const getPlace = () => document.getElementById(card).parentElement.id;
        const moveTo = (place_id: string) => page.replay([{ type: "tokenMoved", args: { token_id: card, place_id, new_state: 0 } }]);
        await moveTo("reveal");
        expect(getPlace()).to.equal("reveal");
        await moveTo(`hand_${color}`);
        expect(getPlace()).to.equal(viewer == "player" && id == game.player_id ? `hand_${color}` : "limbo");
      }
      expect(page.errors).to.deep.equal([]);
    });
  }

  /** The game was played with the cardboard theme, its cards have no icons and texts of their own */
  const loadDigitalColonies = () => loadPage({ ...games.colonies("gamedatas"), prefs: {} });

  function createCard(page: any, id: string) {
    page.document.getElementById(id)?.remove();
    const node = page.game.createDivNode(id, "", "limbo");
    page.game.syncTokenDisplayInfo(node);
    return node;
  }

  it("shows the points only of corporations that score their resources", () => {
    const page = loadDigitalColonies();
    const corporations = Object.entries<any>(page.game.gamedatas.token_types).filter(([id]) => /^card_corp_/.test(id));
    const withPoints = corporations.filter(([, { vp }]) => /^resCard/.test(vp)).map(([id]) => id);
    expect(withPoints).to.include("card_corp_25");
    const shown = corporations.map(([id]) => id).filter((id) => createCard(page, id).dataset.show_calc_vp == "1");
    expect(shown).to.deep.equal(withPoints);
  });

  it("shows both requirements of Urban Decomposers in one frame", () => {
    const page = loadDigitalColonies();
    const requirement = createCard(page, "card_main_C48").querySelector(".card_prereq");
    expect(requirement.querySelectorAll(".prereq_content")).to.have.lengthOf(1);
    expect(requirement.querySelectorAll(".colony, .tracker_city")).to.have.lengthOf(2);
    expect(requirement.textContent.trim()).to.equal("");
  });

  it("has icons for the actions and effects of blue Colonies cards, and for the points of all", () => {
    const page = loadDigitalColonies();
    const { document, game } = page;
    const cards = Object.keys(game.gamedatas.token_types).filter((id) => /^card_main_C/.test(id));
    expect(cards).to.have.lengthOf(49);
    for (const card of cards) {
      const node = createCard(page, card);
      const parts = node.dataset.cardType == "2" ? ".card_action_icono, .card_vp" : ".card_vp"; // others show no action
      const icons = Array.from(node.querySelectorAll(parts), (part: HTMLElement) => part.innerHTML).join("");
      expect(icons, card).to.not.match(/undefined|%res%|counter\(/);
      expect(node.querySelector(".card_vp")?.textContent, card).to.not.equal("*");
    }
    const getAction = (num: string) => document.querySelector(`#card_main_${num} .card_action_icono`);
    expect(getAction("C36").textContent).to.contain("-1");
    expect(getAction("C49").textContent).to.contain("-4");
    for (const num of ["C03", "C19", "C24", "C32", "C43", "C44", "C45"]) expect(getAction(num).querySelectorAll(".groupline"), num).to.have.lengthOf(2);
  });
});
