<?php

namespace PerfWatch\Laravel\Tests;

use PerfWatch\Laravel\Facades\PerfWatch;

class NoMiddlewareTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('perfwatch.middleware', []);
        $app['config']->set('perfwatch.path', 'admin/speed');
    }

    public function test_emptying_the_middleware_doesnt_open_the_pages(): void
    {
        PerfWatch::fake();
        $this->get('/admin/speed')->assertForbidden();
        $this->get('/admin/speed/main/1')->assertForbidden();
        $this->get('/perfwatch')->assertNotFound();
        $this->allowed()->get('/admin/speed')->assertOk();
    }
}
