# Arquitectura

## Fuente de verdad

Git contiene:

- Código de aplicación: tema, plugin, configuración y scripts.
- Dependencias bloqueadas: `composer.lock` y `package-lock.json`.
- Estado editable: archivos JSON en `content/`.
- Infraestructura reproducible: Docker Compose, Nginx, PHP-FPM, MariaDB, Redis y Mailpit.

La base de datos se considera una proyección. Se puede borrar y reconstruir con:

```sh
make reset-db
make import
```

## Capas

`config/` define variables y entornos. `web/wp-config.php` no se edita manualmente; carga `vendor/autoload.php` y `config/application.php`.

`plugins/project-sync` implementa export/import/status/validate/flush. Los exportadores son independientes y se registran en `Plugin::makeSync()`.

`theme/project-theme` es un tema WordPress moderno con Vite, TypeScript, TailwindCSS, HMR en desarrollo y manifest en producción.

`content/` contiene documentos JSON estables y legibles para PRs.

`release/` es el único artefacto desplegable. No se despliega directamente el repositorio de trabajo.

## Flujo Git First

1. Editar contenido en WordPress.
2. Ejecutar `wp project export`.
3. Revisar diff en `content/`.
4. Abrir PR.
5. CI ejecuta validación, build e import/export round-trip.
6. En destino, ejecutar `wp project import` o usar `install.php`.

## Orden de importación

Project Sync importa en este orden:

1. Taxonomías
2. Media
3. Usuarios
4. Páginas
5. Posts
6. Templates
7. Menús
8. Navigation locations
9. Opciones
10. Widgets
11. Forms

Ese orden permite resolver referencias por slug sin depender de IDs de la base de datos.

