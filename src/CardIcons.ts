/** Building blocks for the icons of cards that CustomRenders cannot make from the rule alone */
class CardIcons {
  /** Choice of actions and victory points for resources, for all cards of an expansion that have no icons of their own */
  static registerDeck(game: GameXBody, deck: string) {
    const renders = CustomRenders as any;
    for (const [id, card] of Object.entries<any>(game.gamedatas.token_types)) {
      if (card.deck != deck || !id.startsWith("card_main_")) continue; // a corporation can have the number of a project
      if (card.expr?.a?.[0] == "/") {
        renders[`customcard_action_${card.num}`] ??= () => this.getChoiceHtml(...card.expr.a.slice(3).map((action: any) => this.getActionHtml(action)));
      }
      // e.g. resCard/3
      if (String(card.vp).startsWith("resCard")) {
        const count = card.vp.split("/")[1] ?? "";
        renders[`customcard_vp_${card.num}`] = () => `<div class="vp_qty">1/${count}</div>` + this.getItemHtml(`res_${card.holds}`);
      }
    }
  }

  static getItemHtml(key: string, count: number | string = 1, sign: string = "") {
    const item = CustomRenders.getParse(key);
    item.production = false; // getProductionHtml has the box
    return (sign ? `<div class="plusminus">${sign}</div>` : "") + this.getIconsHtml(item, count);
  }

  /** The number is before an icon that is not repeated, there 1 means nothing */
  private static getIconsHtml(item: any, count: number | string) {
    return CustomRenders.parseSingleItemToHTML(item, item.norepeat && count == 1 ? undefined : (count as number));
  }

  static getPerHtml(...tags: string[]) {
    return "&nbsp;/&nbsp;" + tags.map((tag) => this.getItemHtml(tag)).join("");
  }

  static getGainsHtml(content: string) {
    return `<div class="card_icono icono_gains cnt_gains"><div class="outer_gains">${content}</div></div>`;
  }

  static getProductionHtml(...lines: string[]) {
    const content = lines.map((line) => `<div class="production_line cnt_gains">${line}</div>`).join("");
    return `<div class="card_icono icono_prod"><div class="outer_production">${content}</div></div>`;
  }

  static getEffectHtml(event: string, result: string) {
    return `${event}<div class="effect_separator">:</div>${result}`;
  }

  private static getActionHtml(action: any) {
    const [cost, gain] = action[0] == ":" ? action.slice(3) : [null, action];
    const getItems = (expr: any) => {
      const items = CustomRenders.parseExprItem(expr, 0);
      return this.getGainsHtml(items.map((item: any) => this.getIconsHtml(item, item.qty ?? 1)).join(""));
    };
    return (cost ? getItems(cost) : "") + this.getItemHtml(":") + getItems(gain);
  }

  static getLinesHtml(...lines: string[]) {
    return lines.map((line) => `<div class="groupline">${line}</div>`).join("");
  }

  static getChoiceHtml(...actions: string[]) {
    return this.getLinesHtml(...actions.map((action, index) => (index ? _("OR") + "&nbsp;" : "") + action));
  }
}
