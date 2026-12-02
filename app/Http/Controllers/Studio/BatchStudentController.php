<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CertificateService;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BatchStudentController extends Controller
{
    public function index(Request $request, Batch $batch)
    {
        $this->authorize('update', $batch);
        $batch->load('courses');

        $students = $batch->students()
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->orderBy('name')->paginate(30)->withQueryString();

        $progress = Enrollment::query()
            ->whereIn('user_id', $students->pluck('id'))->whereIn('course_id', $batch->courses->pluck('id'))
            ->get()->groupBy('user_id')->map(fn ($rows) => $rows->keyBy('course_id'));

        return view('studio.batches.students', [
            'batch' => $batch,
            'students' => $students,
            'progress' => $progress,
            'certified' => Certificate::where('batch_id', $batch->id)->pluck('user_id')->flip(),
        ]);
    }

    /** Add one or many learners by email (comma / newline separated). */
    public function store(Request $request, Batch $batch, EnrollmentService $enrollments)
    {
        $this->authorize('update', $batch);
        $data = $request->validate(['emails' => ['required', 'string', 'max:20000']]);

        $emails = collect(preg_split('/[\s,;]+/', $data['emails']))->map(fn ($e) => strtolower(trim($e)))->filter()->unique();
        $users = User::whereIn('email', $emails)->get();
        $missing = $emails->diff($users->pluck('email')->map(fn ($e) => strtolower($e)));

        $added = 0;
        foreach ($users as $user) {
            try {
                $enrollments->enrollInBatch($user, $batch, force: true);
                $added++;
            } catch (ValidationException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        $message = trans_choice(':count learner added.|:count learners added.', $added);
        if ($missing->isNotEmpty()) {
            $message .= ' '.__('Not found: :emails', ['emails' => $missing->join(', ')]);
        }

        return back()->with($missing->isEmpty() ? 'success' : 'error', $message);
    }

    public function destroy(Batch $batch, User $user, EnrollmentService $enrollments)
    {
        $this->authorize('update', $batch);
        $enrollments->removeFromBatch($user, $batch);

        return back()->with('success', __('Learner removed from batch.'));
    }

    public function issueCertificates(Request $request, Batch $batch, CertificateService $certificates)
    {
        $this->authorize('update', $batch);
        // Only batches that give certificates, and never past a required evaluation.
        abort_unless($batch->certification && ! $batch->evaluation_required, 403, __('This batch does not issue certificates directly.'));
        $data = $request->validate(['users' => ['required', 'array'], 'users.*' => ['integer']]);

        $count = $certificates->bulkIssueForBatch($batch, $data['users'], $request->user());

        return back()->with('success', trans_choice(':count certificate issued.|:count certificates issued.', $count));
    }
}
