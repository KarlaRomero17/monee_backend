# CLAUDE.md — Moneé Backend

## Qué es
API central de Moneé (Laravel 12 + PostgreSQL + Sanctum + Spatie Permission). Fuente de verdad para mobile y admin.

## Comandos útiles
- Levantar stack: `docker compose up -d --build` (desde raíz del workspace)
- Migraciones: `docker exec monee-api php artisan migrate --force`
- Seed: `docker exec monee-api php artisan db:seed --force`
- Rutas: `docker exec monee-api php artisan route:list --path=api/v1`
- Tests: `docker exec monee-api php artisan test`
- Notificación WhatsApp: `docker exec monee-api php artisan monee:notify "mensaje" --urgent`

## Arquitectura
- `app/Http/Controllers/Api/V1/` controladores por dominio (Auth, Profile, Finance, Payroll, Admin).
- `app/Models/` modelos Eloquent.
- `routes/api.php` rutas API v1.
- `database/migrations/` esquema.
- Auth usuario: Sanctum token (`auth:sanctum`).
- Auth admin: login + MFA TOTP obligatorio + ability `admin:access`.

## Reglas críticas
- No exponer datos financieros privados a endpoints admin.
- Dinero en DECIMAL, nunca float.
- Validar ownership (`user_id`) en toda consulta/mutación.
- No almacenar PAN/CVV/PIN/credenciales bancarias.
- No duplicar contabilidad (transferencias propias, pago tarjeta, reembolsos/préstamos).
- Cálculos históricos no se recalculan; usar snapshots.
- No commitear `.env`, secretos ni tokens.

## Módulos actuales
Auth, perfil/país/onboarding, cuentas, categorías, transacciones, presupuestos, metas/ahorros, tarjetas, reporte mensual, deducciones/nómina base, admin users/roles/auditoría/países, personas relacionadas (base), notificaciones WhatsApp (scaffold).
