<h1>Familias y tutela</h1>

Diseñado para cuentas de menores: un grupo familiar, varios tutores y las cuentas tuteladas. **Desactivado por defecto**; para usarlo, activa primero `guardians` en `app.features` de `config/installed.php` (o `FEATURE_GUARDIANS=1`).

## Qué añade al activarse

| Capacidad | Descripción |
| --- | --- |
| Determinación de la edad de consentimiento | Determina en el registro si alguien es menor de edad según el país (`config/consent-age.php`) |
| Consentimiento parental | Una cuenta de menor tiene o un correo verificado o la confirmación de un padre o tutor (`consent_at`) |
| Correo del padre/tutor | La dirección de un padre puede recibir los correos de confirmación en nombre del niño |
| Página de familia | `/family`, para gestionar miembros, invitaciones y disolución de relaciones |

La tabla de edades es por país; los países no incluidos usan `default` (16). Los valores son política de producto; la base legal está documentada en `config/consent-age-sources.php`.

## Datos

```
family_groups    家庭组（有 unid）
family_members   成员：谁是谁的监护人、邀请状态、关系是否已解除
```

Una cuenta de menor pertenece a un grupo familiar; un tutor puede estar en varios grupos. **Disolver una relación no es borrar una fila**: se marca el momento, dejando rastro de auditoría.

## Páginas e interfaces

| Ruta | Función |
| --- | --- |
| `/family` | Página de familia: lista de miembros, invitaciones pendientes |
| `POST /family/invite-parent` | Invitar a un padre |
| `POST /family/accept` | Aceptar invitación |
| `POST /family/guardian/add` | Añadir tutor |
| `POST /family/child/create` | Crear cuenta de niño |
| `POST /family/child/profile` | El padre cambia el sexo / la fecha de nacimiento del niño |
| `POST /family/claim`、`/claim/send` | Reclamar (vincular la cuenta del niño a la familia actual) |
| `POST /family/leave` | Salir del grupo familiar |
| `POST /family/release` | Disolver la relación de tutela |
| `POST /family/child/reset`、`/reset/send` | Restablecer la contraseña del niño |
| `GET /family/child/status` | Estado de la cuenta del niño |

## Relación con la compuerta de verificación

La «compuerta de verificación de correo» tras iniciar sesión deja pasar dos casos:

1. `users.email_verified = 1` (el correo propio está verificado);
1. `FamilyHelper::guardianConfirmed($userId)` es verdadero (un padre lo ha confirmado).

Así, una cuenta de niño puede no tener ningún correo y llegar al uso normal por la vía del padre. **Esto también significa que las cuentas confirmadas por un padre pueden saltarse la verificación de correo** —es intencionado; de lo contrario, los menores no podrían usar el servicio.

## Comprobar la tutela en los plugins

No escribas tu propio SQL:

```php
use Nomen\Src\FamilyHelper;

if (FamilyHelper::isGuardianOf($guardianId, $childId)) {
    // 允许监护人看孩子的某些数据
}
```

`FamilyHelper` también tiene `childMembership()`, `guardianConfirmed()` y `createUnclaimedGroup()`.

## Trampas

- **El interruptor de la función solo decide si está activada, no cambia el resultado**: al activarla, la edad de consentimiento se sigue calculando según `consent-age.php` y no se relaja por el hecho de activar la función.
- **Que una cuenta de niño «no tenga correo» es un estado normal**: no des por hecho en los plugins que toda cuenta tiene correo.
- **El correo del padre y la cuenta del padre no son lo mismo**: un padre puede no tener cuenta, solo una dirección de recepción.
- **La disolución de la tutela surte efecto de inmediato**: tras disolverse, la cuenta del niño vuelve al estado de «debe verificar su correo él mismo» y puede ser redirigida a la página de activación.
- **La tabla de edad de consentimiento requiere mantenimiento**: actualízala cuando cambie la ley y reinicia después del cambio (PHP vuelve a leer los archivos de configuración).

## Lista de comprobación

- [ ] `features.guardians` está activado
- [ ] `consent-age.php` contiene las edades de los países objetivo
- [ ] Los padres pueden recibir los correos de invitación (SMTP funciona)
- [ ] Un padre puede confirmar la cuenta del niño, que luego funciona con normalidad
- [ ] El comportamiento tras disolver la tutela es el esperado
