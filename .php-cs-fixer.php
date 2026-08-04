<?php

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/plugins/project-sync',
        __DIR__ . '/theme/project-theme',
        __DIR__ . '/tests',
    ])
    ->exclude(['dist', 'vendor']);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
        'declare_strict_types' => true,
        'array_syntax' => ['syntax' => 'short'],
        'ordered_imports' => true,
        'no_unused_imports' => true,
        'single_quote' => true,
    ])
    ->setFinder($finder);

