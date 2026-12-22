<?php

declare(strict_types=1);

namespace App\Actions\Seizures;

use App\Models\SeizureEvent;

/** UC-USR-07 / FR-15. */
final class AddSeizureNoteAction
{
    public function execute(SeizureEvent $event, string $note): SeizureEvent
    {
        $event->forceFill(['note' => $note])->save();

        return $event;
    }
}
