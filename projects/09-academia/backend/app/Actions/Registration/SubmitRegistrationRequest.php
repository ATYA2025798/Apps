<?php

namespace App\Actions\Registration;

use App\Enums\CourseStatus;
use App\Enums\GroupStatus;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Course;
use App\Models\RegistrationRequest;

/** Public pre-registration from /courses. One open request per person (phone + name) + course: a repeat updates it, a brother or sister on the same phone gets their own. */
class SubmitRegistrationRequest
{
    /** @param array{name:string, phone:string, city?:?string, message?:?string, group_id?:?int} $data */
    public function handle(Course $course, array $data): RegistrationRequest
    {
        if ($course->status !== CourseStatus::Published) {
            throw new BusinessRuleException(__('academia.registration.course_unavailable'), 'course');
        }
        $groupId = $data['group_id'] ?? null;
        if ($groupId && ! $course->groups()->whereKey($groupId)->where('status', GroupStatus::Open->value)->exists()) {
            $groupId = null;
        }

        return RegistrationRequest::query()->updateOrCreate(
            ['course_id' => $course->id, 'phone' => $data['phone'], 'name' => $data['name'], 'status' => RequestStatus::New->value],
            ['city' => $data['city'] ?? null, 'message' => $data['message'] ?? null, 'group_id' => $groupId],
        );
    }
}
