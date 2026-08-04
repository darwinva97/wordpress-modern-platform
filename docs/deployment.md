# Despliegue

## Docker

```sh
cp .env.example .env
make install
```

## VPS con Docker

```sh
git clone <repo>
cd <repo>
cp .env.example .env
make install
```

## VPS sin Docker

Requisitos: PHP 8.4, Composer, Node para build, MySQL/MariaDB y WP-CLI.

```sh
composer install
npm ci
npm run build
wp core install --path=web/wp --url="$WP_HOME" --title="$APP_NAME" --admin_user=admin --admin_password=password --admin_email=admin@example.test
wp plugin activate project-sync elementor --path=web/wp
wp project import --path=web/wp
```

## Hosting compartido con SSH

```sh
composer install --no-dev --optimize-autoloader
wp project import --path=web/wp
```

## Hosting compartido sin SSH

1. Generar `release.zip` con `make package`.
2. Subir y descomprimir el ZIP con FTP, cPanel, Plesk o DirectAdmin.
3. Abrir `install.php`.
4. Completar datos de base de datos y administrador.
5. El instalador importa `content/`, regenera Elementor y vacía cachés.
6. Eliminar `install.php`.

## Cloud Run, Kubernetes, ECS, App Platform y contenedores

Usar `release/` como contexto de imagen o montar el repositorio en build. La imagen final debe contener `vendor/`, `web/wp`, `web/app/plugins`, `web/app/themes`, `content/` y assets compilados.

Variables mínimas:

- `WP_ENV`
- `WP_HOME`
- `DB_NAME`
- `DB_USER`
- `DB_PASSWORD`
- `DB_HOST`
- salts de WordPress
- `UPLOADS_DRIVER`

Para R2, S3 o MinIO usar `UPLOADS_DRIVER` distinto de `local` y completar las variables `S3_UPLOADS_*`.

