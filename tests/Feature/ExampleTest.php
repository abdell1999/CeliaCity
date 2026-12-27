<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('renders the Platform/Home Inertia page', function (): void {
    $this->withoutVite()
        ->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Home', false)
            ->has('tenants')
        );
});
