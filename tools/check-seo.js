// Valida SEO on-page rastreando el sitio en ejecución a partir de su sitemap.xml dinámico.
// Uso: node tools/check-seo.js [URL_BASE]     (por defecto http://localhost/cafe-huasteca)
// Revisa: title (≤70), meta description (≤160), un solo H1, canonical, Open Graph, JSON-LD,
// alt/title en imágenes, lazy loading, robots.txt y que todas las URL del sitemap respondan 200.
const BASE = (process.argv[2] || process.env.TEST_BASE_URL || 'http://localhost/cafe-huasteca').replace(/\/$/, '');
let errors = 0, warns = 0;
const bad = m => { console.log('✗ ' + m); errors++; };
const warn = m => { console.log('! ' + m); warns++; };

(async () => {
  const get = async p => { const r = await fetch(p.startsWith('http') ? p : BASE + p); return { code: r.status, text: await r.text() }; };
  const robots = await get('/robots.txt');
  if (robots.code !== 200) bad('robots.txt no responde');
  else {
    if (!/^Sitemap: https?:\/\//m.test(robots.text)) bad('robots.txt sin línea Sitemap');
    for (const d of ['/admin/', '/api/', '/checkout/', '/cuenta/']) if (!robots.text.includes('Disallow: ' + d)) bad(`robots.txt no excluye ${d}`);
  }
  const sm = await get('/sitemap.xml');
  if (sm.code !== 200 || !sm.text.includes('<urlset')) { bad('sitemap.xml no válido'); return finish(); }
  // El sitemap usa SITE_URL; para rastrear localmente se reemplaza por BASE
  const locs = [...sm.text.matchAll(/<url><loc>(.*?)<\/loc>/g)].map(m => m[1].replace(/&amp;/g, '&'));
  if (new Set(locs).size !== locs.length) bad('sitemap con URLs repetidas');
  console.log(`  sitemap: ${locs.length} URLs`);
  const titles = new Map();
  for (const loc of locs) {
    const path = new URL(loc).pathname.replace(/^\/cafe-huasteca/, '');
    const { code, text: h } = await get(path || '/');
    const f = path || '/';
    if (code !== 200) { bad(`${f}: responde ${code}`); continue; }
    const t = (h.match(/<title>(.*?)<\/title>/s) || [])[1];
    if (!t) bad(`${f}: falta <title>`); else { if (t.length > 70) bad(`${f}: <title> de ${t.length} caracteres (máx. 70)`); if (titles.has(t)) bad(`${f}: título duplicado con ${titles.get(t)}`); titles.set(t, f); }
    const d = (h.match(/<meta name="description" content="(.*?)"/s) || [])[1];
    if (!d) bad(`${f}: falta meta description`); else if (d.length > 160) bad(`${f}: description de ${d.length} caracteres (máx. 160)`);
    const n = (h.match(/<h1[\s>]/g) || []).length; if (n !== 1) bad(`${f}: debe tener un H1 (tiene ${n})`);
    if (!/<h2[\s>]/.test(h)) warn(`${f}: sin H2`);
    if (!/<link rel="canonical" href="https?:\/\//.test(h)) bad(`${f}: falta canonical absoluto`);
    if (!/property="og:title"/.test(h) || !/property="og:image"/.test(h)) bad(`${f}: falta Open Graph`);
    if (!/application\/ld\+json/.test(h)) warn(`${f}: sin datos estructurados`);
    if (/name="robots" content="noindex/.test(h)) bad(`${f}: está en el sitemap pero tiene noindex`);
    const imgs = h.match(/<img\b[^>]*>/g) || [];
    imgs.forEach((im, i) => {
      if (!/\balt="[^"]+"/.test(im)) bad(`${f}: imagen sin alt: ${im.slice(0, 80)}`);
      if (!/\btitle="[^"]+"/.test(im)) bad(`${f}: imagen sin title: ${im.slice(0, 80)}`);
      if (!/\b(width|height)=/.test(im)) warn(`${f}: imagen sin width/height`);
      if (i > 3 && !/loading="lazy"|fetchpriority/.test(im)) warn(`${f}: imagen ${i + 1} sin lazy loading`);
    });
  }
  finish();
})().catch(e => { console.error('No se pudo rastrear ' + BASE + ': ' + e.message); process.exit(2); });

function finish() {
  console.log(errors ? `\n${errors} problema(s) de SEO, ${warns} aviso(s)` : `\n✓ SEO correcto (${warns} aviso(s))`);
  process.exit(errors ? 1 : 0);
}
