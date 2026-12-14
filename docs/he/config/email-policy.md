# config/email-policy.php

> דף זה נוצר על ידי `code-scripts/docgen.php`; אחרי שינוי בקוד פשוט צרו אותו מחדש — שינויים ידניים יימחקו.
>
> מקור: `config/email-policy.php`

רשימה שחורה של דומיינים לאימייל. ההרשמה ושינוי האימייל נחסמים כאן; כל הבקשות החסומות מקבלות את אותו טקסט, בלי להבדיל סיבה לפי דומיין — הבדלה פירושה לומר לצד השני שנשאר לו רק דומיין אחד.

סה״כ 11 פריטים.

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## אחר

| מפתח | משתנה סביבה | ערך ברירת מחדל | תיאור |
|---|---|---|---|
| `blocked_domains` | — | מערך ריק | Add extra blocked domains here; the message stays the same. |
