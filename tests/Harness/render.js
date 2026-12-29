/** Renders the output of play.php to snapshot.html and snapshot.png. Usage: node render.js [dir] */
const fs = require("fs");
const os = require("os");
const path = require("path");
const { spawnSync } = require("child_process");
const { loadPage, root } = require("./page");

const dir = path.resolve(process.argv[2] ?? path.join(__dirname, "staging"));
const { dom, document, errors, tooltips, unfaked } = loadPage(JSON.parse(fs.readFileSync(path.join(dir, "gamedatas.json"), "utf8")));

const css = fs.readFileSync(path.join(root, "terraformingmars.css"), "utf8");
const layout = `#page-content { display: flex; flex-wrap: wrap; } #page-title { width: 100%; background: #eee; padding: 8px; }
  #left-side { flex: 1; min-width: 0; } #right-side { width: 280px; } .action-button { background: #4871b6; color: #fff; padding: 4px 8px; margin: 2px; }`;
const head = `<base href="file://${root}/"><style>${layout}</style><style>${css}</style></head>`;
const html = path.join(dir, "snapshot.html");
fs.writeFileSync(html, dom.serialize().replace("</head>", () => head));

const buttons = [...document.querySelectorAll("#generalactions .action-button")].map((button) => button.textContent.trim());
console.log(`title: ${document.getElementById("pagemaintitletext").textContent}`);
console.log(`buttons: ${buttons.join(" | ")}`);
console.log(`cards: ${document.querySelectorAll(".card").length}, tooltips: ${Object.keys(tooltips).length}, not faked: ${unfaked.join(", ")}`);
errors.forEach((error) => console.log(`ERROR: ${error}`));

const png = path.join(dir, "snapshot.png");
fs.rmSync(png, { force: true });
const { HARNESS_WIDTH: width = 1800, HARNESS_HEIGHT: height = 2400 } = process.env;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), "harness-"));
const args = ["--headless=new", "--disable-gpu", "--no-first-run", "--hide-scrollbars", "--allow-file-access-from-files"];
args.push(`--user-data-dir=${profile}`, `--window-size=${width},${height}`, `--screenshot=${png}`, `file://${html}`);
const browsers = [process.env.CHROME_BIN, "google-chrome-stable", "google-chrome", "chromium", "chromium-browser"].filter(Boolean);
browsers.find((name) => !spawnSync(name, args, { timeout: 90000 }).error);
fs.rmSync(profile, { recursive: true, force: true });
console.log(fs.existsSync(png) ? `-> ${png}` : "no screenshot, the browser is missing or failed");
process.exit(errors.length ? 1 : 0);
