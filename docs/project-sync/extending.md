# Extensibilidad

## Nuevo exportador

Implementar `WordPressPlatform\ProjectSync\Contracts\ExporterInterface`:

```php
interface ExporterInterface
{
    public function name(): string;
    public function export(ProjectPaths $paths, JsonFile $json): array;
    public function import(ProjectPaths $paths, JsonFile $json): array;
    public function validate(ProjectPaths $paths, JsonFile $json): ValidationResult;
}
```

Registrar la clase en `Plugin::makeSync()`.

## Nuevo builder visual

Implementar `BuilderAdapterInterface`:

```php
interface BuilderAdapterInterface
{
    public function name(): string;
    public function canHandlePost(int $postId): bool;
    public function exportPost(int $postId, array $document): array;
    public function importPost(int $postId, array $payload): void;
    public function validatePayload(array $payload): array;
}
```

Ejemplos previstos:

- `ElementorBuilder`
- `GutenbergBuilder`
- `BricksBuilder`
- `OxygenBuilder`

Cada adaptador debe normalizar su estructura para eliminar ruido y preservar diffs pequeños.

## Hooks

Project Sync dispara:

- `project_sync_before_export`
- `project_sync_after_export`
- `project_sync_before_import`
- `project_sync_after_import`

Usarlos para integrar caches, CDNs o validadores externos.

