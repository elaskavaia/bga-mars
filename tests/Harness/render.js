/** Renders the output of play.php to snapshot.html, snapshot.png and inspect.html. Usage: node render.js [dir] */
const fs = require("fs");
const os = require("os");
const path = require("path");
const { spawnSync } = require("child_process");
const { loadPage, root } = require("./page");
const { buildInspection } = require("./inspect");

const dir = path.resolve(process.argv[2] ?? path.join(root, "staging"));
const readJson = (name) => JSON.parse(fs.readFileSync(path.join(dir, `${name}.json`), "utf8"));
const page = loadPage(readJson("gamedatas"), readJson("notifications"));
const { dom, document, errors, tooltips, unfaked } = page;

const styles = ["tests/Harness/common.css", "terraformingmars.css"].map((file) => fs.readFileSync(path.join(root, file), "utf8"));
const icons = `<link rel="stylesheet" href="node_modules/font-awesome/css/font-awesome.min.css">`;
const head = `<base href="file://${root}/">${icons}${styles.map((css) => `<style>${css}</style>`).join("")}`;
// the client code does not run in the snapshot, but the card catalog should open and dialogs should close
const script = `<script>
  document.addEventListener("click", (event) => {
    event.target.closest(".standard_popin_closeicon")?.closest(".standard_popin_underlay").remove();
    const toggle = event.target.closest(".expandabletoggle");
    if (!toggle) return;
    event.preventDefault();
    const arrow = toggle.querySelector(".icon20").classList;
    const isOpen = arrow.toggle("icon20_collapse");
    arrow.toggle("icon20_expand", !isOpen);
    toggle.closest(".expandable").querySelector(".expandablecontent").style.display = isOpen ? "block" : "none";
  });
</script>`;
const html = path.join(dir, "snapshot.html");
fs.writeFileSync(html, dom.serialize().replace("</head>", () => `${head}${script}</head>`));
fs.writeFileSync(path.join(dir, "inspect.html"), buildInspection(page, head));

const buttons = [...document.querySelectorAll("#generalactions .action-button")].map((button) => button.textContent.trim());
console.log(`title: ${document.getElementById("pagemaintitletext").textContent}`);
console.log(`buttons: ${buttons.join(" | ")}`);
console.log(`cards: ${document.querySelectorAll(".card").length}, tooltips: ${Object.keys(tooltips).length}, not faked: ${unfaked.join(", ")}`);
errors.forEach((error) => console.log(`ERROR: ${error}`));

const png = path.join(dir, "snapshot.png");
fs.rmSync(png, { force: true });
const { HARNESS_WIDTH: width = 1800, HARNESS_HEIGHT: height = 1400 } = process.env;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), "harness-"));
const args = ["--headless=new", "--disable-gpu", "--no-first-run", "--hide-scrollbars", "--allow-file-access-from-files"];
args.push(`--user-data-dir=${profile}`, `--window-size=${width},${height}`, `--screenshot=${png}`, `file://${html}`);
const browsers = [process.env.CHROME_BIN, "google-chrome-stable", "google-chrome", "chromium", "chromium-browser"].filter(Boolean);
browsers.find((name) => !spawnSync(name, args, { timeout: 90000 }).error);
fs.rmSync(profile, { recursive: true, force: true });
console.log(fs.existsSync(png) ? `-> ${png}` : "no screenshot, the browser is missing or failed");
process.exit(errors.length ? 1 : 0);
