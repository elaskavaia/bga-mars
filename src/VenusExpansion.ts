/** What the page has only in games with Venus Next */
class VenusExpansion {
  /** Has to run before the tokens are placed */
  static setup(game: GameXBody) {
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

  static getParameterTooltip() {
    return _(
      "This global parameter starts with 0% and ends with 30%, each step is 2%. It gives terraform rating like the others, but it does not have to be at maximum to end the game."
    );
  }
}
