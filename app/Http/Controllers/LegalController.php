<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LegalController extends Controller
{
    public function imprint(): View
    {
        $legal = config('legal');

        return view('legal.imprint', compact('legal'));
    }

    public function privacy(): View
    {
        $legal = config('legal');

        return view('legal.privacy', compact('legal'));
    }
}
