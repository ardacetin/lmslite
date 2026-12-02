<?php

namespace App\Enums;

enum BadgeTrigger: string
{
    use EnumHelpers;

    case Manual = 'manual';
    case CourseCompleted = 'course_completed';
    case LessonsCompleted = 'lessons_completed';
    case QuizPassed = 'quiz_passed';
    case AssignmentPassed = 'assignment_passed';
    case CertificateIssued = 'certificate_issued';

    public function label(): string
    {
        return match ($this) {
            self::Manual => __('Manual'),
            self::CourseCompleted => __('Course completed'),
            self::LessonsCompleted => __('Lessons completed'),
            self::QuizPassed => __('Quiz passed'),
            self::AssignmentPassed => __('Assignment passed'),
            self::CertificateIssued => __('Certificate issued'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Manual => 'neutral',
            self::CourseCompleted => 'green',
            self::LessonsCompleted => 'blue',
            self::QuizPassed => 'purple',
            self::AssignmentPassed => 'cyan',
            self::CertificateIssued => 'yellow',
        };
    }
}
