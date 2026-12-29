# Local fonts

The theme loads its fonts from this folder (no Google Fonts request: faster,
and no cookie consent needed). `assets/css/main.css` expects exactly these
three files:

| File                                | Font                            | Weights          |
|-------------------------------------|---------------------------------|------------------|
| `bricolage-grotesque-latin.woff2`   | Bricolage Grotesque (headings)  | variable 600–800 |
| `figtree-latin.woff2`               | Figtree (text)                  | variable 400–700 |
| `cinzel-700-latin.woff2`            | Cinzel (header logo wordmark)   | 700              |

Both are free fonts (SIL Open Font License) from Google Fonts, latin subset,
downloaded once on 19 Oct 2026 from fonts.gstatic.com (the files Google
Fonts serves for `family=Bricolage+Grotesque:opsz,wght@12..96,600..800` and
`family=Figtree:wght@400..700`).

The `฿` sign is not in the latin subset: browsers draw it with the system
font, which looks the same at these sizes.

Cinzel 700 (latin, SIL Open Font License) was added on 20 Nov 2026 from
the @fontsource/cinzel 5.3.0 package (same file Google Fonts serves); it is
used only for the header logo name.

`inc/assets.php` preloads all three files (only when they are present). Without
them the site falls back to system fonts: nothing breaks.
