import { expect } from "chai";
import { execFile } from "child_process";
import * as os from "os";
import * as path from "path";
import { promisify } from "util";

const fs = require("fs"); // the installed types are older than rmSync
const { loadPage, readPage } = require("./Harness/page");
const CARDBOARD_THEME = { "100": 2 };
/** What players reported to be in English on buttons, here in German */
const REPORTED_BUTTONS = {
  "BGA #124609, Sabotage": {
    operation: "3nu_Any/4ns_Any/7nm_Any/nop",
    buttons: ["Entferne Titan x 3", "Entferne Stahl x 4", "Entferne M€ x 7", "Nichts tun"]
  },
  "BGA #175525, Asteroid": {
    operation: "2u+t+3np_Any",
    buttons: ["Erhalte Titan x 2", "Temperatur steigern", "Entferne Pflanzen x 3"]
  },
  "BGA #175525, Asteroid Mining Consortium": {
    operation: "(npu_Any:pu)+pm",
    buttons: ["Titanproduktion senken", "M€-Produktion steigern"]
  },
  "BGA #173665, trade with a colony": {
    operation: "9nm/3nu/3ne",
    buttons: ["Zahle M€ x 9", "Zahle Titan x 3", "Zahle Energie x 3"]
  }
};
const GERMAN: any = {
  "${you} must choose": "${you} musst eine Aktion nehmen",
  "${you} must choose order of operations": "${you} musst die Reihenfolge festlegen",
  "Remove Titanium (Any Player)": "Entferne Titan",
  "Remove Steel (Any Player)": "Entferne Stahl",
  "Remove M€ (Any Player)": "Entferne M€",
  "Remove Plant (Any Player)": "Entferne Pflanzen",
  "Do nothing": "Nichts tun",
  "Gain Titanium": "Erhalte Titan",
  "Increase Temperature": "Temperatur steigern",
  "Decrease Titanium Production": "Titanproduktion senken",
  "Increase M€ Production": "M€-Produktion steigern",
  "Pay M€": "Zahle M€",
  "Pay Titanium": "Zahle Titan",
  "Pay Energy": "Zahle Energie"
};
const PARAMETERS = ["tracker_o", "tracker_t", "tracker_w", "tracker_gen"];

