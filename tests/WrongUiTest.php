<?php

namespace PerfWatch\Laravel\Tests;

class WrongUiTest extends TestCase
{
    protected string $ui = 'svelte';

    public function test_a_wrong_setting_doesnt_break_the_rest_of_the_app(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/perfwatch')->assertNotFound();
    }
}
