<?php

namespace App\Http\Controllers\Api;

use App\Enums\GroupStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Public catalog (no auth). */
class CourseController extends Controller
{
    /** GET /api/v1/courses?category=&q=&updated_since= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['updated_since' => ['nullable', 'date'], 'q' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'string', 'max:60']]);

        $courses = Course::query()->published()
            ->with(['groups' => fn ($q) => $q->where('status', GroupStatus::Open->value)->orderBy('start_date')->with('trainer', 'room')])
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('updated_since'), fn ($q) => $q->where('updated_at', '>', $request->date('updated_since')))
            ->orderBy('title')
            ->paginate(min(100, (int) $request->integer('per_page', 50)));

        return CourseResource::collection($courses);
    }

    public function show(Course $course): CourseResource
    {
        abort_unless($course->status->value === 'published', 404);

        return new CourseResource($course->load(['groups' => fn ($q) => $q->where('status', GroupStatus::Open->value)->orderBy('start_date')->with('trainer', 'room')]));
    }
}
