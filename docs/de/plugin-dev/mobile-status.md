<h1>Mobiler Status und Bestätigung auf dem Smartphone</h1>

Den Status, den mobile Clients abfragen (etwa Anmeldeanfragen, die auf Bestätigung warten), liefert ein einziger Endpunkt: `GET /api/mobile/status`. Plugins ergänzen ihre eigenen Abschnitte über den `mobile.status`-Hook. Der Kern legt nur die Hülle fest und hängt von keinem Plugin ab.

## Endpunkte

| Endpunkt | Zweck |
| --- | --- |
| `GET /api/mobile/status` | Mobilen Status aggregieren; Plugins liefern Abschnitte |
| `POST /api/mobile/device-token` | Der Server einer App tauscht sein OAuth-Access-Token gegen ein langlebiges Geräte-Token ein |

`/api/mobile/status` akzeptiert zwei Arten der Authentifizierung:

- `Authorization: Bearer <access token>`: ein OAuth-Access-Token oder Geräte-Token mit dem Scope `mobile.status`.
- Browser-Sitzung mit gleicher Origin: wird von einer Bestätigungsseite verwendet und nur geprüft, wenn kein Bearer-Token vorhanden ist.

Der Query-Parameter `access_token` wird nicht akzeptiert. Fehlt das Token, gibt es 401; ein Token ohne `mobile.status` liefert 403 mit `missing_scope: ["mobile.status"]`, damit der Client erneut autorisieren kann. Antworten tragen `Cache-Control: no-store` und werden pro Token/Sitzung ratenbegrenzt; über dem Limit kommt 429 mit `poll_after`.

## Antwort

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` ist in Sekunden angegeben. Der Wert auf oberster Ebene ist der Vorschlag im Leerlauf (Standard 15); ein Abschnitt kann einen kleineren Wert verlangen, wenn er etwas zu melden hat (zum Beispiel 1–2, solange Anfragen ausstehen), und Clients nehmen den kleinsten vorkommenden Wert. Plugins lassen ihren Abschnitt weg, wenn es nichts zu melden gibt; ohne `mobile.status`-Listener enthält die Antwort weiterhin `ok` und ein leeres `sections`. Wirft ein Callback eine Ausnahme, fehlt nur sein eigener Abschnitt. Überschreitet die gesamte Antwort 64 KB, werden Abschnitte von hinten entfernt und `truncated: true` ergänzt.

## Scopes

Die Scope-Tabelle des Kerns enthält `mobile.status` (mittleres Risiko). Plugins registrieren eigene Scopes über `oauth.scopes`; ein Abschnitt, der sensible Daten liest, muss `context.scopes` auf seinen eigenen Scope prüfen und nicht nur auf den Basis-Scope `mobile.status` — sonst würde ein Token, das vor der Installation des Plugins ausgestellt wurde, automatisch die neuen Daten sehen.

## Der mobile.status-Hook

Beim regulären `Hooks::filter` würde eine Ausnahme in einem Callback die ganze Kette abbrechen; die Statusaggregation isoliert jeden Callback. Sie entspricht `Hooks::filterIsolated('mobile.status', [], $context)`:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` enthält `user_id`, `scopes` (die dem Token gewährten Scopes; bei Sitzungs-Authentifizierung alle Scopes), `via` (`token` / `session`), `client_id`, `user_agent` und `ip`. Regeln:

- Nur lesend, ohne Seiteneffekte, JSON-serialisierbar; der Schlüssel des Abschnitts ist der Plugin-Slug.
- Keine Schreiboperationen in den Status-Endpunkt einbauen (Bestätigen/Abbrechen laufen weiter über die eigenen POST-Endpunkte des Plugins).
- Die Statusantwort wird nie zwischen Requests gecacht.

## Geräte-Token

Eine mobile App kann die ID-Site nach der Anmeldung in der Regel nicht direkt aufrufen. Ihr Server kann sein eigenes Access-Token gegen ein langlebigeres Geräte-Token mit bestimmten Scopes eintauschen:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Gibt `token` zurück (wird genauso in `Authorization: Bearer` verwendet), außerdem `token_type`, `expires_in` und `scope`. Wird `scope` weggelassen, gelten alle Scopes des Eltern-Tokens; angeforderte Scopes müssen bereits zum Eltern-Token gehören, fehlende liefern 403 + `missing_scope`. Die Lebensdauer regelt `device_token_ttl` in `config/app.php` (Standard 30 Tage); Geräte-Token liegen in derselben Tabelle wie normale Access-Token und lassen sich genauso widerrufen.

## Polling-Disziplin

- Nur im Vordergrund pollen; stoppen, wenn die Seite ausgeblendet ist oder die App in den Hintergrund geht, und bei der Rückkehr einmal abfragen.
- Im Leerlauf den obersten `poll_after` verwenden (standardmäßig 15 Sekunden). Solange Anfragen ausstehen, den Wert des Abschnitts verwenden (meist 1–2 Sekunden).
- Bei 429 laut `poll_after` / `Retry-After` zurückweichen; bei Fehlern ebenfalls zurückweichen.
- Es gibt kein Push. Ein Smartphone, auf dem weder die Seite noch die App geöffnet ist, erhält nichts; auf der Anmeldeseite des Computers QR-Login oder einen anderen Fallback behalten.

## Referenzimplementierung

Das mitgelieferte Plugin `device-login` ist ein vollständiges Beispiel: Auf dem Computer nimmt `/device-login/start` das Konto entgegen und zeigt einen zweistelligen Code; auf dem Smartphone pollt `/device-login/confirm` oder eine App mit einem Token, das die Scopes `mobile.status` + `device-login` trägt, und bestätigt oder bricht ab über `POST /device-login/approve` / `deny`.
