<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpleRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads()
    {
        $response = $this->get('/');
        $this->assertContains($response->status(), [200, 302]);
    }

    public function test_about_page_loads()
    {
        $response = $this->get('/about-us');
        $this->assertContains($response->status(), [200, 302]);
    }

    public function test_blog_index_loads()
    {
        $response = $this->get('/blog');
        $this->assertContains($response->status(), [200, 302]);
    }

    public function test_login_page_loads()
    {
        $response = $this->get('/login');
        $this->assertContains($response->status(), [200, 302]);
    }

    public function test_register_page_loads()
    {
        $response = $this->get('/register');
        $this->assertContains($response->status(), [200, 302]);
    }

    public function test_api_security_captcha_config()
    {
        $response = $this->getJson('/api/security/captcha-config');
        $this->assertContains($response->status(), [200, 401, 403]);
    }
}