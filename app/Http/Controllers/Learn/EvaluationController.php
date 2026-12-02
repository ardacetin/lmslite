<?php

namespace App\Http\Controllers\Learn;

use App\Enums\CertificateRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\CertificateRequest;
use App\Models\Course;
use App\Services\EvaluationService;
use Illuminate\Http\Request;

class EvaluationController extends Controller
{
    public function __construct(protected EvaluationService $evaluations) {}

    public function create(Request $request, Course $course)
    {
        abort_unless($this->evaluations->canRequest($request->user(), $course), 403);

        return view('learn.evaluations.create', [
            'course' => $course->load('evaluator'),
            'slots' => $this->evaluations->availableSlots($course->evaluator)->groupBy('date'),
        ]);
    }

    public function store(Request $request, Course $course)
    {
        $data = $request->validate(['slot' => ['required', 'string', 'regex:/^\d{4}-\d{2}-\d{2}\|\d{2}:\d{2}$/']]);
        [$date, $time] = explode('|', $data['slot']);

        $this->evaluations->book($request->user(), $course, $date, $time);

        return redirect()->route('courses.show', $course)->with('success', __('Your evaluation has been scheduled.'));
    }

    public function cancel(Request $request, CertificateRequest $certificateRequest)
    {
        abort_unless($certificateRequest->user_id === $request->user()->id && $certificateRequest->status === CertificateRequestStatus::Upcoming, 403);
        $this->evaluations->cancel($certificateRequest);

        return back()->with('success', __('Evaluation cancelled.'));
    }
}
