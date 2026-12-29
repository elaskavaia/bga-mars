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

  static getParameterTooltip() {
    return _(
      "This global parameter starts with 0% and ends with 30%, each step is 2%. It gives terraform rating like the others, but it does not have to be at maximum to end the game."
    );
  }
}
