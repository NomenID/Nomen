<h1>Tweestapsverificatie</h1>

Twee niveaus: het sitebeleid (beheer) en het gebruikersbeleid (instellingenpagina).**Beide gelden, en de strengste wint**.

## Sitebeleid

Beheer → "Instellingen" → "Tweestapsverificatie bij aanmelding", opgeslagen in `security.login_2fa` in `site_settings`:

| Waarde | Gedrag |
| --- | --- |
| `off` (standaard) | Geen tweede-factorstap |
| `new_device` | Een tweede factor is alleen vereist wanneer het huidige apparaat geen vertrouwd apparaat is |
| `every_login` | Vereist bij elke aanmelding |

**Controleer voordat je het aanzet**: de site heeft SMTP ingesteld, gebruikers hebben al TOTP ingesteld, of hebben een account van derden gekoppeld. Anders kan een gebruiker helemaal geen bruikbare tweede factor hebben — in dat geval laat het systeem ze door (zie "Degradatie" hieronder), wat het nutteloos maakt.

## Gebruikersbeleid

De instellingenpagina biedt "Alleen nieuwe apparaten" of "Verifieer bij elke aanmelding" (`POST /settings/two-factor/policy`).

Bij het kiezen van "Verifieer bij elke aanmelding" moet het account minstens één bruikbare tweede factor hebben; anders **weigert de backend om op te slaan** — zo kan je jezelf niet buitensluiten.

Wanneer het sitebeleid `off` is, heeft het gebruikersbeleid geen effect.

## Tweede factoren

Met Beheer → "Aanmeldingsmethoden" → "Verificatiemethoden in twee stappen" kan een categorie sitebreed worden uitgeschakeld; alles staat standaard aan. Een factor verschijnt alleen wanneer het account die werkelijk heeft. Herstelcodes worden niet door de schakelaars beïnvloed en blijven altijd de fallback.

Een type dat al als eerste factor is gebruikt, verschijnt niet opnieuw (bij aanmelding met een wachtwoord wordt in de tweede stap geen wachtwoord gevraagd; bij aanmelding met GitHub wordt GitHub nooit meer aangeboden).

| Factor | Voorwaarde | Waar het staat |
| --- | --- | --- |
| E-mailcode | SMTP beschikbaar + het account heeft een verifieerd e-mailadres | Geen (tijdelijke codes gaan via de sessie) |
| Authenticator-app (TOTP) | Door de gebruiker ingeschakeld op de instellingenpagina | `user_totp_secrets` |
| Herstelcodes | Gegenereerd en er zijn nog ongebruikte | `user_recovery_codes` |
| Wachtwoord | Alleen beschikbaar wanneer de eerste factor geen wachtwoord is | `users.password_hash` |
| Account van derden | Provider ingeschakeld + account gekoppeld + niet uitgeschakeld in het beheer | `user_identities` |

### Account van derden als tweede factor

Na het kiezen van deze optie springt de gebruiker naar de autorisatie van de provider; bij terugkomst worden alleen identiteiten **die al aan het huidige account zijn gekoppeld** aanvaard; er wordt geen account aangemaakt en er wordt niets automatisch gekoppeld. De eigen beveiligingssterkte van de provider bepaalt hoe sterk deze stap is.

### Degradatie: doorlaten wanneer er geen bruikbare factor is

Dit is **bewust ontworpen**, geen bug: als de site `every_login` aan heeft maar de gebruiker geen TOTP, geen e-mail, geen herstelcodes en geen gekoppeld account van derden heeft, dan zou blokkeren de persoon buitensluiten. In dat geval wordt er dus gewoon doorgelaten.

De kosten: **het aanzetten van tweestapsverificatie op siteniveau betekent niet dat iedereen beschermd is**. Voor echte bescherming gebruik je TOTP of verplicht je e-mailverificatie.

## TOTP instellen

Instellingenpagina → "Tweestapsverificatie" → "Authenticator-app":

