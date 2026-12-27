# Política de seguridad

## Reportar una vulnerabilidad

Si encuentras un fallo de seguridad en CeliaCity v2, **no** abras un issue público. Escribe directamente a `contacto@abdell.dev` incluyendo:

- Descripción clara del fallo y el impacto estimado.
- Pasos para reproducirlo o prueba de concepto mínima.
- Rama/commit afectado.

Responderé en cuanto lo revise y coordinaré la corrección antes de publicarla.

## Controles de seguridad implementados en v2

- Contraseñas hasheadas y `is_super_admin` fuera de `$fillable`.
- Aislamiento multi-tenant con `TenantContext` (`scoped`), `TenantScope`, filtrado explícito en repositorios y `UNIQUE (tenant_id, slug)`.
- Subida de imágenes validada por tamaño, MIME real (`finfo`) y `getimagesize()`, almacenadas por UUID fuera de `public/uploads/`, recodificadas a WebP en cola eliminando EXIF.
- Sanitización HTML en servidor (`symfony/html-sanitizer`) para contenido enriquecido y escape automático en Vue para comentarios.
- Cabeceras de seguridad (`CSP` con `script-src 'self'` en producción, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`).
- *Rate limiting* en login, registro, comentarios, contacto y subidas.
- Bloqueo de ejecución PHP bajo `/storage/` en Nginx.

> **Nota:** la rama/tag `v1-legacy` se conserva únicamente como archivo histórico educativo y **no** debe desplegarse en producción (consulta [docs/architecture/004-v1-legacy-audit.md](docs/architecture/004-v1-legacy-audit.md)).
