<?php

declare(strict_types=1);

namespace Tests;

use App\Services\Admins;
use App\Services\GroupManagerService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\UsesTemporarySigningKeys;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication {
        createApplication as bootApplication;
    }
    use UsesTemporarySigningKeys;

    public function createApplication()
    {
        $app = $this->bootApplication();
        $this->useTemporarySigningKeys($app);

        return $app;
    }

    /**
     * Each request gets a fresh Admins and GroupManagerService, as it does under
     * PHP-FPM, so their per-request memos can't leak between test requests. Other scoped
     * bindings, such as the temporary signing keys, stay as the test set them.
     *
     * @param  array<mixed>  $parameters
     * @param  array<mixed>  $cookies
     * @param  array<mixed>  $files
     * @param  array<mixed>  $server
     * @return TestResponse<Response>
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetInstance(Admins::class);
        $this->app->forgetInstance(GroupManagerService::class);

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
