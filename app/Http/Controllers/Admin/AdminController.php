<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $invitations = Invitation::query()->with('redeemer')->latest('id')->get();
        $users = User::query()->with('invitation')->orderBy('first_name')->orderBy('last_name')->get();
        $me = $request->user();
        $dayOptions = InvitationService::DAY_OPTIONS;
        $newId = $request->session()->get('invitation_created');

        return view('admin.index', compact('invitations', 'users', 'me', 'dayOptions', 'newId'));
    }
}
