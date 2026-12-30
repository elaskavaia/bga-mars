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
    renders.parses.tagVenus = { classes: "tracker badge tracker_tagVenus" };
    renders.parses.venus_scale = { classes: "token_img venus_icon" };
    for (const resource of ["Floater", "Microbe", "Animal"]) {
      renders.parses[`venus_${resource}`] = { classes: `token_img tracker_res${resource} venus_target`, norepeat: true };
    }

    renders.parses.oresVenus = { classes: "token_img tracker_q venus_target", norepeat: true };
    renders.parses.nm_AnyVenus = { classes: "token_img tracker_m venus_target", negative: true, content: "1", redborder: "resource" };

    // a rule with a counter loses all after it
    renders.customcard_rules_230 = () =>
      this.getProductionHtml(this.getItemHtml("npe", 2, "-"), this.getItemHtml("pm", 1, "+") + this.getPerHtml("tagVenus", "tagEarth")) +
      CustomRenders.parseExprToHtml(["city"]);
    renders.customcard_rules_231 = () =>
      this.getGainsHtml(this.getItemHtml("venus_scale")) + this.getGainsHtml(this.getItemHtml("venus_Floater") + this.getPerHtml("tagJovian"));
    renders.customcard_rules_232 = () =>
      this.getGainsHtml(`${this.getItemHtml("draw")}&nbsp;${_("OR")}&nbsp;3&nbsp;${this.getItemHtml("tagVenus")}:&nbsp;${this.getItemHtml("draw", 3)}`);
    renders.customcard_rules_236 = () =>
      this.getProductionHtml(this.getItemHtml("pm") + this.getPerHtml("tagEarth")) + CustomRenders.parseExprToHtml(["city(reserved)"]);
    renders.customcard_rules_247 = () =>
      this.getGainsHtml(
        `${this.getItemHtml("draw", 1, "-")}&nbsp;&nbsp;${this.getItemHtml("draw", 3, "+")}&nbsp;&nbsp;${this.getItemHtml("draw_Any", 1, "+")}*`
      );
    renders.customcard_rules_249 = () => this.getGainsHtml(this.getItemHtml("ores_Floater", 1, "-"));
    renders.customcard_rules_250 = () =>
      this.getGainsHtml(this.getItemHtml("venus_scale")) + this.getProductionHtml(this.getItemHtml("pm") + this.getPerHtml("tagVenus"));

    renders.customcard_effect_258 = () => `${this.getItemHtml("tagVenus")}<div class="effect_separator">:</div>${this.getItemHtml("m", -2)}`;
    renders.customcard_action_222 = () =>
      `<div class="groupline">${this.getItemHtml(":")}${this.getGainsHtml(this.getItemHtml("ores_Floater"))}</div>` +
      `<div class="groupline">${this.getItemHtml("tagVenus")}&nbsp;:&nbsp;${this.getItemHtml("res_Floater")}&nbsp;=&nbsp;${this.getItemHtml("m", 3)}</div>`;
    renders.customcard_action_251 = () =>
      this.getActionLinesHtml([this.getItemHtml(":") + this.getItemHtml("res"), "X&nbsp;" + this.getItemHtml("res_Microbe") + this.getItemHtml(":") + this.getItemHtml("m", "3X")]);

    for (const card of Object.values<any>(game.gamedatas.token_types)) {
      if (card.deck != "Venus") continue;
      // one of each tag, only the server needs the expression
      if (card.pre?.includes("tagWild")) card.expr.pre = [">=", card.pre.match(/tag(?!Wild)\w+/g).join(" "), 0];
      if (card.expr?.a?.[0] == "/" && !renders[`customcard_action_${card.num}`]) {
        renders[`customcard_action_${card.num}`] = () => this.getActionLinesHtml(card.expr.a.slice(3).map((action: any) => this.getActionHtml(action)));
      }
      // victory points for resources on the card, i.e. resCard/3
      if (String(card.vp).startsWith("resCard")) {
        const count = card.vp.split("/")[1] ?? "";
        renders[`customcard_vp_${card.num}`] = () => `<div class="vp_qty">1/${count}</div>` + this.getItemHtml(`res_${card.holds}`);
      }
    }
  }

  private static getItemHtml(key: string, count: number | string = 1, sign: string = "") {
    const item = CustomRenders.getParse(key);
    item.production = false; // getProductionHtml has the box
    return (sign ? `<div class="plusminus">${sign}</div>` : "") + this.getIconsHtml(item, count);
  }

  /** The number is before an icon that is not repeated, there 1 means nothing */
  private static getIconsHtml(item: any, count: number | string) {
    return CustomRenders.parseSingleItemToHTML(item, item.norepeat && count == 1 ? undefined : (count as number));
  }

  private static getPerHtml(...tags: string[]) {
    return "&nbsp;/&nbsp;" + tags.map((tag) => this.getItemHtml(tag)).join("");
  }

  private static getGainsHtml(content: string) {
    return `<div class="card_icono icono_gains cnt_gains"><div class="outer_gains">${content}</div></div>`;
  }

  private static getProductionHtml(...lines: string[]) {
    const content = lines.map((line) => `<div class="production_line cnt_gains">${line}</div>`).join("");
    return `<div class="card_icono icono_prod"><div class="outer_production">${content}</div></div>`;
  }

  private static getActionHtml(action: any) {
    const [cost, gain] = action[0] == ":" ? action.slice(3) : [null, action];
    const getItems = (expr: any) => {
      const items = CustomRenders.parseExprItem(expr, 0);
      return this.getGainsHtml(items.map((item: any) => this.getIconsHtml(item, item.qty ?? 1)).join(""));
    };
    return (cost ? getItems(cost) : "") + this.getItemHtml(":") + getItems(gain);
  }

  private static getActionLinesHtml(lines: string[]) {
    return lines.map((line, index) => `<div class="groupline">${index ? _("OR") + "&nbsp;" : ""}${line}</div>`).join("");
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
    if (what == "v") return "%" + this.getItemHtml("venus_scale");
    if (what == "tr" || what == "tagVenus") return this.getItemHtml(what);
    if (what == "resFloater") return this.getItemHtml("res_Floater");
    if (/^tag\w+ tag/.test(what)) return what.split(" ").map((tag) => this.getItemHtml(tag)).join("");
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
