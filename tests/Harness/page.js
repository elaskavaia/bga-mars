/** Loads the compiled client in jsdom with the BGA page, framework class and dojo faked. */
const fs = require("fs");
const path = require("path");
const { JSDOM, VirtualConsole } = require("jsdom");

const root = path.resolve(__dirname, "../..");
const read = (file) => fs.readFileSync(path.join(root, file), "utf8");

/** Options and preferences come as definitions with a value */
function withValues(file, values = {}) {
  const definitions = JSON.parse(read(file));
  for (const id in definitions) {
    const definition = definitions[id];
    definition.value = Number(values[id] ?? definition.default ?? Object.keys(definition.values)[0]);
  }
  return definitions;
}

function fillTemplate(gamedatas, playerId) {
  const fill = (text, values) => text.replace(/\{([A-Z_]+)\}/g, (_match, key) => values[key] ?? "");
  const boards = gamedatas.playerorder.map((id) => gamedatas.players[id]);
  const template = read("terraformingmars_terraformingmars.tpl").replace(
    /<!-- BEGIN player_board -->([\s\S]*?)<!-- END player_board -->/,
    (_match, block) => boards.map((p) => fill(block, { PLAYER_COLOR: p.color, PLAYER_NAME: p.name, PLAYER_ID: p.id })).join("\n")
  );
  return fill(template, { CURRENT_PLAYER_COLOR: gamedatas.players[playerId].color, PLAYER_NUMBER: boards.length });
}

function buildPage(gamedatas, playerId) {
  const panel = (p) => `
    <div id="overall_player_board_${p.id}" class="player-board">
      <div class="player-name" id="player_name_${p.id}"><a style="color:#${p.color}">${p.name}</a></div>
      <div id="player_board_${p.id}" class="player_board_content">
        <span id="player_score_${p.id}">0</span><i id="icon_point_${p.id}"></i>
        <div id="player_panel_content_${p.color}" class="player_panel_content"></div>
      </div>
    </div>`;
  return `<!doctype html><html><head></head><body><div id="ebd-body"><div id="page-content">
    <div id="page-title"><div id="gameaction_status_wrap"><span id="gameaction_status"></span></div>
      <div id="pagemaintitle_wrap"><span id="pagemaintitletext"></span><span id="generalactions"></span></div></div>
    <div id="left-side"><div id="game_play_area">${fillTemplate(gamedatas, playerId)}</div></div>
    <div id="right-side"><div id="player_boards">${gamedatas.playerorder.map((id) => panel(gamedatas.players[id])).join("")}</div>
      <div id="logs_wrap"><div id="logs"></div></div></div>
  </div></div></body></html>`;
}

function fakeDojo(document, node) {
  const list = (classes) => (Array.isArray(classes) ? classes : String(classes).split(" ")).filter(Boolean);
  const setAttributes = (element, attributes = {}) => {
    for (const [name, value] of Object.entries(attributes ?? {})) {
      if (name == "innerHTML") element.innerHTML = value;
      else element.setAttribute(name, value);
    }
    return element;
  };
  const dojo = {
    byId: node,
    addClass: (id, classes) => node(id).classList.add(...list(classes)),
    removeClass: (id, classes) => node(id).classList.remove(...list(classes)),
    toggleClass: (id, name, force) => node(id).classList.toggle(name, force),
    hasClass: (id, name) => node(id).classList.contains(name),
    destroy: (id) => node(id)?.remove(),
    empty: (id) => node(id).replaceChildren(),
    setAttr: (id, name, value) => setAttributes(node(id), typeof name == "object" ? name : { [name]: value }),
    clone: (value) => (value?.nodeType ? value.cloneNode(true) : value === undefined ? value : JSON.parse(JSON.stringify(value))),
    stopEvent: (event) => event?.preventDefault(),
    subscribe: () => {},
    create: (tag, attributes, parent, position) => {
      const element = setAttributes(document.createElement(tag), attributes);
      return parent ? dojo.place(element, parent, position) : element;
    },
    style: (id, property, value) => {
      const element = node(id);
      if (typeof property == "object") Object.assign(element.style, property);
      else if (value === undefined) return document.defaultView.getComputedStyle(element)[property];
      else element.style[property] = typeof value == "number" && !["opacity", "zIndex"].includes(property) ? `${value}px` : value;
    },
    place: (what, target, position = "last") => {
      const isHtml = typeof what == "string" && what.trim().startsWith("<");
      const element = isHtml ? document.createRange().createContextualFragment(what.trim()).firstChild : node(what);
      const parent = node(target);
      if (typeof position == "number") parent.insertBefore(element, parent.childNodes[position] ?? null);
      else parent[{ last: "append", first: "prepend", only: "replaceChildren", replace: "replaceWith" }[position] ?? position](element);
      return element;
    },
    connect: (target, event, scope, method) => {
      const handler = typeof scope == "function" ? scope : typeof method == "function" ? method.bind(scope) : (e) => scope[method](e);
      node(target)?.addEventListener(event.replace(/^on/, ""), handler);
      return handler;
    },
    query: (selector, scope) => {
      const found = [...((scope ? node(scope) : document)?.querySelectorAll(selector) ?? [])];
      found.addClass = (classes) => (found.forEach((element) => dojo.addClass(element, classes)), found);
      found.removeClass = (classes) => (found.forEach((element) => dojo.removeClass(element, classes)), found);
      found.connect = (...args) => (found.forEach((element) => dojo.connect(element, ...args)), found);
      return found;
    }
  };
  return dojo;
}

