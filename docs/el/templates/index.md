# Αναφορά προτύπων

Τα βασικά πρότυπα βρίσκονται στο `templates/`· τα skins μπορούν να αντικαθιστούν αρχεία με το ίδιο όνομα (`skins/<slug>/templates/`). Η στήλη μεταβλητών μετράει μόνο τα σημεία κλήσης `Response::view('<πρότυπο>', [...])` στον **βασικό κώδικα**: όταν ένα plugin καλεί το ίδιο πρότυπο, περνάει τις δικές του μεταβλητές, οι οποίες δεν μετρώνται. Αν λείπει ένα κλειδί από τη λίστα, η σελίδα το εμφανίζει ως undefined.

| Ομάδα | Πρότυπο |
|---|---|
| Σύνδεση και εγγραφή | [login](auth.md) |
| Σύνδεση και εγγραφή | [register](auth.md) |
| Σύνδεση και εγγραφή | [register-verify](auth.md) |
| Σύνδεση και εγγραφή | [activate](auth.md) |
| Σύνδεση και εγγραφή | [2fa-verify](auth.md) |
| Σύνδεση και εγγραφή | [authorize](auth.md) |
| Σύνδεση και εγγραφή | [fast-pass](auth.md) |
| Ανάκτηση λογαριασμού | [recovery](recovery.md) |
| Ανάκτηση λογαριασμού | [recovery-family](recovery.md) |
| Ανάκτηση λογαριασμού | [recovery-secure](recovery.md) |
| Ανάκτηση λογαριασμού | [recovery-sent](recovery.md) |
| Κελύφη σελίδας | [app-shell](shell.md) |
| Κελύφη σελίδας | [admin-shell](shell.md) |
| Κελύφη σελίδας | [special](shell.md) |
| Αρχική σελίδα | [home](home.md) |
| Αρχική σελίδα | [home-page](home.md) |
| Αρχική σελίδα | [home-custom](home.md) |
| Κοινά τμήματα | [_email_list](partial.md) |
| Κοινά τμήματα | [_lang_picker](partial.md) |
| Κοινά τμήματα | [_mobile_menu](partial.md) |
| Κοινά τμήματα | [_site_sky](partial.md) |
