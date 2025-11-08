<?php

declare(strict_types=1);

namespace Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Tetthys\CollectionPagination\Laravel\CollectionPaginationProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [CollectionPaginationProvider::class];
    }
}
