<?php

declare(strict_types=1);

use App\Http\Controllers\LegalController;
use Inertia\Testing\AssertableInertia;

it('renders the legal notice page', function (): void {
    $this->get('/legal/aviso-legal')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Legal/Show')
            ->where('document', 'notice'));
});

it('renders the privacy policy page', function (): void {
    $this->get('/legal/privacidad')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Legal/Show')
            ->where('document', 'privacy'));
});

it('renders the cookies policy page', function (): void {
    $this->get('/legal/cookies')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Legal/Show')
            ->where('document', 'cookies'));
});

it('accepts unencrypted cc_consent cookie without errors', function (): void {
    $this->withUnencryptedCookie(LegalController::CONSENT_COOKIE_NAME, 'v1:maps=1')
        ->get('/legal/cookies')
        ->assertOk();
});
