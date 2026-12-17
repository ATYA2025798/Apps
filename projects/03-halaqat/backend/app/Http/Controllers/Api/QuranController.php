<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Quran\QuranIndex;
use Illuminate\Http\JsonResponse;

class QuranController extends Controller
{
    /**
     * Surahs (number, names, ayah count, page range) and the 604 pages ([first_surah, first_ayah, last_surah, last_ayah, juz]).
     * Source: Tanzil Quran Metadata, CC BY 3.0.
     */
    public function meta(QuranIndex $quran): JsonResponse
    {
        $surahs = [];
        foreach ($quran->surahs() as $n => $s) {
            $surahs[] = ['number' => $n] + $s;
        }
        $pages = [];
        foreach ($quran->pages() as $p) {
            $pages[] = [$p['first_surah'], $p['first_ayah'], $p['last_surah'], $p['last_ayah'], $p['juz']];
        }

        return response()->json([
            'version' => 1,
            'attribution' => 'Tanzil Quran Metadata (tanzil.net) — CC BY 3.0',
            'surahs' => $surahs,
            'pages' => $pages,
        ])->setPublic()->setMaxAge(86400);
    }
}
