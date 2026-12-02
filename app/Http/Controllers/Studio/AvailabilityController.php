<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\EvaluatorSchedule;
use App\Models\EvaluatorUnavailability;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('studio.evaluations.availability', [
            'schedules' => $user->evaluatorSchedules()->orderBy('day')->orderBy('start_time')->get()->groupBy('day'),
            'leaves' => $user->evaluatorUnavailabilities()->where('to', '>=', today())->orderBy('from')->get(),
        ]);
    }

    public function storeSlot(Request $request)
    {
        $data = $request->validate([
            'day' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);
        $request->user()->evaluatorSchedules()->create($data);

        return back()->with('success', __('Slot added.'));
    }

    public function destroySlot(Request $request, EvaluatorSchedule $schedule)
    {
        abort_unless($schedule->user_id === $request->user()->id, 403);
        $schedule->delete();

        return back()->with('success', __('Slot removed.'));
    }

    public function storeLeave(Request $request)
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);
        $request->user()->evaluatorUnavailabilities()->create($data);

        return back()->with('success', __('Unavailability added.'));
    }

    public function destroyLeave(Request $request, EvaluatorUnavailability $unavailability)
    {
        abort_unless($unavailability->user_id === $request->user()->id, 403);
        $unavailability->delete();

        return back()->with('success', __('Unavailability removed.'));
    }
}
