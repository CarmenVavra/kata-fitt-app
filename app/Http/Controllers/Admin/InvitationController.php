<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInvitationRequest;
use App\Models\Invitation;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;

class InvitationController extends Controller
{
    public function __construct(private readonly InvitationService $invitations) {}

    public function store(StoreInvitationRequest $request): RedirectResponse
    {
        $invitation = $this->invitations->create(
            $request->user(),
            $request->role(),
            $request->validated('note'),
            (int) $request->validated('days'),
        );

        return redirect()->route('admin.index')
            ->with('invitation_created', $invitation->id)
            ->with('status', "Einladung {$invitation->code} erstellt – jetzt teilen.");
    }

    public function revoke(Invitation $invitation): RedirectResponse
    {
        if ($invitation->isUsable()) {
            $this->invitations->revoke($invitation);
        }

        return redirect()->route('admin.index')->with('status', "Einladung {$invitation->code} wurde widerrufen.");
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        $invitation->delete();

        return redirect()->route('admin.index')->with('status', "Einladung {$invitation->code} wurde entfernt.");
    }
}
