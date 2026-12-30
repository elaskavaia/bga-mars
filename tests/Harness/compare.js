/**
 * What did a change of the client do to the cards? Makes the HTML and the tooltip of every card, tile, milestone and so on
 * with the client of a commit and with the current one, and prints those that differ.
 *
 *   npm run build:ts                 the current client is the compiled terraformingmars.js
 *   npm run play:compare             compare with the last commit
 *   npm run play:compare -- main     compare with any branch, tag or commit
 *
 * It compares text, so a change of the styles is not found. The material is the current one on both sides.
 * An old client may not know a new expansion, then only the games without it count.
 */
const fs = require("fs");
const os = require("os");
const path = require("path");
const { execFileSync } = require("child_process");
const { loadPage, readPage, root } = require("./page");

const DIGITAL = { digital: {} };
const BOTH_THEMES = { ...DIGITAL, cardboard: { 100: 2 } };
/** The milestones, awards and hexes are of one map, but they look the same in both themes */
const GAMES = [
  { name: "without Venus", options: { prelude: 1, colonies: 1 }, themes: BOTH_THEMES },
  { name: "with Venus", options: { prelude: 1, colonies: 1, venus: 1 }, themes: BOTH_THEMES },
  ...[1, 2, 3, 4].map((map) => ({ name: `map ${map}`, options: { map }, themes: DIGITAL }))
];
const CONTEXT = 60;
const MAX_LENGTH = 400;

const commit = process.argv[2] ?? "HEAD";
const oldScript = execFileSync("git", ["show", `${commit}:terraformingmars.js`], { cwd: root, encoding: "utf8", maxBuffer: 1 << 26 });

function startGame(options) {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), "compare-"));
  const scenario = path.join(dir, "scenario.json");
  fs.writeFileSync(scenario, JSON.stringify({ steps: [{ endpoint: "debug_setup", options, seed: 1 }] }));
  execFileSync("npm", ["run", "-s", "play:only", "--", scenario, "--output", dir], { cwd: root });
  const page = readPage(dir);
  fs.rmSync(dir, { recursive: true });
  return page;
}

function describeAll(page, script) {
  const { game, document, errors } = loadPage({ ...structuredClone(page), script });
  const texts = {};
  for (const id in game.gamedatas.token_types) {
    if (id.startsWith("card_")) {
      document.getElementById(id)?.remove();
      const card = game.createDivNode(id, "", "limbo");
      game.syncTokenDisplayInfo(card);
      texts[`${id} card`] = card.outerHTML;
    }
    texts[`${id} tooltip`] = String(game.getTooltipHtmlForToken(id));
  }
  return { texts, errors };
}

function getDifference(before = "", after = "") {
  let start = 0;
  while (start < before.length && before[start] == after[start]) start++;
  let end = 0;
  while (end < Math.min(before.length, after.length) - start && before.at(-1 - end) == after.at(-1 - end)) end++;
  const cut = (text) => {
    const part = text.slice(Math.max(0, start - CONTEXT), text.length - Math.max(0, end - CONTEXT)).replace(/\s+/g, " ");
    return part.length > MAX_LENGTH ? `${part.slice(0, MAX_LENGTH)} ... ${part.length - MAX_LENGTH} more` : part;
  };
  return `    - ${cut(before)}\n    + ${cut(after)}`;
}

const getTime = (file) => fs.statSync(path.join(root, file)).mtimeMs;
const sources = fs.readdirSync(path.join(root, "src")).filter((file) => file.endsWith(".ts"));
if (sources.some((file) => getTime(`src/${file}`) > getTime("terraformingmars.js"))) {
  console.log("WARNING: terraformingmars.js is older than src, run npm run build:ts");
}

const found = {}; // the same difference is in many games
for (const { name, options, themes } of GAMES) {
  const page = startGame(options);
  for (const [theme, prefs] of Object.entries(themes)) {
    const before = describeAll({ ...page, prefs }, oldScript);
    const after = describeAll({ ...page, prefs });
    const changed = Object.keys({ ...before.texts, ...after.texts }).filter((key) => before.texts[key] !== after.texts[key]);
    console.log(`${name}, ${theme}: ${changed.length} of ${Object.keys(after.texts).length} texts differ from ${commit}`);
    for (const [client, { errors }] of Object.entries({ [commit]: before, current: after })) {
      if (errors.length) console.log(`  ERRORS of the ${client} client: ${errors.length}, first: ${errors[0].split("\n")[0]}`);
    }
    for (const key of changed) {
      const title = `${key} (${page.gamedatas.token_types[key.split(" ")[0]].name})`;
      const difference = `${title}\n${getDifference(before.texts[key], after.texts[key])}`;
      (found[difference] ??= []).push(`${name}, ${theme}`);
    }
  }
}
for (const [difference, places] of Object.entries(found)) console.log(`\n${difference}\n    in: ${places.join("; ")}`);
process.exit(0); // the pages still have timers
