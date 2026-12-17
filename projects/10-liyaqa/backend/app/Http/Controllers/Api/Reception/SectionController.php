<?php

namespace App\Http\Controllers\Api\Reception;

use App\Http\Controllers\Controller;
use App\Models\Section;
use Illuminate\Http\JsonResponse;

/** GET /reception/sections — sections with weekly hours (local Asia/Gaza) for the offline door rule. */
class SectionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Section::query()->where('is_active', true)->orderBy('id')->get()
            ->map(fn (Section $s) => ['id' => $s->id, 'name' => $s->name, 'kind' => $s->kind->value, 'opening_hours' => $s->hours()->hours,
                'updated_at' => $s->updated_at?->toIso8601String()]),
            'timezone' => 'Asia/Gaza',
        ]);
    }
}
