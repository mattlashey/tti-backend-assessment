<?php

namespace App\Observers;

use App\Models\Instrument;
use App\Services\AuditLogger;

class InstrumentObserver
{
    public function created(Instrument $instrument): void
    {
        app(AuditLogger::class)->logModelEvent(
            'instrument.created',
            $instrument,
            null,
            $instrument->getAttributes()
        );
    }
}
