<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    protected string $compiledViewPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->compiledViewPath = storage_path('framework/testing/views/'.str_replace('\\', '_', static::class).'/'.bin2hex(random_bytes(8)));

        File::ensureDirectoryExists($this->compiledViewPath);

        config()->set('view.compiled', $this->compiledViewPath);
        $this->app->useStoragePath(storage_path());
        $this->app->instance('path.compiled', $this->compiledViewPath);
    }

    protected function tearDown(): void
    {
        if (isset($this->compiledViewPath) && File::exists($this->compiledViewPath)) {
            File::deleteDirectory($this->compiledViewPath);
        }

        parent::tearDown();
    }
}
