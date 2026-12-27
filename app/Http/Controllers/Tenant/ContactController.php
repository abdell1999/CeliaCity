<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use CeliaCity\Contact\Application\SendContactMessage;
use CeliaCity\Contact\Application\SendContactMessageInput;
use CeliaCity\Contact\Domain\ContactMessage;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ContactController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly SendContactMessage $sendContactMessage,
    ) {}

    public function show(): Response
    {
        return Inertia::render('Tenant/Contact');
    }

    public function send(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:'.ContactMessage::MAX_NAME_LENGTH],
            'email' => ['required', 'string', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:'.ContactMessage::MAX_SUBJECT_LENGTH],
            'body' => ['required', 'string', 'max:'.ContactMessage::MAX_BODY_LENGTH],
        ]);

        $name = is_string($validated['name'] ?? null) ? $validated['name'] : '';
        $email = is_string($validated['email'] ?? null) ? $validated['email'] : '';
        $subject = is_string($validated['subject'] ?? null) ? $validated['subject'] : '';
        $body = is_string($validated['body'] ?? null) ? $validated['body'] : '';

        $this->sendContactMessage->execute(
            $tenant,
            new SendContactMessageInput(
                name: $name,
                email: $email,
                subject: $subject,
                body: $body,
            ),
        );

        return redirect()
            ->back()
            ->with('success', 'Mensaje enviado correctamente.');
    }
}
