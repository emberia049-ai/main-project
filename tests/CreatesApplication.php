<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        if (function_exists('commerce_harness_attach')) {
            commerce_harness_attach($app);
        }

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
