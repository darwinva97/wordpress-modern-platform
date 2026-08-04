<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync;

use WordPressPlatform\ProjectSync\Admin\AdminPage;
use WordPressPlatform\ProjectSync\Builders\ElementorBuilder;
use WordPressPlatform\ProjectSync\CLI\ProjectCommands;
use WordPressPlatform\ProjectSync\Exporters\FormsExporter;
use WordPressPlatform\ProjectSync\Exporters\MediaExporter;
use WordPressPlatform\ProjectSync\Exporters\MenusExporter;
use WordPressPlatform\ProjectSync\Exporters\NavigationExporter;
use WordPressPlatform\ProjectSync\Exporters\OptionsExporter;
use WordPressPlatform\ProjectSync\Exporters\PagesExporter;
use WordPressPlatform\ProjectSync\Exporters\PostsExporter;
use WordPressPlatform\ProjectSync\Exporters\TaxonomiesExporter;
use WordPressPlatform\ProjectSync\Exporters\TemplatesExporter;
use WordPressPlatform\ProjectSync\Exporters\UsersExporter;
use WordPressPlatform\ProjectSync\Exporters\WidgetsExporter;
use WordPressPlatform\ProjectSync\Service\ExporterRegistry;
use WordPressPlatform\ProjectSync\Service\ProjectSync;
use WordPressPlatform\ProjectSync\Support\JsonFile;
use WordPressPlatform\ProjectSync\Support\ProjectPaths;

final class Plugin
{
    private function __construct(private readonly ProjectSync $sync)
    {
    }

    public static function boot(): self
    {
        return new self(self::makeSync());
    }

    public static function makeSync(): ProjectSync
    {
        $paths = ProjectPaths::discover();
        $json = new JsonFile();
        $registry = new ExporterRegistry();
        $elementor = new ElementorBuilder($json);

        $registry->add(new TaxonomiesExporter());
        $registry->add(new MediaExporter());
        $registry->add(new UsersExporter());
        $registry->add(new PagesExporter([$elementor]));
        $registry->add(new PostsExporter());
        $registry->add(new TemplatesExporter([$elementor]));
        $registry->add(new MenusExporter());
        $registry->add(new NavigationExporter());
        $registry->add(new OptionsExporter());
        $registry->add(new WidgetsExporter());
        $registry->add(new FormsExporter());

        return new ProjectSync($paths, $json, $registry);
    }

    public function register(): void
    {
        if (function_exists('add_action')) {
            add_action('admin_menu', fn () => (new AdminPage($this->sync))->register());
        }

        if (defined('WP_CLI') && WP_CLI && class_exists('WP_CLI')) {
            \WP_CLI::add_command('project', new ProjectCommands($this->sync));
        }
    }
}
