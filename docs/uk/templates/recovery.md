# Шаблони: Сторінки відновлення облікового запису

> Цю сторінку створює `code-scripts/docgen.php`; повторно згенеруйте її після зміни коду — ручні правки буде перезаписано.
>
> Джерело: місця викликів `Response::view()` у коді та `docs-internal/docmeta/templates.json`

### recovery

Точка входу заявок на відновлення. Заповніть інформацію про обліковий запис, контактні дані та підтверджувальні матеріали; після надсилання створюється заявка.

- Файл: `templates/recovery.php`
- Змінні: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

Сторінка відновлення, пов'язана із сімейними групами. Використовується на шляху через опікуна, окремо від звичайної заявки.

- Файл: `templates/recovery-family.php`
- Змінні: `username`, `maskedGuardian`, `error`

### recovery-secure

Сторінка налаштування та відображення облікових даних відновлення. Коди відновлення та нові прив'язки двофакторної перевірки завершуються тут; QR-код секції `TotpSection` малюється локально плагіном totp-qr.

- Файл: `templates/recovery-secure.php`
- Змінні: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

Сторінка сповіщення після успішного надсилання заявки. Не розкриває, чи існує заявка, щоб її не можна було використати для перевірки облікових записів.

- Файл: `templates/recovery-sent.php`
- Змінні: `title`, `contact`