/** What the game inherits from ebg.core.gamegui */
function addFramework(framework, { dojo, node, document, errors, tooltips, unfaked, playerId }) {
  const substitute = (text, args) =>
    String(text ?? "").replace(/\$\{(\w+)\}/g, (_match, key) => {
      const value = args?.[key];
      if (value === undefined || value === null) errors.push(`No value for \${${key}} in "${text}"`);
      return value?.log !== undefined ? framework.format_string_recursive(value.log, value.args) : value ?? "";
    });
  Object.assign(framework, {
    // super() of dojo classes: runs the next method with the same name up the prototype chain
    inherited(args) {
      let name;
      for (let level = Object.getPrototypeOf(this); level; level = Object.getPrototypeOf(level)) {
        if (name && Object.hasOwn(level, name)) return level[name].apply(this, args);
        name ??= Object.getOwnPropertyNames(level).find((key) => level[key] === args.callee);
      }
    },
    showMessage: (message, type) => type == "error" && errors.push(message),
    format_string: substitute,
    format_string_recursive: substitute,
    clienttranslate_string: (text) => text,
    isCurrentPlayerActive() {
      const state = this.gamedatas.gamestate;
      return (state.multiactive ?? [state.active_player]).map(Number).includes(playerId);
    },
    getActivePlayerId() {
      return this.gamedatas.gamestate.active_player;
    },
    addTooltip: (id, help, action) => (tooltips[id] = `${help} ${action}`),
    addTooltipHtml: (id, html) => (tooltips[id] = html),
    connect(target, event, method) {
      dojo.connect(target, event, this, method);
    },
    connectClass(name, event, method) {
      dojo.query(`.${name}`).connect(event, this, method);
    },
    addActionButton(id, label, method, destination) {
      const button = document.createElement("a");
      button.id = id;
      button.className = "action-button bgabutton bgabutton_blue";
      button.innerHTML = label;
      (node(destination) ?? node("generalactions")).append(button);
      dojo.connect(button, "onclick", this, method);
      return button;
    }
  });
  const declared = read("src/types/bga-framework.d.ts").split("declare class GameGui {")[1].split("\n}")[0];
  for (const [, name] of declared.matchAll(/^\s+(\w+)\s*(?:<[^>]*>)?\(/gm)) {
    if (name != "constructor" && !(name in framework)) framework[name] = () => void unfaked.add(name);
  }
}

/** @returns the page after setup and entering the current state, with everything that went wrong in errors */
function loadPage({ gamedatas, player_id: playerId, prefs = {} }) {
  const errors = [];
  const virtualConsole = new VirtualConsole(); // gets what is thrown in click handlers and timers
  virtualConsole.on("jsdomError", (error) => errors.push(error.detail?.stack ?? error.stack));
  const dom = new JSDOM(buildPage(gamedatas, playerId), {
    url: "http://localhost/",
    runScripts: "outside-only",
    pretendToBeVisual: true,
    virtualConsole
  });
  const { window } = dom;
  const { document } = window;
  const tooltips = {};
  const unfaked = new Set();
  const node = (id) => (typeof id == "string" ? document.getElementById(id) : id);
  const dojo = fakeDojo(document, node);
  class Counter {
    create(id) {
      this.element = node(id);
    }
    setValue(value) {
      this.value = Number(value);
      if (this.element) this.element.innerHTML = value;
    }
    toValue(value) {
      this.setValue(value);
    }
    incValue(by) {
      this.setValue(this.value + by);
    }
    getValue() {
      return this.value;
    }
  }
  Object.assign(window, {
    dojo,
    $: node,
    _: (text) => text,
    __: (_domain, text) => text,
    define: () => {},
    dijit: { hideTooltip: () => {} },
    ebg: { core: { gamegui: {} }, popindialog: class {}, counter: Counter },
    g_gamethemeurl: "",
    g_themeurl: "",
    g_archive_mode: false
  });
  for (const level of ["log", "info", "warn"]) window.console[level] = () => {};
  window.console.error = (...args) => errors.push(args.map((arg) => arg?.stack ?? String(arg)).join(" "));
  window.eval(`${read("terraformingmars.js")}\nwindow.GameXBody = GameXBody; window.GameGui = GameGui;`);
  addFramework(window.GameGui.prototype, { dojo, node, document, errors, tooltips, unfaked, playerId });

  const game = new window.GameXBody();
  const scoreCtrl = {};
  for (const id in gamedatas.players) {
    scoreCtrl[id] = new Counter();
    scoreCtrl[id].create(`player_score_${id}`);
    scoreCtrl[id].setValue(gamedatas.players[id].score);
  }
  Object.assign(game, {
    gamedatas,
    player_id: playerId,
    isSpectator: false,
    scoreCtrl,
    tooltips: {},
    prefs: withValues("gamepreferences.json", prefs),
    notifqueue: { setSynchronous: () => {}, setIgnoreNotificationCheck: () => {} },
    bga: { userPreferences: { get: (id) => game.prefs[id].value } }
  });
  window.gameui = game;

  const enterState = (state) => {
    const isActive = game.isCurrentPlayerActive();
    const title = (isActive && state.descriptionmyturn) || state.description || "";
    const activeName = gamedatas.players[gamedatas.gamestate.active_player]?.name;
    node("pagemaintitletext").innerHTML = game.format_string(title, { ...state.args, you: "You", actplayer: activeName });
    game.onEnteringState(state.name, state);
    if (isActive) game.onUpdateActionButtons(state.name, state.args);
  };
  try {
    game.setup(gamedatas);
    enterState(gamedatas.gamestate);
    if (gamedatas.gamestate.private_state) enterState(gamedatas.gamestate.private_state);
  } catch (error) {
    errors.push(error.stack);
  }
  return { dom, document, game, errors, tooltips, unfaked: [...unfaked] };
}

module.exports = { loadPage, root };
