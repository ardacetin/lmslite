<?php

namespace App\Http\Controllers\Studio;

use App\Enums\CertificateRequestStatus;
use App\Enums\EvaluationStatus;
use App\Http\Controllers\Controller;
use App\Models\CertificateRequest;
use App\Notifications\LmsNotification;
use App\Services\EvaluationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EvaluationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status', 'upcoming');

        $requests = CertificateRequest::query()->with('user', 'course', 'evaluator', 'evaluation')
            ->when(! $user->isModerator(), fn ($q) => $q->where('evaluator_id', $user->id))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderBy('date', $status === 'upcoming' ? 'asc' : 'desc')->orderBy('start_time')
            ->paginate(25)->withQueryString();

        return view('studio.evaluations.index', compact('requests', 'status'));
    }

    public function show(Request $request, CertificateRequest $certificateRequest)
    {
        $this->authorizeRequest($request, $certificateRequest);
        $certificateRequest->load('user', 'course', 'evaluation', 'evaluator');

        $enrollment = $certificateRequest->user->enrollmentFor($certificateRequest->course);

        return view('studio.evaluations.show', [
            'req' => $certificateRequest,
            'enrollment' => $enrollment,
            'quizScores' => $certificateRequest->user->quizSubmissions()->where('course_id', $certificateRequest->course_id)->with('quiz')->latest()->get(),
        ]);
    }

    public function update(Request $request, CertificateRequest $certificateRequest, EvaluationService $evaluations)
    {
        $this->authorizeRequest($request, $certificateRequest);

        $data = $request->validate([
            'meeting_link' => ['nullable', 'url', 'max:1000'],
            'status' => ['nullable', Rule::enum(EvaluationStatus::class)],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'summary' => ['nullable', 'string', 'max:5000'],
        ]);

        if (array_key_exists('meeting_link', $data) && $data['meeting_link'] !== $certificateRequest->meeting_link) {
            $certificateRequest->update(['meeting_link' => $data['meeting_link']]);
            if ($data['meeting_link']) {
                $certificateRequest->user->notify(new LmsNotification(
                    'Meeting link added for your evaluation of :course',
                    ['course' => $certificateRequest->course->title],
                    route('courses.show', $certificateRequest->course),
                    'ri-vidicon-line',
                ));
            }
        }

        if (! empty($data['status'])) {
            $evaluations->evaluate($certificateRequest, EvaluationStatus::from($data['status']), $data['rating'] ?? null, $data['summary'] ?? null, $request->user());
        }

        return back()->with('success', __('Evaluation saved.'));
    }

    public function cancel(Request $request, CertificateRequest $certificateRequest, EvaluationService $evaluations)
    {
        $this->authorizeRequest($request, $certificateRequest);
        abort_unless($certificateRequest->status === CertificateRequestStatus::Upcoming, 422);
        $evaluations->cancel($certificateRequest);

        $certificateRequest->user->notify(new LmsNotification(
            'Your evaluation for :course was cancelled',
            ['course' => $certificateRequest->course->title],
            route('courses.show', $certificateRequest->course),
            'ri-calendar-close-line',
        ));

        return redirect()->route('studio.evaluations.index')->with('success', __('Evaluation cancelled.'));
    }

    protected function authorizeRequest(Request $request, CertificateRequest $certificateRequest): void
    {
        abort_unless($request->user()->isModerator() || $certificateRequest->evaluator_id === $request->user()->id, 403);
        abort_if($certificateRequest->user_id === $request->user()->id, 403, __('You cannot evaluate yourself.'));
    }
}
