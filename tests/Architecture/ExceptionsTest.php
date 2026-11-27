<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Exception\CalculatorException;

it('marks every exception it throws, so callers can catch them all at once', function (): void {
    $source = dirname(__DIR__, 2) . '/src/';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));

    $unmarked = [];
    foreach ($files as $file) {
        assert($file instanceof SplFileInfo);
        $class = 'Mezinn\ExpressionCalculator\\' . str_replace(['/', '.php'], ['\\', ''], mb_substr($file->getPathname(), mb_strlen($source)));

        if (class_exists($class) && is_subclass_of($class, Throwable::class) && ! is_subclass_of($class, CalculatorException::class)) {
            $unmarked[] = $class;
        }
    }

    expect($unmarked)->toBe([]);
});
