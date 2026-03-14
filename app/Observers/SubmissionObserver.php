<?php

namespace App\Observers;

use App\Models\Submission;
use App\Services\AuditLogger;

class SubmissionObserver
{
    public function created(Submission $submission): void
    {
        app(AuditLogger::class)->logModelEvent(
            'submission.created',
            $submission,
            null,
            $submission->getAttributes()
        );
    }
}
