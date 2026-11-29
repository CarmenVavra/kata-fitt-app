<?php

namespace App\Http\Controllers;

use App\Enums\ExerciseCategory;
use App\Enums\JointArea;
use App\Enums\LoadLevel;
use App\Http\Resources\ExerciseResource;
use App\Models\BodyRegion;
use App\Models\Exercise;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $exercises = ExerciseResource::collection(
            Exercise::query()->visibleTo($user)->with(['equipment', 'bodyRegions'])->orderBy('name')->get()
        )->resolve($request);

        $categories = ExerciseCategory::filterOrder();
        $equipment = $user->devices()->get();
        $regions = BodyRegion::query()->orderBy('sort_order')->get();
        $loads = LoadLevel::cases();
        $joints = JointArea::cases();

        return view('library.index', compact('exercises', 'categories', 'equipment', 'regions', 'loads', 'joints'));
    }
}
