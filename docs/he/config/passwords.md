# config/passwords.php

> דף זה נוצר על ידי `code-scripts/docgen.php`; אחרי שינוי בקוד פשוט צרו אותו מחדש — שינויים ידניים יימחקו.
>
> מקור: `config/passwords.php`

גיבוב סיסמאות. כברירת מחדל נבחר Argon2id אוטומטית לפי יכולות השרת; כש־PHP אין Argon2 או ש־`memory_limit` לא מספיק, משתמשים ב־bcrypt אוטומטית. השינוי משפיע רק על גיבובים חדשים שייכתבו אחריו; גיבובים קיימים נכתבים מחדש אוטומטית בכניסה הבאה של המשתמש לפי `upgrade`.

סה״כ 3 פריטים.

## פריטי תצורה

| מפתח | משתנה סביבה | ערך ברירת מחדל | תיאור |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | מערך ריק | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
