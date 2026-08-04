<?php

declare(strict_types=1);

namespace WordPressPlatform\ProjectSync\Validation;

final class ValidationResult
{
    /**
     * @var list<array{path:string,message:string}>
     */
    private array $errors = [];

    /**
     * @var list<array{path:string,message:string}>
     */
    private array $warnings = [];

    public function addError(string $path, string $message): void
    {
        $this->errors[] = ['path' => $path, 'message' => $message];
    }

    public function addWarning(string $path, string $message): void
    {
        $this->warnings[] = ['path' => $path, 'message' => $message];
    }

    public function merge(self $result): void
    {
        $this->errors = [...$this->errors, ...$result->errors()];
        $this->warnings = [...$this->warnings, ...$result->warnings()];
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return list<array{path:string,message:string}>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return list<array{path:string,message:string}>
     */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * @return array{valid:bool,errors:list<array{path:string,message:string}>,warnings:list<array{path:string,message:string}>}
     */
    public function toArray(): array
    {
        return [
            'valid' => !$this->hasErrors(),
            'errors' => $this->errors,
            'warnings' => $this->warnings,
        ];
    }
}
