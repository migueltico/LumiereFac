(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(500);
  const tpl = document.createElement('template');
  tpl.innerHTML = '<div><lumi-portal></lumi-portal></div>';
  const frag = tpl.content.cloneNode(true);
  const staging = document.createElement('div');
  staging.appendChild(frag);
  const portal = staging.querySelector('lumi-portal');
  const antes = Boolean(portal.props);
  customElements.upgrade(staging);
  return JSON.stringify({ antes, trasAdoptar: Boolean(portal.props), existentes: document.querySelectorAll('lumi-portal').length });
})();
