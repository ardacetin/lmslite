<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CertificateController extends Controller
{
    public function index(Request $request)
    {
        return view('learn.certificates.index', [
            'certificates' => $request->user()->certificates()->with('course', 'batch')->latest('issue_date')->get(),
        ]);
    }

    public function show(Request $request, Certificate $certificate)
    {
        $this->authorize('view', $certificate);
        $certificate->load('user', 'course.instructors', 'batch', 'evaluator');

        return view('learn.certificates.show', ['certificate' => $certificate]);
    }

    public function pdf(Request $request, Certificate $certificate, CertificateService $service)
    {
        $this->authorize('view', $certificate);

        $name = Str::slug($certificate->user->name.' '.$certificate->title()).'.pdf';

        return $service->pdf($certificate)->download($name);
    }
}
