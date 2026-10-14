// Audit d'accessibilité WCAG 2.1 A/AA (axe-core) des pages principales — lot 5, repris au lot 11.
//
// Usage (depuis mooc-pftmh-docker/, plateforme démarrée, comptes de test présents) :
//   docker run --rm --network host --user root --entrypoint sh -v "$PWD/scripts:/work" \
//     -e MDP_TEST="<mot de passe des comptes de test>" zenika/alpine-chrome:with-puppeteer -c 'cd /usr/src/app && npm i --silent axe-core@4 \
//     && cp /work/audit-accessibilite.js . && node audit-accessibilite.js'
// Résultat détaillé : scripts/resultats.json (non versionné).
// Le mot de passe des comptes de test est lu dans MDP_TEST : il n'est pas écrit dans le dépôt.
//
// Limite : un outil automatique ne couvre qu'une partie des critères WCAG ; l'audit formel du
// lot 11 ajoute les vérifications manuelles (clavier, lecteur d'écran, sous-titres…).
const puppeteer = require('puppeteer');
const fs = require('fs');
const axeSource = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
const BASE = 'http://localhost:8080';
const MDP_TEST = process.env.MDP_TEST;
if (!MDP_TEST) {
  console.error('Variable MDP_TEST absente : mot de passe des comptes de test.');
  process.exit(1);
}

async function audit(page, nom, url) {
  await page.goto(BASE + url, {waitUntil: 'networkidle0', timeout: 90000});
  await page.evaluate(axeSource);
  const res = await page.evaluate(async () => await axe.run(document, {
    runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']},
  }));
  return {nom, url, violations: res.violations.map(v => ({
    id: v.id, impact: v.impact, aide: v.help, noeuds: v.nodes.length,
    exemples: v.nodes.slice(0, 3).map(n => n.target.join(' ') + ' :: ' + (n.failureSummary || '').split('\n').slice(1, 2).join('')),
  }))};
}

async function connexion(page, user) {
  await page.goto(BASE + '/login/index.php', {waitUntil: 'networkidle0'});
  await page.type('#username', user);
  await page.type('#password', MDP_TEST);
  await Promise.all([page.waitForNavigation({waitUntil: 'networkidle0'}), page.click('#loginbtn')]);
}

(async () => {
  const browser = await puppeteer.launch({args: ['--no-sandbox'], executablePath: process.env.PUPPETEER_EXECUTABLE_PATH});
  const out = [];
  let page = await browser.newPage();
  await page.setViewport({width: 1440, height: 900});
  out.push(await audit(page, 'Accueil (visiteur)', '/'));
  out.push(await audit(page, 'Connexion', '/login/index.php'));
  out.push(await audit(page, 'Création de compte', '/login/signup.php'));
  for (const [user, pages] of [
    ['apprenant.test', [['Tableau de bord (apprenant)', '/my/'], ['Mes cours (apprenant)', '/my/courses.php'],
      ['Mes badges (apprenant)', '/badges/mybadges.php']]],
    ['gestionnaire.test', [['Tableau de bord (gestionnaire)', '/my/'], ['Rapports personnalisés', '/reportbuilder/index.php']]],
  ]) {
    const ctx = await browser.createBrowserContext();
    page = await ctx.newPage();
    await page.setViewport({width: 1440, height: 900});
    await connexion(page, user);
    for (const [nom, url] of pages) {
      out.push(await audit(page, nom, url));
    }
    await ctx.close();
  }
  await browser.close();
  fs.writeFileSync('/work/resultats.json', JSON.stringify(out, null, 2));
  for (const r of out) {
    console.log(`\n== ${r.nom} (${r.url}) : ${r.violations.length} règle(s) en échec`);
    for (const v of r.violations) {
      console.log(`  [${v.impact}] ${v.id} — ${v.aide} (${v.noeuds} élément(s))`);
      v.exemples.forEach(e => console.log('      ' + e));
    }
  }
})().catch(e => { console.error(e); process.exit(1); });
