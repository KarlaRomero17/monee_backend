# MEMORY.md — Moneé Backend

## Estado actual (resumen)
- Laravel 12 API corriendo en Docker (`monee-api`, `monee-nginx` :8000, `monee-postgres`).
- Migraciones aplicadas hasta `2026_12_21_230020_extend_transactions_for_person_links`.
- Auth usuario (Sanctum) y auth admin (MFA TOTP obligatorio).
- Seed: países, roles/permisos, admin dev (`admin@monee.local` / `ADMIN_SEED_PASSWORD`), categorías.

## Decisiones importantes
- El Salvador primero; país no fuerza moneda.
- Deducciones SV: si `asalariado_formal` en SV se precargan ISSS/AFP/ISR estimado (marcados `[SV_DEFAULT]`); independiente informal no auto-aplica.
- Personas relacionadas: referencias privadas por usuario; no perfiles de acceso.
- Préstamos/reembolsos/aportaciones no se cuentan como ingreso personal por defecto.
- WhatsApp bot: scaffold listo (Meta/Twilio por env), deshabilitado hasta configurar credenciales.

## Pendientes
- Reglas ISR SV oficiales verificadas (tramos) + versionado/fuente.
- Endpoints/UI para abonos de préstamos y vinculación movimientos (conciliación).
- Reporte por persona.
- Hardening: rate limit, tests ownership/IDOR, auditoría más completa.
- Normalizar enum/status y documentación API.
