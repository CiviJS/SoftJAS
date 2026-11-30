<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'array']);

        // Las vistas usan @vite/@fonts: en pruebas no exigimos el build de public/build
        $this->withoutVite();
    }
}
