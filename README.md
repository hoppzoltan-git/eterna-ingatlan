# Eterna Ingatlan – WordPress téma és ingatlankezelő bővítmény

Egyszerű, magyar nyelvű ingatlanos weboldal, amelyet hozzá nem értő ingatlanosok is kezelni tudnak.

## Tartalom

| Mappa | Mi ez? |
| --- | --- |
| `wordpress/eterna-ingatlan/` | A bővítmény: ingatlanok, munkatársak, kereső, térkép, kedvencek, érdeklődések, hívólista, angol nyelv |
| `wordpress/eterna/` | A téma (az Eterna arculatával), blokkszerkesztős oldalakhoz |
| `wordpress/*.zip` | Ugyanez feltölthető formában (Bővítmények / Témák → Feltöltés) |
| `demo/` | Statikus bemutató oldal mintaadatokkal – ezt telepíti a Vercel |
| `tools/demo-export/` | A bemutató oldal elkészítő szkriptje (teszt-WordPressből) |

## Telepítés WordPressre

1. Bővítmények → Új bővítmény → Feltöltés → `eterna-ingatlan.zip` → Bekapcsolás.
2. Megjelenés → Témák → Új téma → Feltöltés → `eterna.zip` → Bekapcsolás (létrehozza az alapoldalakat és a menüket).
3. Beállítások → Közvetlen hivatkozások → „Bejegyzés neve”.
4. Felhasználók → Új felhasználó, szerepkör: **Ingatlanos**.

Követelmény: WordPress 6.4+, PHP 7.4+ (tesztelve PHP 8.3-mal és a legfrissebb WordPress-szel).

Az admin felületen a **Weboldal beállításai** menüben írható át minden állandó szöveg (fejléc, lábléc, gombok, elérhetőségek, színek, logó).
Yoast SEO bekapcsolása esetén a téma saját SEO-címkéi kikapcsolnak.

## Fejlesztőknek

A tömörített CSS/JS (`assets/dist`) a `tools/build.sh` paranccsal készül újra, ha a `style.css`, `theme.js` vagy `front.js` változik.

## Vercel

Projekt importálása ebből a repóból: **Root Directory: `demo`**, Framework Preset: **Other**, build parancs nélkül.
