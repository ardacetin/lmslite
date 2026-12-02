<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;

class HomeController extends Controller
{
    public function index()
    {
        $featured = Course::published()->with('instructors', 'category')
            ->orderByDesc('featured')->orderByDesc('enrollments_count')->take(6)->get();

        $batches = setting('show_batches')
            ? Batch::published()->where('end_date', '>=', today())->orderBy('start_date')->take(3)->get()
            : collect();

        return view('learn.home', [
            'featured' => $featured,
            'batches' => $batches,
            'stats' => [
                'courses' => Course::published()->count(),
                'learners' => User::count(),
                'certificates' => Certificate::count(),
            ],
        ]);
    }
}
