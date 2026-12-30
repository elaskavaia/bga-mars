/** What the page has only in games with Venus Next */
class VenusExpansion {
  /** Has to run before the tokens are placed */
  static setup(game: GameXBody) {
    this.registerCardParts(game);
    $("ebd-body").classList.add("exp-venus");
    $("tracker_w_param").insertAdjacentHTML(
      "afterend",
      `<div id="tracker_v_param" class="params_line">
        <div class="token_img venus_icon"></div>
        <div class="groupline"><div id="tracker_v" class="tracker param"></div>%</div>
      </div>`
    );
    $("main_board").insertAdjacentHTML("beforeend", `<div id="venus_board"><div id="alt_tracker_v" class="tracker param"></div></div>`);
    for (const area of ["hex_0_4", "hex_0_5", "hex_0_6", "hex_0_7"]) {
      $("venus_board").insertAdjacentHTML("beforeend", `<div id="${area}" class="hex outer"></div>`);
    }
    for (const type of ["milestone", "award"]) {
      const name = _(game.gamedatas.token_types[`${type}_6`].name);
      $("venus_board").insertAdjacentHTML(
        "beforeend",
        `<div id="${type}_6" class="${type} mileaw_venus"><div id="${type}_label_6" class="${type}_label">${name}</div></div>`
      );
    }
    document.querySelectorAll('.badge[id*="tracker_tagJovian_"]').forEach((jovian) => {
      const venus = jovian.cloneNode() as HTMLElement;
      venus.id = jovian.id.replace("Jovian", "Venus");
      venus.classList.replace("tracker_tagJovian", "tracker_tagVenus");
      jovian.after(venus);
    });
  }

  /** Parts of cards that the common code cannot draw */
  static registerCardParts(game: GameXBody) {
    const renders = CustomRenders as any;
    const icons = CardIcons;
    renders.parses.tagVenus = { classes: "tracker badge tracker_tagVenus" };
    renders.parses.venus_scale = { classes: "token_img venus_icon" };
    for (const resource of ["Floater", "Microbe", "Animal"]) {
      renders.parses[`venus_${resource}`] = { classes: `token_img tracker_res${resource} venus_target`, norepeat: true };
    }

    renders.parses.oresVenus = { classes: "token_img tracker_q venus_target", norepeat: true };
    renders.parses.nm_AnyVenus = { classes: "token_img tracker_m venus_target", negative: true, content: "1", redborder: "resource" };

    // a rule with a counter loses all after it
    renders.customcard_rules_230 = () =>
      icons.getProductionHtml(icons.getItemHtml("npe", 2, "-"), icons.getItemHtml("pm", 1, "+") + icons.getPerHtml("tagVenus", "tagEarth")) +
      CustomRenders.parseExprToHtml(["city"]);
    renders.customcard_rules_231 = () =>
      icons.getGainsHtml(icons.getItemHtml("venus_scale")) + icons.getGainsHtml(icons.getItemHtml("venus_Floater") + icons.getPerHtml("tagJovian"));
    renders.customcard_rules_232 = () =>
      icons.getGainsHtml(`${icons.getItemHtml("draw")}&nbsp;${_("OR")}&nbsp;3&nbsp;${icons.getItemHtml("tagVenus")}:&nbsp;${icons.getItemHtml("draw", 3)}`);
    renders.customcard_rules_236 = () =>
      icons.getProductionHtml(icons.getItemHtml("pm") + icons.getPerHtml("tagEarth")) + CustomRenders.parseExprToHtml(["city(reserved)"]);
    renders.customcard_rules_247 = () =>
      icons.getGainsHtml(
        `${icons.getItemHtml("draw", 1, "-")}&nbsp;&nbsp;${icons.getItemHtml("draw", 3, "+")}&nbsp;&nbsp;${icons.getItemHtml("draw_Any", 1, "+")}*`
      );
    renders.customcard_rules_249 = () => icons.getGainsHtml(icons.getItemHtml("ores_Floater", 1, "-"));
    renders.customcard_rules_250 = () =>
      icons.getGainsHtml(icons.getItemHtml("venus_scale")) + icons.getProductionHtml(icons.getItemHtml("pm") + icons.getPerHtml("tagVenus"));

    renders.customcard_effect_258 = () => icons.getEffectHtml(icons.getItemHtml("tagVenus"), icons.getItemHtml("m", -2));
    renders.customcard_action_222 = () =>
      icons.getLinesHtml(
        icons.getItemHtml(":") + icons.getGainsHtml(icons.getItemHtml("ores_Floater")),
        `${icons.getItemHtml("tagVenus")}&nbsp;:&nbsp;${icons.getItemHtml("res_Floater")}&nbsp;=&nbsp;${icons.getItemHtml("m", 3)}`
      );
    renders.customcard_action_251 = () =>
      icons.getChoiceHtml(
        icons.getItemHtml(":") + icons.getItemHtml("res"),
        "X&nbsp;" + icons.getItemHtml("res_Microbe") + icons.getItemHtml(":") + icons.getItemHtml("m", "3X")
      );
    icons.registerDeck(game, "Venus");

    for (const card of Object.values<any>(game.gamedatas.token_types)) {
      if (card.deck != "Venus") continue;
      // one of each tag, only the server needs the expression
      if (card.pre?.includes("tagWild")) card.expr.pre = [">=", card.pre.match(/tag(?!Wild)\w+/g).join(" "), 0];
    }
  }

