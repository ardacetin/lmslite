<?php

namespace App\Events;

use App\Models\QuizSubmission;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QuizSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(public QuizSubmission $submission) {}
}
