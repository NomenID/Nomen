# Szablony: Strony odzyskiwania konta

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: miejsca wywołań `Response::view()` w kodzie oraz `docs-internal/docmeta/templates.json`

### recovery

Punkt wejścia wniosków o odzyskanie. Wypełnij informacje o koncie, dane kontaktowe i dowody; po wysłaniu tworzone jest zgłoszenie.

- Plik: `templates/recovery.php`
- Zmienne: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

Strona odzyskiwania związana z grupami rodzinnymi. Używana na ścieżce opiekuna, oddzielona od zwykłego wniosku.

- Plik: `templates/recovery-family.php`
- Zmienne: `username`, `maskedGuardian`, `error`

### recovery-secure

Strona konfiguracji i wyświetlania danych logowania do odzyskiwania. Kody odzyskiwania i nowe powiązania weryfikacji dwustopniowej są tu finalizowane; kod QR sekcji `TotpSection` jest rysowany lokalnie przez wtyczkę totp-qr.

- Plik: `templates/recovery-secure.php`
- Zmienne: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

Strona informacyjna po pomyślnym wysłaniu wniosku. Nie ujawnia, czy zgłoszenie istnieje, aby nie można było go użyć do wykrywania kont.

- Plik: `templates/recovery-sent.php`
- Zmienne: `title`, `contact`

