<?php

namespace App\Support;

use App\Enums\HireJobStatus;
use InvalidArgumentException;

final class HireJobStatusTransition
{
    /**
     * @return list<HireJobStatus>
     */
    public static function allowedFrom(HireJobStatus $from): array
    {
        return match ($from) {
            HireJobStatus::Draft => [HireJobStatus::Quoted, HireJobStatus::Cancelled],
            HireJobStatus::Quoted => [HireJobStatus::Confirmed, HireJobStatus::Draft, HireJobStatus::Cancelled],
            HireJobStatus::Confirmed => [HireJobStatus::InProgress, HireJobStatus::Cancelled],
            HireJobStatus::InProgress => [HireJobStatus::Completed, HireJobStatus::Cancelled],
            HireJobStatus::Completed, HireJobStatus::Cancelled => [],
        };
    }

    public static function assertCanTransition(HireJobStatus $from, HireJobStatus $to): void
    {
        if ($from === $to) {
            return;
        }

        $allowed = self::allowedFrom($from);

        foreach ($allowed as $status) {
            if ($status === $to) {
                return;
            }
        }

        throw new InvalidArgumentException(
            "Cannot transition hire job from {$from->value} to {$to->value}.",
        );
    }
}
