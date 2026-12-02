<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluatorSchedule extends Model
{
    protected $fillable = ['user_id', 'day', 'start_time', 'end_time'];

    protected function casts(): array
    {
        return ['day' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function dayName(int $day): string
    {
        return [1 => __('Monday'), 2 => __('Tuesday'), 3 => __('Wednesday'), 4 => __('Thursday'), 5 => __('Friday'), 6 => __('Saturday'), 7 => __('Sunday')][$day] ?? '';
    }
}
