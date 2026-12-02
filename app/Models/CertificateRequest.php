<?php

namespace App\Models;

use App\Enums\CertificateRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CertificateRequest extends Model
{
    protected $fillable = ['user_id', 'course_id', 'batch_id', 'evaluator_id', 'date', 'start_time', 'end_time', 'meeting_link', 'status'];

    protected function casts(): array
    {
        return ['date' => 'date', 'status' => CertificateRequestStatus::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(CertificateEvaluation::class);
    }
}
