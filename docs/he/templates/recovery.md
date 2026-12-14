# תבניות: עמודי שחזור חשבון

> עמוד זה נוצר על ידי `code-scripts/docgen.php`; צור אותו מחדש לאחר שינוי הקוד — עריכות ידניות יוחלפו.
>
> מקור: נקודות קריאה `Response::view()` בקוד ו-`docs-internal/docmeta/templates.json`

### recovery

הכניסה לבקשות שחזור. מלא פרטי חשבון, פרטי קשר ומסמכים תומכים; בהגשה נוצר כרטיס.

- קובץ: `templates/recovery.php`
- משתנים: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

עמוד השחזור הקשור לקבוצות משפחתיות. משמש במסלול האפוטרופוס, נפרד מבקשה רגילה.

- קובץ: `templates/recovery-family.php`
- משתנים: `username`, `maskedGuardian`, `error`

### recovery-secure

עמוד הגדרת והצגת אישורי השחזור. קודי שחזור וקשירת אימות דו-שלבי חדשה מושלמים כאן; קוד ה-QR של `TotpSection` מצויר מקומית על ידי תוסף totp-qr.

- קובץ: `templates/recovery-secure.php`
- משתנים: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

עמוד ההודעה לאחר הגשת בקשה מוצלחת. אינו חושף אם קיים כרטיס, כדי שלא ישמש לאיתור חשבונות.

- קובץ: `templates/recovery-sent.php`
- משתנים: `title`, `contact`

