<?php

declare(strict_types=1);

use Linkxtr\FilamentLinks\Tests\TestCase;
use Linkxtr\QrCode\Support\Environment;

pest()
    ->extend(TestCase::class)
    ->afterEach(function (): void {
        Environment::clearMocks();
    })
    ->in(__DIR__);