  /** ores(Floater,Venus) has the same name as ores(Floater) */
  static removeVenusTarget(operation: string) {
    return operation.replace(/^ores\((\w+),Venus\)/, "ores($1)");
  }

  /** The key of the icon in CustomRenders.parses, a key "v" there would replace every letter v, see parseActionsToHTML */
  static getIconKey(operation: string) {
    if (operation == "v") return "venus_scale";
    return operation.replace(/^ores\((\w+),Venus\)/, "venus_$1").replace("onPay_tagVenus", "tagVenus");
  }

  /** Requirements that the common code cannot draw */
  static getRequirementIcon(what: string) {
    if (what == "v") return "%" + CardIcons.getItemHtml("venus_scale");
    if (what == "tr" || what == "tagVenus") return CardIcons.getItemHtml(what);
    if (what == "resFloater") return CardIcons.getItemHtml("res_Floater");
    if (/^tag\w+ tag/.test(what)) return what.split(" ").map((tag) => CardIcons.getItemHtml(tag)).join("");
    return undefined;
  }

  static getRequirementText(what: string, mode: string) {
    if (what == "v") return mode == "min" ? _("Requires Venus $v%.") : _("Venus must be $v% or lower.");
    if (what == "tr") return _("Requires that you have at least $v TR.");
    if (what == "tagVenus tagEarth tagJovian") return _("Requires Venus, Earth and Jovian tags.");
    if (what == "tagVenus tagEarth") return _("Requires Venus and Earth tags.");
    return "";
  }

  /** The cardboard theme has a picture for every card, there are none for Venus yet */
  static createHtmlForCardboardCard(game: GameXBody, tokenNode: HTMLElement, displayInfo: TokenDisplayInfo) {
    if (/venus_(main|corp)/.test(tokenNode.className)) game.createHtmlForToken(tokenNode, displayInfo);
  }

  /** The project is in the panel, but the colonies tile has it printed too, so a click there does the same */
  static setupColonyProjectOnTile(game: GameXBody) {
    const project = $("card_stanproj_8");
    if (!project) return;
    const onTile = game.createDivNode("colo_fleet_project", "card_stanproj_8", "colo_fleet");
    $("colo_fleet").prepend(onTile); // the line is at the top
    onTile.addEventListener("click", (event) => {
      event.stopPropagation(); // the tile has its own handler
      project.click();
    });
    this.updateColonyProjectOnTile(game);
  }

  static updateColonyProjectOnTile(game: GameXBody) {
    game.updateTooltip("card_stanproj_8", "colo_fleet_project"); // does nothing when it is not on the page
  }

  static getMilestonesTooltip() {
    return _("With Venus Next there is one more milestone and one more award, still only 3 milestones may be claimed and only 3 awards funded.");
  }

  static getParameterTooltip(game: GameXBody) {
    const text = _(
      "This global parameter starts with 0% and ends with 30%, each step is 2%. It gives terraform rating like the others, but it does not have to be at maximum to end the game."
    );
    if (game.getMapNumber() != 4) return text;
    return text + " " + _("On Amazonis it goes on to 33%, each step after 30% is 1%.");
  }
}
