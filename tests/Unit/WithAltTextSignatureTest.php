<?php

declare(strict_types=1);

use Core45\FilamentSpatieMediaAlt\PHPStan\WithAltTextSignature;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

/**
 * @return list<array{name: string, type: string, default: mixed}>
 */
function describeParameters(ReflectionFunctionAbstract $function): array
{
    return array_map(static fn (ReflectionParameter $parameter): array => [
        'name' => $parameter->getName(),
        'type' => (string) $parameter->getType(),
        'default' => $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : 'none',
    ], $function->getParameters());
}

it('declares the same withAltText() parameters for PHPStan as the runtime macro', function (): void {
    /** @var array<string, array<class-string, Closure>> $macros */
    $macros = (new ReflectionProperty(SpatieMediaLibraryFileUpload::class, 'macros'))->getValue();
    $macro = $macros['withAltText'][SpatieMediaLibraryFileUpload::class] ?? null;

    expect($macro)->toBeInstanceOf(Closure::class)
        ->and(describeParameters(new ReflectionMethod(WithAltTextSignature::class, 'withAltText')))
        ->toBe(describeParameters(new ReflectionFunction($macro)));
});
