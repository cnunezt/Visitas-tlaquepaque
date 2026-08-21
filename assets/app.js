(() => {
  const $ = (s) => document.querySelector(s);
  const $$ = (s) => [...document.querySelectorAll(s)];
  const mexicoFields = $('#mexicoFields');
  const foreignFields = $('#foreignFields');
  const stateSelect = $('#stateSelect');
  const municipalityWrap = $('#municipalityWrap');
  const municipalitySelect = $('#municipalitySelect');
  const reasonSelect = $('#reasonSelect');
  const placeSelect = $('#placeSelect');
  const reasonDetailWrap = $('#reasonDetailWrap');
  const placeDetailWrap = $('#placeDetailWrap');

  function updateOriginFields() {
    const type = document.querySelector('input[name="origin_type"]:checked')?.value || 'mexico';
    const isMexico = type === 'mexico';
    if (mexicoFields) mexicoFields.hidden = !isMexico;
    if (foreignFields) foreignFields.hidden = isMexico;
    const stateRequired = isMexico ? stateSelect : null;
    if (stateSelect) stateSelect.required = isMexico;
    const country = document.querySelector('input[name="foreign_country"]');
    if (country) country.required = !isMexico;
    updateMunicipality();
  }
  function updateMunicipality() {
    if (!municipalityWrap || !stateSelect) return;
    const show = !mexicoFields.hidden && stateSelect.value === 'Jalisco';
    municipalityWrap.hidden = !show;
    if (municipalitySelect) municipalitySelect.required = show;
  }
  function updateOtherFields() {
    if (reasonDetailWrap && reasonSelect) reasonDetailWrap.hidden = reasonSelect.value !== 'Otro';
    if (placeDetailWrap && placeSelect) placeDetailWrap.hidden = placeSelect.value !== 'Otro';
  }
  $$('input[name="origin_type"]').forEach(el => el.addEventListener('change', updateOriginFields));
  stateSelect?.addEventListener('change', updateMunicipality);
  reasonSelect?.addEventListener('change', updateOtherFields);
  placeSelect?.addEventListener('change', updateOtherFields);
  updateOriginFields(); updateOtherFields();

  const stats = window.REPORT_STATS || {};
  const topEntries = (obj, limit = 10) => Object.entries(obj || {}).sort((a,b) => b[1]-a[1]).slice(0, limit);
  function renderBars(id, obj, limit = 10) {
    const root = document.getElementById(id); if (!root) return;
    const entries = topEntries(obj, limit);
    if (!entries.length) { root.innerHTML = '<p class="muted">Sin datos en este periodo.</p>'; return; }
    const max = Math.max(...entries.map(e => Number(e[1]) || 0), 1);
    root.innerHTML = entries.map(([label, value]) => {
      const pct = Math.max(2, (Number(value)/max)*100);
      return `<div class="bar-row" title="${escapeHtml(label)}: ${value}"><div class="bar-label">${escapeHtml(label)}</div><div class="bar-track"><div class="bar-fill" style="width:${pct}%"></div></div><div class="bar-value">${Number(value).toLocaleString('es-MX')}</div></div>`;
    }).join('');
  }
  function escapeHtml(s) { return String(s).replace(/[&<>'"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c])); }

  renderBars('originBars', stats.origins, 12);
  renderBars('reasonBars', stats.reasons, 8);
  renderBars('placeBars', stats.places, 10);
  renderBars('municipalityBars', stats.municipalities, 8);
  renderBars('countryBars', stats.countries, 8);

  const donut = $('#originDonut'); const legend = $('#originLegend');
  if (donut && legend) {
    const mx = Number(stats.mexico_people || 0), foreign = Number(stats.foreign_people || 0), total = mx + foreign;
    const mxPct = total ? (mx/total)*100 : 0;
    donut.style.background = `conic-gradient(var(--primary) 0 ${mxPct}%, var(--accent) ${mxPct}% 100%)`;
    legend.innerHTML = [
      ['México', mx, total ? (mx/total*100).toFixed(1) : '0.0'],
      ['Extranjero', foreign, total ? (foreign/total*100).toFixed(1) : '0.0']
    ].map(([label,value,pct]) => `<div class="legend-item"><span class="legend-swatch"></span><span>${label}<br><small>${pct}% del total</small></span><strong>${Number(value).toLocaleString('es-MX')}</strong></div>`).join('');
  }
})();
