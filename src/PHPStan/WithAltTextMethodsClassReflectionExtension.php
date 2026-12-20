<?php

declare(strict_types=1);

namespace Core45\FilamentSpatieMediaAlt\PHPStan;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\MethodsClassReflectionExtension;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Teaches PHPStan about the runtime `withAltText()` macro.
 */
final readonly class WithAltTextMethodsClassReflectionExtension implements MethodsClassReflectionExtension
{
    private const METHOD = 'withAltText';

    public function __construct(private ReflectionProvider $reflectionProvider) {}

    public function hasMethod(ClassReflection $classReflection, string $methodName): bool
    {
        return $methodName === self::METHOD
            && $classReflection->is(SpatieMediaLibraryFileUpload::class);
    }

    public function getMethod(ClassReflection $classReflection, string $methodName): MethodReflection
    {
        return $this->reflectionProvider
            ->getClass(WithAltTextSignature::class)
            ->getNativeMethod(self::METHOD);
    }
}
