/** A page with what the snapshot cannot show: all tooltips, and what has a click handler */
const escape = (text) => text.replace(/&/g, "&amp;").replace(/</g, "&lt;");

function describe(element) {
  const classes = [...element.classList].join(".");
  return element.id ? `#${element.id}` : `${element.tagName.toLowerCase()}${classes && "."}${classes}`;
}

function groupBy(items, getKey) {
  const groups = new Map();
  for (const item of items) groups.set(getKey(item), [...(groups.get(getKey(item)) ?? []), item]);
  return [...groups];
}

function buildInspection({ document, tooltips, clickHandlers }, head) {
  const body = document.body.cloneNode(false); // its attributes select the theme and the settings
  const shown = clickHandlers.filter(({ element }) => element.isConnected);
  const sameTooltip = groupBy(Object.entries(tooltips), ([_id, html]) => html);
  const tooltipBoxes = sameTooltip.map(
    ([html, entries]) => `<div class="inspect_box"><p>${entries.map(([id]) => id).join(", ")}</p>${html}</div>`
  );
  const handlerBoxes = groupBy(shown, ({ name }) => name).map(
    ([name, handlers]) =>
      `<div class="inspect_handler"><b>${escape(name)}</b> (${handlers.length})<p>${handlers.map(({ element }) => describe(element)).join(", ")}</p></div>`
  );
  body.innerHTML = `
    <details><summary>Click handlers (${shown.length})</summary>${handlerBoxes.join("")}</details>
    <details open><summary>Tooltips (${Object.keys(tooltips).length}, ${sameTooltip.length} different)</summary>
      <div class="inspect_boxes">${tooltipBoxes.join("")}</div></details>`;
  const style = `<style>
    #ebd-body { background: #ddd; color: #000; margin: 16px; }
    summary { cursor: pointer; font-size: 24px; margin-bottom: 8px; }
    .inspect_boxes { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-start; }
    .inspect_box, .inspect_handler { background: #fff; border: 1px solid #aaa; padding: 8px; }
    .inspect_box { max-width: 450px; }
    .inspect_handler { margin-bottom: 8px; }
    .inspect_box > p, .inspect_handler > p { color: #666; font: 12px monospace; margin: 0 0 6px; overflow-wrap: anywhere; }
  </style>`;
  return `<!doctype html><html><head><meta charset="utf-8">${head}${style}</head>${body.outerHTML}</html>`;
}

module.exports = { buildInspection };
