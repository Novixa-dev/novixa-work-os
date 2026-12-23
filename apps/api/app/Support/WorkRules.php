<?php

namespace App\Support;

use App\Models\WorkspaceSetting;

/** The team's own rules for estimating and for what the system may update by itself. */
final class WorkRules
{
    private const KEY = 'work_rules';

    public const DEFAULTS = [
        'hours_per_point' => 3,
        'daily_hours' => 6,
        'auto_estimate' => true,
        'auto_sprints' => true,
        'auto_milestones' => true,
    ];

    /** @return array{hours_per_point: int|float, daily_hours: int|float, auto_estimate: bool, auto_sprints: bool, auto_milestones: bool} */
    public static function all(): array
    {
        return array_merge(self::DEFAULTS, (array) WorkspaceSetting::get(self::KEY, []));
    }

    /** @param  array<string, mixed>  $rules */
    public static function save(array $rules): void
    {
        WorkspaceSetting::set(self::KEY, array_intersect_key($rules, self::DEFAULTS));
    }
}
