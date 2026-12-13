<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Streak;
use App\Services\ReadingActivityRecorder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StreakController extends Controller
{
    public function show(Request $request)
    {
        $userId = (int) $request->user()->getAuthIdentifier();
        $target = ReadingActivityRecorder::DAILY_TARGET;

        $pagesToday = (int) DB::table('statistik_user')
            ->where('id_user', $userId)
            ->whereDate('date', Carbon::today())
            ->value('page_total');

        $streak = Streak::where('id_user', $userId)->first();
        $last = $streak && $streak->last_read_date ? Carbon::parse($streak->last_read_date) : null;

        $active = false;
        if ($last) {
            $gapDays = (int) abs($last->copy()->startOfDay()->diffInDays(Carbon::today()));
            $active = ($gapDays - 1) < ReadingActivityRecorder::MAX_MISSED_DAYS;
        }

        return response()->json(['success' => true, 'data' => [
            'current_streak' => $streak && $active ? $streak->current_streak : 0,
            'longest_streak' => $streak->longest_streak ?? 0,
            'last_read_date' => $streak->last_read_date ?? null,
            'is_lit_today' => $last ? $last->isToday() : false,
            'pages_today' => $pagesToday,
            'daily_target' => $target,
        ]]);
    }
}