/** The real client on pages that the real server made, see misc/docs/HARNESS.md */
describe("Client page", function () {
  this.timeout(60000);
  const games: any = {};
  let output: string;

  before(async () => {
    output = fs.mkdtempSync(path.join(os.tmpdir(), "mars-client-"));
    const play = async (name: string, setup: any, steps: any[] = [], prefs = {}) => {
      const dir = path.join(output, name);
      fs.mkdirSync(dir);
      const file = path.join(dir, "scenario.json");
      fs.writeFileSync(file, JSON.stringify({ steps: [{ endpoint: "debug_setup", ...setup }, ...steps], prefs }));
      const { stdout } = await promisify(execFile)("npm", ["run", "-s", "play:only", "--", file, "--output", dir]).catch((error) => {
        throw new Error(`${error.message}\n${error.stdout}`);
      });
      expect(stdout).to.not.contain("SOFT BLOCK", "undo reloads the page on BGA, so updates after it cannot be compared");
      games[name] = (part: string) =>
        part == "notifications" ? JSON.parse(fs.readFileSync(path.join(dir, `${part}.json`), "utf8")) : readPage(dir, part);
    };
    const playRandomly = (name: string, setup: any, moves: any, prefs = {}) =>
      play(name, setup, [{ endpoint: "debug_play", seed: setup.seed, ...moves }], prefs);
    const results = await Promise.allSettled([
      playRandomly("base", { options: { prelude: 1 }, seed: 15 }, { generation: 8 }),
      playRandomly("colonies", { players: 3, options: { prelude: 1, colonies: 1 }, seed: 5 }, { generation: 5 }, CARDBOARD_THEME),
      playRandomly("venus", { options: { venus: 1, colonies: 1 }, seed: 23 }, { generation: 4 }),
      playRandomly("venusTurn", { options: { venus: 1, colonies: 1 }, seed: 1 }, { moves: 2 }),
      play("solo", { players: 1 }),
      play("venusAmazonis", { options: { venus: 1, map: 4 } }),
      ...Object.entries(REPORTED_BUTTONS).map(([name, { operation }]) =>
        play(name, { options: { colonies: 1 } }, [
          { endpoint: "debug_play", moves: 2 },
          { endpoint: "debug_resources", resources: { m: 10, s: 5, u: 5, p: 5, e: 5, pu: 1 } },
          { endpoint: "debug_op", type: operation }
        ])
      )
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
        // known bug: a revealed card stays there when another player takes it
        if (!place || place == "limbo" || place == "reveal") continue;
        // the server does not notify the state of a funded award or a claimed milestone, nothing on the page uses it
        const state = /^(award|milestone)_/.test(token) ? "" : element.dataset.state;
        result[id] = `${place} state ${state} resources ${getResourceCount(page, token)}`;
      }
    }
    return result;
  }

  async function expectSameAfterUpdates(name: string, page: any, parameters: string[]) {
    const start = games[name]("start");
    const updated = loadPage(games[name]("start")); // the page changes its data
    await updated.replay(games[name]("notifications").slice(start.notifications));

    expect(updated.errors).to.deep.equal([]);
    const end = games[name]("gamedatas").gamedatas.tokens;
    for (const id of parameters) {
      expect(end[id].state).to.not.equal(start.gamedatas.tokens[id].state, `${id} does not change in this game, it needs another seed`);
    }
    expect(describePage(updated)).to.deep.equal(describePage(page));
  }

  describe("in another language", () => {
    for (const [name, { buttons }] of Object.entries(REPORTED_BUTTONS)) {
      it(`translates the buttons of ${name}`, () => {
        const page = loadPage(games[name]("gamedatas"), [], (text: string) => GERMAN[text] ?? text);
        const shown = [...page.document.querySelectorAll("#generalactions > [id^=button_]")].map((button) => button.textContent.trim());
        expect(shown).to.include.members(buttons);
        expect(page.document.getElementById("pagemaintitletext").textContent).to.match(/^You musst/);
        expect(page.errors).to.deep.equal([]);
      });
    }
  });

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

      it("is the same after all updates as after a reload", () => expectSameAfterUpdates(name, page, PARAMETERS));

      it("has nothing of Venus", () => {
        expect(page.document.querySelectorAll("#tracker_v, #card_stanproj_9, .venus_icon, #venus_board, .tracker_tagVenus, #milestone_6, #award_6, #hex_0_4")).to.have.length(0);
      });
    });
  }

  describe("with venus", () => {
    let page: any;
    before(() => (page = loadPage(games.venus("gamedatas"), games.venus("notifications"))));

    it("loads without errors", () => {
      expect(page.errors).to.deep.equal([]);
    });

    it("shows Venus next to the other parameters", () => {
      const shown = page.document.querySelector("#player_config #tracker_v").dataset.state;
      expect(shown).to.equal(String(games.venus("gamedatas").gamedatas.tokens.tracker_v.state));
      expect(page.document.querySelector("#venus_board #alt_tracker_v").dataset.state).to.equal(shown);
    });

    it("has a place on the scale for every value", () => {
      const css = fs.readFileSync("terraformingmars.css", "utf8");
      for (let value = 0; value <= 30; value += 2) expect(css).to.contain(`\n#venus_board .tracker[data-state="${value}"]`);
      for (let value = 0; value <= 33; value += value < 30 ? 2 : 1) {
        expect(css).to.contain(`\n.map_4 #venus_board .tracker[data-state="${value}"]`);
      }
    });

    it("has the longer scale only on Amazonis", () => {
      const amazonis = loadPage(games.venusAmazonis("gamedatas"));
      expect(amazonis.errors).to.deep.equal([]);
      expect(amazonis.document.querySelector(".map_4 #venus_board #alt_tracker_v")).to.not.equal(null);
      expect(amazonis.tooltips.tracker_v).to.contain("33%");
      expect(page.tooltips.tracker_v).to.contain("30%").and.not.contain("33%");
    });

    it("counts Venus tags on both boards of a player", () => {
      const { player_id, gamedatas } = games.venus("gamedatas");
      const color = gamedatas.players[player_id].color;
      const count = String(gamedatas.tokens[`tracker_tagVenus_${color}`].state);
      expect(page.document.querySelector(`#player_tags_${color} #tracker_tagVenus_${color}`).dataset.state).to.equal(count);
      expect(page.document.querySelector(`#miniboard_tags_${color} #alt_tracker_tagVenus_${color}`).dataset.state).to.equal(count);
    });

    it("has a 6th milestone and award, with tooltips", () => {
      expect(page.document.querySelector("#venus_board #milestone_6").textContent).to.equal("Hoverlord");
      expect(page.document.querySelector("#venus_board #award_6").textContent).to.equal("Venuphile");
      expect(page.tooltips.milestone_6).to.contain("7 floater");
      expect(page.tooltips.award_6).to.contain("Venus tags");
    });

    it("has the city areas with their names", () => {
      const areas = Array.from(page.document.querySelectorAll("#venus_board .hex")) as HTMLElement[];
      expect(areas.map((area) => area.dataset.name)).to.deep.equal(["Luna Metropolis", "Dawn City", "Stratopolis", "Maxwell Base"]);
      expect(page.tooltips.hex_0_4).to.contain("Reserved For").and.not.contain("Coordinates");
    });

    for (const [theme, prefs] of [["digital", {}], ["cardboard", CARDBOARD_THEME]] as const) {
      it(`draws the cards in the ${theme} theme`, () => {
        const { document, game } = loadPage({ ...games.venus("gamedatas"), prefs });
        const getPart = (card: string, part: string) => {
          if (!document.getElementById(card)) game.syncTokenDisplayInfo(game.createDivNode(card, "", "limbo"));
          return document.querySelector(`#${card} ${part}`).innerHTML;
        };
        expect(getPart("card_main_236", ".card_effect")).to.contain("tracker_tagEarth").and.contain("tracker_city");
        expect(getPart("card_main_248", ".card_action_icono")).to.contain("tracker_resFloater venus_target");
        expect(getPart("card_main_248", ".card_vp")).to.contain("1/3").and.contain("tracker_resFloater");
        expect(getPart("card_main_243", ".card_prereq")).to.contain("max 14%").and.contain("venus_icon");
        expect(getPart("card_main_243", ".card_action_icono")).to.contain("tracker_resAsteroid").and.contain("venus_icon");
        expect(getPart("card_main_222", ".card_action_icono")).to.contain("tracker_tagVenus").and.contain("tracker_resFloater").and.contain("tracker_m");
        expect(getPart("card_main_222", ".card_action_icono"), "a single icon has no number").to.not.contain("1&nbsp;");
        expect(getPart("card_main_223", ".card_action_icono")).to.contain("2&nbsp;").and.not.contain("1&nbsp;");
        expect(getPart("card_main_214", ".card_prereq")).to.contain("5").and.contain("tracker_resFloater");
        expect(getPart("card_main_239", ".card_prereq")).to.match(/tracker_tagVenus.*tracker_tagEarth.*tracker_tagJovian/).and.not.contain("tagWild");
        expect(getPart("card_main_252", ".card_prereq")).to.contain("25").and.contain("tracker_tr");

        const cards = Object.keys(game.gamedatas.token_types).filter((id) => /^card_main_2/.test(id) && game.gamedatas.token_types[id].deck == "Venus");
        expect(cards).to.have.lengthOf.at.least(39);
        for (const card of cards) expect(getPart(card, ".card_decor"), card).to.not.match(/undefined|%res%|counter\(/);
      });
    }

    it("explains the requirements of the cards", () => {
      const getRequirement = (card: string) => {
        const tooltip = page.document.createElement("div");
        tooltip.innerHTML = page.game.generateCardTooltip(page.game.getTokenDisplayInfo(card));
        return tooltip.querySelector(".tt_prereq").textContent;
      };
      expect(getRequirement("card_main_227")).to.contain("Requires Venus 10%.");
      expect(getRequirement("card_main_239")).to.contain("Requires Venus, Earth and Jovian tags.");
      expect(getRequirement("card_main_244")).to.contain("Requires Venus and Earth tags.");
      expect(getRequirement("card_main_243")).to.contain("Venus must be 14% or lower.");
      expect(getRequirement("card_main_252")).to.contain("Requires that you have at least 25 TR.");
      const cards = Object.values<any>(page.game.gamedatas.token_types).filter(({ deck, pre }) => deck == "Venus" && pre);
      for (const { key, num } of cards) expect(getRequirement(key ?? `card_main_${num}`), num).to.not.match(/Requires 0|tag[A-Z]/);
    });

    it("shows the projects of both expansions in the panel, with cost", () => {
      expect(page.document.querySelector("#display_main #card_stanproj_9").dataset.cost).to.equal("15");
      expect(page.document.querySelector("#display_main #card_stanproj_8").dataset.cost).to.equal("17");
    });

    it("builds a colony from the colonies tile as from the panel", () => {
      const clicked: string[] = [];
      for (const id of ["card_stanproj_8", "colo_fleet"]) page.document.getElementById(id).addEventListener("click", () => clicked.push(id));
      page.document.querySelector("#colo_fleet #colo_fleet_project").click();
      expect(clicked).to.deep.equal(["card_stanproj_8"]);
      expect(page.tooltips.colo_fleet_project).to.equal(page.tooltips.card_stanproj_8);
      expect(page.errors).to.deep.equal([]);
    });

    it("explains on the colonies tile too why a colony cannot be built", () => {
      const server = games.venusTurn("gamedatas");
      const { operations } = server.gamedatas.gamestate.args._private;
      const projects: any = Object.values<any>(operations).find(({ type }) => type == "stan");
      Object.assign(projects.args.info.card_stanproj_8, { q: 1, c: 1 }); // MA_ERR_COST
      const { tooltips } = loadPage(server);
      expect(tooltips.card_stanproj_8).to.contain("Insufficient Funds");
      expect(tooltips.colo_fleet_project).to.equal(tooltips.card_stanproj_8);
    });

    it("shows the cost of every project in the cardboard theme, its picture has none", () => {
      const cardboard = loadPage({ ...games.venus("gamedatas"), prefs: CARDBOARD_THEME });
      const costs = [...cardboard.document.querySelectorAll("#display_main .stanproj")].map(({ id, dataset }: any) => [id, dataset.cost]);
      expect(Object.fromEntries(costs)).to.deep.equal({
        card_stanproj_1: "X",
        card_stanproj_2: "11",
        card_stanproj_3: "14",
        card_stanproj_4: "18",
        card_stanproj_5: "23",
        card_stanproj_6: "25",
        card_stanproj_8: "17",
        card_stanproj_9: "15"
      });
    });

    it("is the same after all updates as after a reload", () => expectSameAfterUpdates("venus", page, ["tracker_v"]));
  });

  describe("in a solo game", () => {
    it("loads without errors and has no milestones and awards summary", () => {
      const page = loadPage(games.solo("gamedatas"));
      page.game.onShowMilestonesProgress(false);
      expect(page.document.getElementById("popin_pg_dialog_contents").textContent).to.equal("Not available in solo mode");
      expect(page.errors).to.deep.equal([]);
    });
  });

  it("has icons for the actions and effects of blue Colonies cards, and for the points of all", () => {
    const { document, game } = loadPage({ ...games.colonies("gamedatas"), prefs: {} });
    const cards = Object.keys(game.gamedatas.token_types).filter((id) => /^card_main_C/.test(id));
    expect(cards).to.have.lengthOf(49);
    for (const card of cards) {
      document.getElementById(card)?.remove();
      const node = game.createDivNode(card, "", "limbo");
      game.syncTokenDisplayInfo(node);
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
