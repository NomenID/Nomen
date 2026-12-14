<h1>Στατικά αρχεία (assets)</h1>

Τα CSS/JS του skin βρίσκονται στον δικό του κατάλογο `assets/` και εξυπηρετούνται μέσω της διαδρομής `/skin-assets/<slug>/` του πυρήνα, με hash περιεχομένου και cache 7 ημερών. Μην αντιγράφετε πλέον αρχεία στο `public/assets/skins/`.

Το CSS του πυρήνα βρίσκεται στο `public/css/` και είναι κοινό για όλα τα skins. **Μην τροποποιείτε αρχεία του πυρήνα στο skin** — θα αντικατασταθούν κατά την αναβάθμιση.

## Ως αρχεία

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

Στο layout, δημιουργήστε τις διευθύνσεις με `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

Το `?v=` είναι τα πρώτα 8 ψηφία του md5 του περιεχομένου του αρχείου· αλλάζει αυτόματα όταν αλλάζει το αρχείο, δεν χρειάζεται να το γράψετε χειροκίνητα. Τα assets εξυπηρετούνται μόνο αν είναι εγκατεστημένο το skin (υπάρχει το `skins/<slug>/skin.json`)· η διάσχιση διαδρομής (path traversal) και οι επεκτάσεις εκτός λίστας επιτρεπόμενων απορρίπτονται. Αυτή η δυνατότητα απαιτεί Nomen 1.14.3+.

Μικρές ρυθμίσεις μερικών δεκάδων γραμμών μπορούν επίσης να ενσωματωθούν απευθείας στο layout, αλλά δεν μπαίνουν σε cache και κάθε αλλαγή μεγαλώνει ολόκληρη τη σελίδα· ένα σωστό skin χρησιμοποιεί το `assets/` παραπάνω.

## Μεταβλητές CSS

Για να αλλάξετε τα χρώματα ενός skin, παρακάμπτετε αυτές τις μεταβλητές — μην αλλάζετε τα χρώματα μέσα στους επιλογείς. Ο πυρήνας ορίζει ένα σύνολο στο `public/css/style.css` (το σκούρο είναι το προεπιλεγμένο, το ανοιχτό κάτω από το `[data-theme="light"]`)· αρκεί το skin να παρακάμψει τα `:root` και `[data-theme="light"]`:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

Για το ανοιχτό θέμα γράψτε `[data-theme="light"] { --color-bg: #ffffff; ... }`. **Χρειάζονται και τα δύο σύνολα**, αλλιώς ο χρήστης που αλλάζει θέμα θα δει τα μισά χρώματα να μην ακολουθούν.

Χρήση σε components:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Μια τιμή πτώσης (fallback) `var(--color-bg-secondary, #161b22)` είναι πιο ασφαλής: αν το skin παραλείψει έναν ορισμό, το χρώμα δεν γίνεται διαφανές.

## Σκούρο / Ανοιχτό

- Το να γράψετε μόνο ένα σύνολο χρωμάτων σημαίνει υποστήριξη ενός μόνο θέματος. Ή γράφετε και τα δύο σύνολα, ή τα κάνετε όλα με μεταβλητές.
- Την τελική τιμή του θέματος τη γράφει το layout στο `<html data-theme>`: χωρίς προτίμηση χρήστη ακολουθεί το σύστημα· ο χρήστης μπορεί επίσης να καθορίσει ανοιχτό/σκούρο. Το CSS των components αναγνωρίζει μόνο το `[data-theme="light"]`· μην ακούτε μόνοι σας το `prefers-color-scheme`, αλλιώς θα συγκρουστεί με την τοπική προτίμηση του ιστότοπου.
- Αποτροπή αναλαμπής στην πρώτη οθόνη: στο layout, πριν από το CSS, ορίστε το `data-theme` με ένα inline script (αυτό υπάρχει στο σκελετό).

## RTL

Τα αραβικά, τα εβραϊκά και τα περσικά χρειάζονται καθρεπτισμό. Ο πυρήνας έχει το `public/css/rtl.css`, το οποίο φορτώνεται για γλώσσες RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Μην γράφετε στο CSS του skin ιδιότητες κατεύθυνσης όπως `margin-left` / `padding-right`· χρησιμοποιήστε `margin-inline-start`, `padding-inline-end` και `text-align: start`. Αν γράψετε ιδιότητες κατεύθυνσης, θα πρέπει να τις καθρεπτίσετε ξανά στο `rtl.css` — εύκολα το ξεχνά κανείς.

Το `<html dir="...">` το εξάγει το layout (`I18n::dir()`)· μην το σκληρογραφείτε ως `ltr`.

## Γραμματοσειρές

Το `--font` περιέχει ήδη κινέζικο fallback (`Noto Sans SC`). Αν θέλει το skin να αλλάξει γραμματοσειρά:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Τα δικά σας αρχεία γραμματοσειράς μπαίνουν στο `assets/fonts/` και αναφέρονται στο CSS με σχετικές διαδρομές όπως `url("fonts/foo.woff2")` — το CSS εξυπηρετείται από το `/skin-assets/<slug>/skin.css`, άρα οι σχετικές διαδρομές καταλήγουν στο δικό σας `assets/`. Προτιμήστε το `.woff2`, με fallback το `.woff`. **Μην καλείτε εξωτερικά CDN γραμματοσειρών** — σε ορισμένες περιοχές δεν φορτώνουν καθόλου και η σελίδα αναβοσβήνει.

## Εικόνες

- Για τα εικονίδια του skin προτιμήστε SVG· βάλτε τα στο `assets/`.
- Στο CSS χρησιμοποιήστε σχετική διαδρομή `url("images/foo.svg")`, ή στην PHP δημιουργήστε απόλυτη διεύθυνση με `Skins::assetUrl($self, 'images/foo.svg')`.
- Στις διακοσμητικές εικόνες προσθέστε `alt=""`· στις εικόνες με πληροφορία γράψτε καθαρό `alt`.

## Λίστα ελέγχου

- [ ] Τα assets δημιουργούνται με `Skins::assetUrl()`· δεν υπάρχουν χειρόγραφες διαδρομές `/assets/skins/`
- [ ] Ελέγχθηκε στο ανοιχτό θέμα (όχι μόνο στο σκούρο)
- [ ] Ελέγχθηκε σε γλώσσα RTL
- [ ] Ανοίχθηκε σε κινητό· δεν υπάρχει οριζόντια μπάρα κύλισης
- [ ] Δεν τροποποιήθηκε κανένα αρχείο στο `public/css/`