1. De server genereert een geheim en een `otpauth://`-link (`/2fa/totp/setup`).
1. De pagina toont een QR-code (in de browser getekend wanneer de `totp-qr`-plugin is geïnstalleerd) en het geheim voor handmatige invoer.
1. De gebruiker voert een 6-cijferige code in; nadat `/2fa/totp/verify` die valideert en `verified = 1` zet, is TOTP officieel ingeschakeld.
1. Ook bij het uitschakelen (`/2fa/totp/disable`) is identiteitsbevestiging vereist.

Per account wordt slechts één record bewaard. Het geheim staat in `user_totp_secrets`; **die rij verwijderen staat gelijk aan het uitschakelen van tweestapsverificatie**.

## Herstelcodes

```bash
# 生成（需要密码确认）
curl -X POST https://你的站点/2fa/recovery-codes/generate -b cookie.txt -d "_csrf=<token>"
```

- 8 tegelijk, elk 12 cijfers, **slechts één keer weergegeven**.
- Het genereren van een nieuwe batch verwijderd de oude.
- Elke code werkt één keer; na gebruik wordt `used_at` geschreven.
- Zowel genereren als verwijderen vereist het invoeren van het wachtwoord; in accountherstelmodus wordt dit overgeslagen (het oude wachtwoord is precies het probleem).

Herstelcodes zijn **alleen een tweede factor voor aanmelding**, geen accountherstel. Als een account volledig onbereikbaar is, gebruik je [Accountherstel](recovery.nomen).

## Sessies in afwachting

Wanneer de eerste factor slaagt en een tweede factor nodig is, wordt een `2fa_pending`-sessie geschreven, geldig voor `two_factor_pending_ttl` (standaard 600 seconden). Bij een timeout of het wijzigen van browser moet je opnieuw aanmelden.

De sessie draagt ook een snapshot van het account mee: op de tweestapsverificatiepagina klik je op "kan niet verifiëren" en het gaat mee naar de beroepsprocedure, zodat de gebruiker gebruikersnaam en e-mail niet opnieuw hoeft in te vullen.

## De volledige aanmeldingsketen

```
POST /login
  ├─ 密码正确、站点策略 off        → 建会话，完成
  ├─ 需要第二因素
  │    ├─ 有 TOTP        → /2fa/verify（输码）
  │    ├─ 有邮箱         → /2fa/verify（发码）
  │    ├─ 有第三方账号   → 跳提供方确认后回来完成
  │    ├─ 有恢复码       → /2fa/verify（输恢复码）
  │    └─ 一个都没有     → 放行
  └─ 密码错误            → 记一次失败，超阈值要验证码
```

## Valkuilen

- **De site heeft `every_login` aan maar niemand heeft TOTP ingesteld**: het is alsof het uit staat.
- **Het beheer heeft een categorie uitgeschakeld en het account heeft geen andere bruikbare factor**: dan wordt via de bovenstaande degradatie doorgelaten.
- **SMTP ligt eruit en de e-mailcodepad is afgesneden**: gebruikers houden alleen TOTP, herstelcodes of een gekoppeld account van derden over.
- **Herstelcodes worden één keer weergegeven**: heeft de gebruiker ze niet opgeslagen, dan kan hij ze alleen opnieuw genereren, en regenereren vereist aanmelding — een harde vergrendeling.
- **`two_factor_pending_ttl` te kort**: een gebruiker die iets langzamer de code invoert raakt in timeout, wat zich uit als "de code klopte maar je wordt teruggekaatst naar de aanmeldingspagina".

## Checklist

- [ ] Controleer voordat je het sitebeleid inschakelt of SMTP werkt of een gebruiker TOTP heeft ingesteld
- [ ] Ten minste één beheerdersaccount heeft TOTP ingesteld en de herstelcodes opgeslagen
- [ ] De `/2fa/verify`-pagina rendert de QR-code correct
- [ ] Herstelcodes direct na generatie opslaan (worden slechts één keer weergegeven)
- [ ] Het uitschakelen van tweestapsverificatie vereist identiteitsbevestiging
