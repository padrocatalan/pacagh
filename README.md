# Les meves apps

Web apps personals (PWA, en català), publicades amb GitHub Pages a https://padrocatalan.github.io/pacagh/

| Carpeta | App | Adreça |
|---|---|---|
| `torna/` | **Torna** — disciplina i no abandonar les tasques, amb enfocament psicoanalític | `/pacagh/torna/` |
| `pen/` | **PEN** — pla d'entrenament i nutrició | `/pacagh/pen/` |
| `hpo/` | **Pisos HPO** — només una redirecció: l'app viu al repositori `padrocatalan/rshpo-monitor` (s'actualitza sola cada 3 hores) | `/pacagh/hpo/` → `/rshpo-monitor/` |

- `index.html` (arrel) és la pàgina d'inici que enllaça totes les apps.
- `pla/` i `sw.js` de l'arrel només existeixen perquè les adreces antigues (`/pacagh/pla/` i `/pacagh/`) continuïn funcionant: redirigeixen i desactiven els service workers antics.
- Cada app té el seu `sw.js` i la seva memòria cau amb un prefix propi (`torna-`, `pla-`); en activar-se, cada una només esborra les seves versions antigues.
- Les dades de cada app es guarden només al navegador (localStorage / IndexedDB). Totes comparteixen el mateix origen, així que moure una app de carpeta no fa perdre dades.

Per afegir una app nova: crea'n la carpeta (`nom/index.html`, `manifest.webmanifest`, `icon.svg`, `sw.js` amb memòria cau `nom-vN`) i afegeix-la a `index.html` de l'arrel.
