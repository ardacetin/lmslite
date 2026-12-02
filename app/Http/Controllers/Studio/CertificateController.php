<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isModerator() || $request->user()->isEvaluator(), 403);

        $certificates = Certificate::query()->with('user', 'course', 'batch')
            ->when($request->query('q'), fn ($q, $s) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($request->query('course'), fn ($q, $c) => $q->where('course_id', $c))
            ->latest('issue_date')->latest('id')->paginate(25)->withQueryString();

        return view('studio.certificates.index', [
            'certificates' => $certificates,
            'courses' => Course::orderBy('title')->pluck('title', 'id'),
            'batches' => Batch::orderByDesc('start_date')->pluck('title', 'id'),
        ]);
    }

    public function store(Request $request, CertificateService $service)
    {
        // Evaluators issue certificates by passing an evaluation; issuing by hand is for moderators.
        abort_unless($request->user()->isModerator(), 403);

        $data = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'course_id' => ['nullable', 'required_without:batch_id', 'exists:courses,id'],
            'batch_id' => ['nullable', 'exists:batches,id'],
            'expiry_date' => ['nullable', 'date', 'after:today'],
        ], ['email.exists' => __('No user with this email address.')]);

        $certificate = $service->issue(
            User::where('email', $data['email'])->firstOrFail(),
            isset($data['course_id']) ? Course::find($data['course_id']) : null,
            isset($data['batch_id']) ? Batch::find($data['batch_id']) : null,
            null,
            $request->user(),
        );
        if (! empty($data['expiry_date'])) {
            $certificate->update(['expiry_date' => $data['expiry_date']]);
        }

        return back()->with('success', $certificate->wasRecentlyCreated ? __('Certificate issued.') : __('This learner already has this certificate.'));
    }

    public function update(Request $request, Certificate $certificate)
    {
        $this->authorize('update', $certificate);
        $certificate->update($request->validate(['published' => ['required', 'boolean']]));

        return back()->with('success', __('Certificate updated.'));
    }

    public function destroy(Certificate $certificate)
    {
        $this->authorize('delete', $certificate);
        $certificate->delete();

        return back()->with('success', __('Certificate revoked.'));
    }
}
