// Test für den Hell/Dunkel Schalter:  node tests/farbmodus.js
const fs = require('fs'), vm = require('vm'), path = require('path');
const code = fs.readFileSync(path.join(__dirname, '../michachildv5/assets/farbmodus.js'), 'utf8');

function seite({ modus, gemerkt, geraetDunkel = false, gesperrt = false }) {
  const attr = {}, lager = gemerkt ? { 'mc5-modus': gemerkt } : {};
  let klick;
  const knopf = {}; knopf.setAttribute = (k, v) => { knopf[k] = v; };
  const fertig = [];
  const sperre = () => { if (gesperrt) throw new Error('gesperrt'); };
  vm.runInNewContext(code, {
    window: { mc5Modus: modus, matchMedia: () => ({ matches: geraetDunkel }) },
    localStorage: { getItem: k => { sperre(); return lager[k] ?? null; }, setItem: (k, v) => { sperre(); lager[k] = v; } },
    document: {
      documentElement: { setAttribute: (k, v) => { attr[k] = v; }, getAttribute: k => attr[k] },
      addEventListener: (art, fn) => { if (art === 'click') klick = fn; else fertig.push(fn); },
      querySelectorAll: () => [knopf],
    },
  });
  let verhindert = false;
  const druecke = (trifft = true) => klick({ target: { closest: () => (trifft ? {} : null) }, preventDefault: () => { verhindert = true; } });
  fertig.forEach(fn => fn());
  return { gedrueckt: () => knopf['aria-pressed'], modus: () => attr['data-mc5'], lager, druecke, verhindert: () => verhindert };
}

let fehler = 0;
const pruefe = (was, ok) => { if (!ok) fehler++; console.log((ok ? '  ok    ' : '  FEHLT ') + was); };

pruefe('auto folgt dem Gerät', seite({ modus: 'auto', geraetDunkel: true }).modus() === 'dunkel');
pruefe('Vorgabe hell gewinnt gegen Gerät', seite({ modus: 'hell', geraetDunkel: true }).modus() === 'hell');
pruefe('Wahl vom Besucher gewinnt', seite({ modus: 'hell', gemerkt: 'dunkel' }).modus() === 'dunkel');
pruefe('Quatsch im Speicher zählt nicht', seite({ modus: 'hell', gemerkt: 'lila' }).modus() === 'hell');

const s = seite({ modus: 'hell' });
s.druecke(false);
pruefe('Klick woanders macht nichts', s.modus() === 'hell' && !s.verhindert());
s.druecke();
pruefe('Klick auf Knopf schaltet und merkt', s.modus() === 'dunkel' && s.lager['mc5-modus'] === 'dunkel' && s.verhindert());

const p = seite({ modus: 'hell', gesperrt: true });
p.druecke();
pruefe('Speicher gesperrt: schaltet trotzdem', p.modus() === 'dunkel');

const a = seite({ modus: 'hell' });
pruefe('aria-pressed beim Laden', a.gedrueckt() === 'false');
a.druecke();
pruefe('aria-pressed nach Klick', a.gedrueckt() === 'true');

process.exit(fehler ? 1 : 0);
