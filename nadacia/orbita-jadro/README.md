# Menu administrácie Orbity: ikony a oddelené časti

Úprava jadra **Orbity 1.5.0** — dva súbory, 71 riadkov záplaty:

1. **Ikony v ľavom menu** — každá položka má jednoduchú čiarovú ikonu (SVG priamo
   v HTML, farbu dedí z textu, takže funguje v tmavom aj svetlom vzhľade).
2. **Jemná čiara medzi časťami Obsah a Systém** — nadpis „Systém" má vrchnú linku
   vo farbe `--line`; nad prvým nadpisom čiara nie je.
3. **Stránky pluginov a tém sa dajú zaradiť do časti Obsah** — `add_admin_page()`
   prijíma voliteľné nastavenia:

```php
add_admin_page('vzhlad', 'Úvodná stránka', 'ak_admin_page',
    ['group' => 'content', 'after' => 'pages', 'icon' => 'home']);
```

| Kľúč | Význam |
|---|---|
| `group` | `content` (časť Obsah) alebo `system` (predvolené) |
| `after` | identifikátor položky, za ktorú sa zaradí (`pages`, `articles`, …) |
| `icon` | názov ikony: `overview`, `articles`, `pages`, `media`, `categories`, `home`, `plugins`, `themes`, `update`, `import`, `users`, `settings`, `profile`, `blok` |

Vďaka tomu je **Úvodná stránka** témy Anjelské krídla hneď pod **Stránkami**,
nie dole v Systéme.

## Nasadenie

```bash
git apply nadacia/orbita-jadro/menu-ikony.patch
```

Alebo nahrajte priložené súbory `src/ui.php` a `src/lib.php` do inštalácie Orbity
(sú to celé súbory z 1.5.0 aj s úpravou).

## Spätná kompatibilita

* Pluginy, ktoré volajú `add_admin_page()` s tromi argumentmi (SEO, MCP, StarCache,
  Code Injector), fungujú bez zmeny — ocitnú sa v časti Systém s predvolenou ikonou.
* Téma, ktorá posiela štvrtý argument, funguje aj na **neupravenom** jadre 1.5.0 —
  PHP nadbytočný argument ignoruje; stránka sa len zobrazí v Systéme a bez ikony.
  Overené spustením na oboch verziách.
