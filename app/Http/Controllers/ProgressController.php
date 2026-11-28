<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProgressService;
use App\Support\Belts;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgressController extends Controller
{
    public function index(Request $request, ProgressService $progress): View
    {
        /** @var User $user */
        $user = $request->user();

        $summary = $progress->summary($user);
        $belts = Belts::all();

        return view('progress.index', compact('summary', 'belts'));
    }
}
