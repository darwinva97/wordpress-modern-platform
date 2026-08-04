# WordPress Modern Platform

Plataforma WordPress Git First basada en Bedrock-style layout, Composer, Docker, Vite, TailwindCSS y un plugin propio llamado **Project Sync**.

La regla central: la base de datos no es la fuente de verdad. La base de datos es una proyección reconstruible desde `content/` y la configuración versionada del repositorio.

## Inicio rápido

```sh
cp .env.example .env
make install
```

Servicios locales:

- WordPress: `http://localhost:8080`
- Mailpit: `http://localhost:8025`
- MariaDB: `localhost:3306`
- Redis: `localhost:6379`

## Comandos principales

```sh
make export      # WordPress -> content/ -> Git
make import      # content/ -> WordPress
make status      # compara WordPress vivo contra content/
make validate    # valida JSON y referencias
make reset-db    # reinicia DB e importa content/
make release     # genera release/
make package     # genera release.zip
```

WP-CLI:

```sh
wp project export
wp project import
wp project status
wp project validate
wp project flush
```

## Estructura

```txt
config/              Configuración por entorno
content/             Estado editable versionable
docker/              Nginx, PHP-FPM, MariaDB init
plugins/project-sync Plugin Git First
theme/project-theme  Tema Vite + TypeScript + Tailwind
web/                 Document root Bedrock-style
release/             Artefacto generado, no editado manualmente
```

## Release

`make release` instala dependencias sin `require-dev`, compila assets y copia un artefacto autosuficiente a `release/`. Producción no necesita Composer ni Node si se despliega ese artefacto.

`make package` crea `release.zip` para hosting compartido sin SSH. Después de subir y descomprimir, abrir `install.php` en el navegador para configurar la base de datos e importar `content/`.

## Documentación

- [Arquitectura](docs/architecture/overview.md)
- [Decisiones técnicas](docs/architecture/decisions.md)
- [Formato JSON](docs/project-sync/json-format.md)
- [Extensibilidad](docs/project-sync/extending.md)
- [Despliegue](docs/deployment.md)

