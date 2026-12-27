<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

final class LegalController extends Controller
{
    public const CONSENT_COOKIE_NAME = 'cc_consent';

    public function notice(): Response
    {
        return Inertia::render('Legal/Show', [
            'document' => 'notice',
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('Legal/Show', [
            'document' => 'privacy',
        ]);
    }

    public function cookies(): Response
    {
        return Inertia::render('Legal/Show', [
            'document' => 'cookies',
        ]);
    }
}
