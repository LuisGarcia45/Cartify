<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_route_redirects_to_login(): void
    {
        $response = $this->get('/register');

        $response
            ->assertRedirect(route('login'));

        $this->followRedirects($response)
            ->assertSee('La creacion de restaurantes se gestiona desde el panel administrativo.', false);
    }
}
