# AGENTS.md — Moneé Backend

## Contexto para agentes
- Stack: Laravel 12, PHP 8.3, PostgreSQL 16, Sanctum, Spatie Permission.
- Repo: `monee_backend` (main default, develop, feature/*).
- API base: `/api/v1`.

## Convenciones
- Controladores delgados; validación en FormRequest/validate; lógica de negocio clara.
- Respuestas JSON `{ data: ... }` o `{ message: ... }`.
- Usar transacciones DB para operaciones financieras multi-tabla.
- Filtrar siempre por `$request->user()->id`.
- Mensajes de error en español, claros y no sensibles.

## Seguridad
- No IDOR: nunca confiar en IDs sin validar ownership.
- Admin separado de finanzas personales.
- MFA obligatorio admin.
- No loguear secretos/PII sensible.
- Rate limiting en endpoints sensibles (pendiente reforzar).

## Antes de terminar
- Correr `php -l` o tests relevantes.
- Ejecutar migraciones en Docker si hay nuevas.
- No tocar `.env` versionado; usar `.env.example`.
- Commits claros; no push a menos que el usuario lo pida.
