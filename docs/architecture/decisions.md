# Decisiones Técnicas

## ADR 001: Git es la fuente de verdad

La base de datos no se versiona con dumps SQL. Los dumps pueden existir para backup operativo, pero no son el mecanismo principal de reconstrucción.

## ADR 002: Identidad por slug, no por ID

Project Sync usa slugs, nombres de menú, taxonomías y rutas de archivo como identidad estable. Los IDs de WordPress se regeneran en cada base de datos.

## ADR 003: JSON determinista

Todos los documentos se escriben con claves ordenadas, pretty print, Unicode sin escapar y sin timestamps volátiles. Dos exportaciones consecutivas sin cambios deben producir cero diff.

## ADR 004: Builders visuales por adaptadores

Elementor no está acoplado al núcleo. Implementa `BuilderAdapterInterface`. Gutenberg, Bricks u Oxygen deben integrarse como nuevos adaptadores con `exportPost`, `importPost`, `validatePayload` y normalización propia.

## ADR 005: Release como artefacto

El repositorio contiene fuentes. `release/` contiene producción: vendor, core, plugins, tema compilado y `content/`. Producción no necesita Composer ni Node.

## ADR 006: Configuración por entorno

Toda configuración viene de `.env`. Los archivos en `config/environments/` definen defaults por entorno, pero los secretos no se versionan.

