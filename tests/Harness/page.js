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

/** What play.php wrote to this directory, as loadPage takes it. Name is gamedatas or start */
function readPage(dir, name = "gamedatas") {
  const readJson = (file) => JSON.parse(fs.readFileSync(path.join(dir, `${file}.json`), "utf8"));
  const { current_player_id: player_id, prefs } = readJson("harness");
  return { player_id, prefs, ...(name == "start" ? readJson(name) : { gamedatas: readJson(name) }) };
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

const getActivePlayers = ({ gamestate }) =>
  gamestate.name == "gameEnd" ? [] : (gamestate.multiactive ?? [gamestate.active_player]).map(Number);

/** BGA puts a dark halo around light colors and a white one around the rest */
function getNameStyle(color) {
  const [red, green, blue] = color.match(/../g).map((part) => parseInt(part, 16));
  const halo = 0.299 * red + 0.587 * green + 0.114 * blue > 153 ? "black" : "white";
  const shadow = [1, 2, 3].map((size) => `0 0 ${size}px var(--game-bga-text-shadow-color-${halo})`).join(", ");
  return `color: var(--color-mapping_${color}, #${color}); text-shadow: ${shadow};`;
}

/** Copied from a Studio table without what only BGA uses: images, flag, rank, clock */
function buildPlayerPanel({ id, color, name }, isCurrent, isActive) {
  const show = (visible) => `style="display: ${visible ? "block" : "none"}"`;
  return `
    <div id="overall_player_board_${id}" class="player-board${isCurrent ? " current-player-board" : ""}" style="border-color: #${color};">
      <div class="player_board_inner" id="player_board_inner_${color}">
        <div class="emblemwrap" id="avatarwrap_${id}" ${show(!isActive)}><i class="fa fa-user avatar"></i></div>
        <div class="emblemwrap" id="avatar_active_wrap_${id}" ${show(isActive)}><i class="fa fa-hourglass-half"></i></div>
        <div class="player-name" id="player_name_${id}">
          <a style="${getNameStyle(color)}">${name}</a>
          <i id="player_${id}_status" class="fa fa-circle status_online player_status"></i>
        </div>
        <div id="player_board_${id}" class="player_board_content">
          <div class="player_score">
            <span id="player_score_${id}" class="player_score_value">0</span> <i class="fa fa-star" id="icon_point_${id}"></i>
          </div>
          <div class="player-board-game-specific-content"></div>
          <div class="player_table_status" id="player_table_status_${id}" style="display: none;"></div>
        </div>
        ${isCurrent ? '<div id="current_player_board"></div>' : ""}
        <div id="player_panel_content_${color}" class="player_panel_content"></div>
      </div>
    </div>`;
}

/** Same nesting as on BGA, the game and common.css style it by these ids */
function buildPage(gamedatas, playerId) {
  const active = getActivePlayers(gamedatas);
  const panels = gamedatas.playerorder.map((id) => buildPlayerPanel(gamedatas.players[id], id == playerId, active.includes(Number(id))));
  return `<!doctype html><html><head><meta charset="utf-8"></head><body id="ebd-body" class="desktop_version">
    <div id="ingame_menu"></div>
    <div id="overall-content"><div id="page-content"><div id="leftright_page_wrapper">
      <div id="left-side-wrapper"><div id="left-side">
        <div id="page-title" class="roundedbox">
          <div id="pagemaintitle_wrap" class="roundedboxinner"><div id="maintitlebar_content">
            <span id="pagemaintitletext"></span><div id="generalactions"></div></div></div>
          <div id="gameaction_status_wrap" class="roundedboxinner" style="display:none"><span id="gameaction_status"></span></div>
        </div>
        <div id="game_play_area_wrap"><div id="game_play_area">${fillTemplate(gamedatas, playerId)}</div></div>
      </div></div>
      <div id="right-side"><div id="right-side-first-part"><div id="player_boards">
        ${panels.join("")}</div></div>
        <div id="logs_wrap"><div id="logs"></div></div></div>
    </div></div></div></body></html>`;
}

function fakeDojo(document, node, subscriptions) {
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
    subscribe: (type, scope, method) => (subscriptions[type] = typeof method == "string" ? (notif) => scope[method](notif) : method),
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
      if (typeof method == "string") Object.defineProperty(handler, "name", { value: method });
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
function addFramework(framework, { dojo, node, document, errors, tooltips, unfaked, playerId, translate }) {
  function substitute(text, args) {
    return String(text ?? "").replace(/\$\{(\w+)\}/g, (_match, key) => {
      const value = args?.[key];
      if (value === undefined || value === null) errors.push(`No value for \${${key}} in "${text}"`);
      return value?.log !== undefined ? this.format_string_recursive(value.log, { ...value.args }) : value ?? "";
    });
  }
  /** Translates the text and the arguments listed in i18n, all others stay as they are */
  function translateAndSubstitute(text, args) {
    const translateValue = (value) => (typeof value == "string" ? translate(value) : value);
    for (const key of args?.i18n ?? []) args[key] = Array.isArray(args[key]) ? args[key].map(translateValue) : translateValue(args[key]);
    return substitute.call(this, translate(text), args);
  }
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
    format_string_recursive: translateAndSubstitute,
    clienttranslate_string: translate,
    isCurrentPlayerActive() {
      return getActivePlayers(this.gamedatas).includes(playerId);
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

/** The newest line is on top, as on BGA */
function showLog(game, node, notifications) {
  const players = Object.values(game.gamedatas.players);
  let number = 0;
  for (const { log, args } of notifications) {
    if (!log) continue;
    const marked = { ...args }; // formatting changes it
    for (const key of ["player_name", "player_name2"]) {
      const player = players.find(({ name }) => name == marked[key]);
      if (player) marked[key] = `<span class="playername" style="${getNameStyle(player.color)}">${player.name}</span>`;
    }
    const text = game.format_string_recursive(log, marked);
    node("logs").insertAdjacentHTML(
      "afterbegin",
      `<div class="log log_replayable" id="log_${++number}"><div class="roundedbox">${text}</div></div>`
    );
  }
}

/** The dialog that BGA shows on top of the page */
function fakePopinDialog(document) {
  return class {
    create(id) {
      this.id = `popin_${id}`;
      document.getElementById(`${this.id}_underlay`)?.remove();
      document.body.insertAdjacentHTML(
        "beforeend",
        `<div id="${this.id}_underlay" class="standard_popin_underlay"><div id="${this.id}" class="standard_popin">
          <h2 id="${this.id}_title" class="standard_popin_title"></h2>
          <a id="${this.id}_close" class="standard_popin_closeicon"><i class="fa fa-times-circle fa-2x"></i></a>
          <div id="${this.id}_contents"></div>
        </div></div>`
      );
    }
    setTitle(title) {
      document.getElementById(`${this.id}_title`).innerHTML = title;
    }
    setContent(html) {
      document.getElementById(`${this.id}_contents`).innerHTML = html;
    }
    show() {}
  };
}

function recordClickHandlers(window) {
  const clickHandlers = [];
  const { addEventListener } = window.EventTarget.prototype;
  window.EventTarget.prototype.addEventListener = function (type, handler, ...options) {
    const name = handler?.name || String(handler).replace(/\s+/g, " ").slice(0, 100);
    if (type == "click" && this.nodeType == 1) clickHandlers.push({ element: this, name });
    return addEventListener.call(this, type, handler, ...options);
  };
  return clickHandlers;
}

/** Notifications that are only for the log */
const NOT_HANDLED = ["tokenMovedHidden"];

/** @returns the page after setup and entering the current state, with everything that went wrong in errors */
function loadPage({ gamedatas, player_id: playerId, prefs = {}, script = read("terraformingmars.js") }, notifications = [], translate = (text) => text) {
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
  const clickHandlers = recordClickHandlers(window);
  const tooltips = {};
  const unfaked = new Set();
  const node = (id) => (typeof id == "string" ? document.getElementById(id) : id);
  const subscriptions = {};
  const dojo = fakeDojo(document, node, subscriptions);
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
    _: translate,
    __: (_domain, text) => text,
    define: () => {},
    dijit: { hideTooltip: () => {} },
    ebg: { core: { gamegui: {} }, popindialog: fakePopinDialog(document), counter: Counter },
    g_gamethemeurl: "",
    g_themeurl: "",
    g_archive_mode: false
  });
  for (const level of ["log", "info", "warn"]) window.console[level] = () => {};
  window.console.error = (...args) => errors.push(args.map((arg) => arg?.stack ?? String(arg)).join(" "));
  window.eval(`${script}\nwindow.GameXBody = GameXBody; window.GameGui = GameGui;`);
  addFramework(window.GameGui.prototype, { dojo, node, document, errors, tooltips, unfaked, playerId, translate });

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
    game_name: "terraformingmars",
    table_id: 1,
    metasiteurl: "https://studio.boardgamearena.com",
    isSpectator: false,
    scoreCtrl,
    tooltips: {},
    prefs: withValues("gamepreferences.json", prefs),
    notifqueue: { setSynchronous: () => {}, setSynchronousDuration: () => {}, setIgnoreNotificationCheck: () => {} },
    bga: { userPreferences: { get: (id) => game.prefs[id].value } }
  });
  window.gameui = game;

  const enterState = (state) => {
    const isActive = game.isCurrentPlayerActive();
    const title = (isActive && state.descriptionmyturn) || state.description || "";
    const activeName = gamedatas.players[gamedatas.gamestate.active_player]?.name;
    node("pagemaintitletext").innerHTML = game.format_string_recursive(title, { ...state.args, you: "You", actplayer: activeName });
    game.onEnteringState(state.name, state);
    if (isActive) game.onUpdateActionButtons(state.name, state.args);
  };
  try {
    game.setup(gamedatas);
    enterState(gamedatas.gamestate);
    if (gamedatas.gamestate.private_state) enterState(gamedatas.gamestate.private_state);
    showLog(game, node, notifications);
    const scoring = notifications.find(({ type, args }) => type == "scoringTable" && args.show);
    if (scoring) game.notif_scoringTable(scoring);
  } catch (error) {
    errors.push(error.stack);
  }

  /** Updates the page as BGA does when it catches up: all notifications in order, without animations */
  async function replay(notifications) {
    const nextTick = () => new Promise((resolve) => setTimeout(resolve));
    game.instantaneousMode = true;
    game.upldateColorMapping = () => {}; // instant in a browser but 100 ms in jsdom, so only once at the end
    const onRejection = (reason) => errors.push(reason?.stack ?? String(reason)); // the client does not wait for its handlers
    process.on("unhandledRejection", onRejection);
    try {
      for (const notif of structuredClone(notifications)) {
        if (subscriptions[notif.type]) subscriptions[notif.type](notif);
        else if (!NOT_HANDLED.includes(notif.type)) errors.push(`no handler for notification ${notif.type}`);
        await nextTick(); // cards are hidden at the end of a move, in a timer
      }
    } finally {
      process.off("unhandledRejection", onRejection);
    }
    delete game.upldateColorMapping;
    game.restoreMainBar();
    game.instantaneousMode = false;
  }
  return { dom, document, game, errors, tooltips, clickHandlers, replay, unfaked: [...unfaked] };
}

module.exports = { loadPage, readPage, root };
