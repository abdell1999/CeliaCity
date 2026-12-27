# Guía de contribución

Gracias por interesarte en CeliaCity v2.

## Flujo de trabajo

1. Abre una rama desde `main` (`feat/...`, `fix/...`, `docs/...`).
2. Mantén los cambios enfocados y añade o actualiza tests junto con el código.
3. Antes de abrir el PR, ejecuta la verificación completa:

```bash
# Backend (Pint + PHPStan nivel 8 + Pest + reglas Arch)
make ci

# Frontend (typecheck + Vitest + build)
npm run typecheck
npm test
npm run build
```

## Convenciones técnicas

- **PHP:** `declare(strict_types=1);` obligatorio en todo archivo PHP. Cero `@phpstan-ignore` sin justificación explícita.
- **Arquitectura DDD:** `src/*/Domain` no puede depender de Laravel/Inertia/Infrastructure; `src/*/Application` no puede depender de `Infrastructure`. `tests/Arch/ArchitectureTest.php` lo comprueba automáticamente.
- **Multi-tenancy:** toda entidad de un municipio lleva `tenant_id`, usa `BelongsToTenant`, filtra explícitamente por `TenantId` en su repositorio e incluye test de aislamiento cruzado.
- **Frontend:** TypeScript estricto, estilos basados en tokens semánticos `--cc-*` (compatible con los 3 temas y claro/oscuro) y accesibilidad WCAG 2.2 AA (labels, foco visible, `alt` en imágenes, `<dialog>` nativo).
- **Commits:** formato *Conventional Commits* (`feat(catalog): ...`, `fix(shared): ...`, `docs: ...`).
- **Privacidad:** nunca commitees correos, teléfonos personales ni credenciales reales en seeders o tests; usa dominios `*.example`.
