# Formato JSON

## Reglas

- Claves ordenadas alfabéticamente.
- UTF-8 legible, pretty print.
- Sin IDs de WordPress como identidad.
- Sin timestamps, GUIDs ni valores aleatorios cuando puedan eliminarse.
- Referencias por slug o ruta relativa.
- Un documento por entidad cuando el diff lo requiera.

## Páginas

`content/pages/home.elementor.json`

```json
{
  "builder": "elementor",
  "content": "",
  "elementor": {
    "data": [],
    "edit_mode": "builder",
    "page_settings": {},
    "version": "3"
  },
  "slug": "home",
  "status": "publish",
  "title": "Home",
  "type": "page"
}
```

## Posts

`content/posts/welcome.json`

```json
{
  "categories": ["platform"],
  "content": "<!-- wp:paragraph --><p>Hello.</p><!-- /wp:paragraph -->",
  "slug": "welcome",
  "status": "publish",
  "tags": ["git-first"],
  "title": "Welcome",
  "type": "post"
}
```

## Media

`content/media/library.json` contiene metadata. Los binarios viven en `content/media/files/`.

## Menús y navegación

`content/menus/main.json` define items. `content/navigation/primary.json` asigna un menú a una ubicación del tema.

## Opciones

Las opciones se dividen por dominio:

- `options/site.json`
- `options/reading.json`
- `options/permalinks.json`
- `options/theme.json`

