<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_the_first_page_opens(): void
    {
        $this->get('/')->assertOk();
    }
}
