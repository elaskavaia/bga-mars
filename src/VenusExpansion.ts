/** What the page has only in games with Venus Next */
class VenusExpansion {
  /** Has to run before the tokens are placed */
  static setup() {
    $("ebd-body").classList.add("exp-venus");
    $("tracker_w_param").insertAdjacentHTML(
      "afterend",
      `<div id="tracker_v_param" class="params_line">
        <div class="token_img venus_icon"></div>
        <div class="groupline"><div id="tracker_v" class="tracker param"></div>%</div>
      </div>`
    );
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

  static getParameterTooltip() {
    return _(
      "This global parameter starts with 0% and ends with 30%, each step is 2%. It gives terraform rating like the others, but it does not have to be at maximum to end the game."
    );
  }
}
