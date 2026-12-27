# ADR 004: Auditoría real de `v1-legacy` (2022) y qué cambió en v2 (2026)

- **Estado:** Registro histórico
- **Fecha:** 2026-12-27

El estado original de CeliaCity (493 commits entre noviembre de 2021 y junio de 2022, proyecto de fin de ciclo DAW) se conserva intacto en el tag `v1-legacy` sin reescribir el historial ni la autoría de sus participantes.

Este documento resume los hallazgos concretos encontrados al auditar `v1-legacy` antes de iniciar la modernización.

| Área | Hallazgo en `v1-legacy` | Resolución en `v2` |
|---|---|---|
| **Privacidad / PII** | `/fetch-comments` y `/fetch-comment/{id}` devolvían `User::all()` sin autenticación; `User::$hidden` solo ocultaba `password` y `remember_token`. | Proyecciones explícitas (`CommentAuthor` con `id`, `name`, `avatarPath`). Ninguna ruta pública devuelve emails ni datos privados. Test recursivo en `TenantIsolationHttpTest`. |
| **Registro** | `RegisterController` exigía teléfono, móvil, fecha de nacimiento, dirección y llamaba a `$data['photo']->store()` incluso cuando `photo` no era obligatorio (error 500). | Registro mínimo: `name`, `email` y `password`. |
| **Autorización / IDOR** | `CommentController` excluía `store`, `edit`, `update`, `comentar` y `deletecomment` del middleware `Administrate` sin comprobar autoría. `UserController::store()` guardaba contraseñas en texto plano y `rol` estaba en `$fillable`. | `EnsureTenantRole`, `UpdateOwnComment`/`DeleteComment` con comprobación estricta de propiedad/rol, `is_super_admin` fuera de `$fillable`, hash automático en `User`. |
| **Subida de archivos** | `ResourceController::store()` solo validaba `'images' => 'required'` y movía archivos a `public/uploads/` conservando la extensión del cliente. | `SecureImageUploader` valida tamaño, MIME real (`finfo`) y `getimagesize()`, almacena por UUID bajo `storage/app/public/tenants/{id}/media/` y `ProcessUploadedImageJob` recodifica a WebP eliminando EXIF. |
| **XSS** | `comentarios.js`, `comments.js`, `options.js`, `pointofinterests.js`, `users.js` y `guide.js` inyectaban datos sin escapar con `innerHTML` / `.append()`. | Vue escapa por defecto; los comentarios son texto plano; el HTML enriquecido de @awesomeeditor/ui-vue (Awesome Editor) se filtra en servidor con `Symfony\Component\HtmlSanitizer` y allowlist estricta. |
| **Rutas de mantenimiento** | `/clear-cache`, `/route-cache`, `/config-cache` y `/view-clear` accesibles públicamente sin autenticación. | Eliminadas; cubierto por tests que exigen `404`. |
| **Correo de contacto** | `ContactController::send()` hacía `$message->to($request->email, 'admin@correo.com')` (enviaba el correo al visitante y no devolvía respuesta). | `SendContactMessage` envía en texto plano al `contactEmail` del municipio con `replyTo` del remitente y protección anti-CRLF + `throttle:contact`. |
| **Arranque y configuración** | `AppServiceProvider::boot()` ejecutaba 11 consultas sin guardia (incluso al migrar); IDs mágicos (`Option::find(18)`, `Categorie::find(4)`) y posiciones de array (`options[8]`). | Cero consultas en `AppServiceProvider::boot()`. Ajustes tipados en `tenants.settings` (JSONB + `TenantSettings` VO). |
| **Esquema SQL** | Sin claves foráneas activas ni índices; coordenadas como `string`; `comments.text` `VARCHAR(255)`; `movilephone`/`movilphone`. | PostgreSQL 17 con UUID v7, FKs reales, `UNIQUE (tenant_id, slug)`, `decimal(10,7)`, `CHECK (rating BETWEEN 1 AND 5)` e índices compuestos. |
| **Frontend y peso** | ~106 MB en `public/` (`public/uploads/` versionado con vídeos de 21,9 MB), Tailwind 2.0.2 + 2.2.9, Bootstrap doble, jQuery duplicado, CKEditor 4 EOL, tiles HTTP. | `public/uploads/` eliminado de `v2` y en `.gitignore`. CSS total de producción: `53.22 kB` (`10.64 kB` gzip). Tiles HTTPS configurables, @awesomeeditor/ui-vue (Awesome Editor) y Leaflet 1.9 empaquetados. |
| **Seeders** | `UserSeeder.php` incluía datos personales reales y contraseñas triviales; `OptionsSeeder.php` contenía el *Cantar de mio Cid*. | Cuentas sintéticas `*.example` en `DemoUsersSeeder`; textos y teléfonos revisados en `PurullenaTenantSeeder` y `MacaelTenantSeeder` (solo fijos institucionales `950...` o `null`). |
| **Docker / Tests** | `Dockerfile` copiaba `composer.lock` (que estaba en `.gitignore`); `Makefile` ejecutaba `cd docker && docker-compose ...`; 0 tests reales. | Docker PHP 8.4 + PostgreSQL 17 + Redis + Mailpit funcional, `composer.lock` versionado, Pint + PHPStan nivel 8 + 305 tests Pest + Vitest + GitHub Actions. |

## Limitaciones conocidas actuales (transparencia)

- La extensión GD compilada en la imagen Alpine soporta **JPEG, PNG y WebP**; **AVIF** todavía no está compilado en GD (el validador acepta la extensión solo cuando GD/entorno lo soporte).
- El alta de nuevos municipios se gestiona actualmente mediante seeders/CLI, sin panel público de *self-service* ni facturación.
- El historial `.git` completo sigue pesando lo que pesaba `v1-legacy` porque se decidió **no** reescribir los 493 commits originales para preservar la autoría histórica.
- La suite E2E con Playwright y la auditoría en vivo con Vado quedan listas como siguiente iteración sobre este arranque.
