/** Icons of the Colonies cards for the synthetic view, elsewhere the art has its own. Points for resources get a live counter in all views */
class ColoniesExpansion {
  /** Has to run before the tokens are placed */
  static registerCardParts(game: GameXBody) {
    const renders = CustomRenders as any;
    const icons = CardIcons;
    renders.parses.icon_trade = { classes: "icon_trade" };
    renders.parses.res_Camp = { classes: "token_img tracker_resCamp" };
    renders.parses.jovian_Floater = { classes: "token_img tracker_resFloater jovian_target", norepeat: true };

    const arrow = icons.getItemHtml(":");
    const trade = icons.getItemHtml("icon_trade");
    const floater = icons.getItemHtml("res_Floater");
    const jovianFloater = icons.getItemHtml("jovian_Floater");

    renders.customcard_action_C03 = () =>
      icons.getChoiceHtml(
        arrow + floater,
        `${floater}${arrow}2${icons.getItemHtml("u")}/3${icons.getItemHtml("e")}/4${icons.getItemHtml("h")}`
      );
    renders.customcard_action_C19 = () =>
      icons.getChoiceHtml(arrow + jovianFloater, arrow + icons.getItemHtml("m") + icons.getPerHtml("res_Floater") + "*");
    renders.customcard_action_C24 = () =>
      icons.getLinesHtml(
        icons.getEffectHtml(icons.getItemHtml("tagEarth"), icons.getItemHtml("res_Animal")),
        arrow + icons.getItemHtml("m") + icons.getPerHtml("res_Animal")
      );
    renders.customcard_action_C44 = () => icons.getChoiceHtml(arrow + jovianFloater, floater + arrow + trade);
    renders.customcard_action_C45 = () =>
      icons.getChoiceHtml(arrow + icons.getItemHtml("jovian_Floater", 2), `X&nbsp;${floater}${arrow}X&nbsp;${icons.getItemHtml("u")}`);

    renders.customcard_effect_C07 = renders.customcard_effect_C35 = () =>
      icons.getLinesHtml(icons.getEffectHtml(trade, `-1&nbsp;${icons.getItemHtml("q")}`));
    renders.customcard_effect_C36 = () => icons.getEffectHtml("", icons.getItemHtml("m", -1));
    renders.customcard_effect_C41 = () => icons.getLinesHtml(icons.getEffectHtml(icons.getItemHtml("m", 20) + "*", icons.getItemHtml("draw")));
    renders.customcard_effect_C46 = renders.customcard_effect_C47 = () => icons.getLinesHtml(icons.getEffectHtml(trade, "+1"));
    renders.customcard_effect_C49 = () => icons.getEffectHtml(icons.getItemHtml("tagSpace"), icons.getItemHtml("m", -4));

    icons.registerDeck(game, "Colonies");
  }
}
