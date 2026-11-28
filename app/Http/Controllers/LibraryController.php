<?php

namespace App\Http\Controllers;

use App\Enums\ExerciseCategory;
use App\Http\Resources\ExerciseResource;
use App\Models\Equipment;
use App\Models\Exercise;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(Request $request): View
    {
        $exercises = ExerciseResource::collection(
            Exercise::query()->with('equipment')->orderBy('name')->get()
        )->resolve($request);

        $categories = ExerciseCategory::filterOrder();
        $equipment = Equipment::query()->orderBy('sort_order')->get();

        return view('library.index', compact('exercises', 'categories', 'equipment'));
    }
}
