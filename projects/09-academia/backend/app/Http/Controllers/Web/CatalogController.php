<?php

namespace App\Http\Controllers\Web;

use App\Actions\Registration\SubmitRegistrationRequest;
use App\Enums\CourseStatus;
use App\Enums\GroupStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public course catalog + pre-registration form (spec §5). */
class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $courses = Course::query()->published()
            ->withCount(['groups as open_groups_count' => fn ($q) => $q->where('status', GroupStatus::Open->value)])
            ->with(['groups' => fn ($q) => $q->where('status', GroupStatus::Open->value)->orderBy('start_date')])
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->orderByDesc('open_groups_count')->orderBy('title')->get();

        return view('public.catalog', [
            'courses' => $courses,
            'categories' => Course::query()->published()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'active' => $request->string('category')->toString(),
        ]);
    }

    public function show(Course $course): View
    {
        abort_unless($course->status === CourseStatus::Published, 404);

        return view('public.course', [
            'course' => $course,
            'groups' => $course->groups()->where('status', GroupStatus::Open->value)->with('trainer', 'room')->orderBy('start_date')->get(),
        ]);
    }

    public function register(Request $request, Course $course, SubmitRegistrationRequest $submit): RedirectResponse
    {
        abort_unless($course->status === CourseStatus::Published, 404);
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'regex:'.Phone::ANY_REGEX],
            'city' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:500'],
            'group_id' => ['nullable', 'integer'],
            'website' => ['prohibited'], // honeypot
        ]);
        try {
            $submit->handle($course, $data);
        } catch (BusinessRuleException $e) {
            return back()->withErrors(['course' => $e->getMessage()])->withInput();
        }

        return redirect()->route('catalog.show', $course)->with('status', __('academia.registration.thanks'));
    }
}
