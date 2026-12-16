<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

/**
 * Company member lifecycle status values and labels.
 *
 * A membership is never deleted on removal — it is disabled — so every past
 * quote/order that snapshots a member keeps resolving.
 */
class MemberStatus
{
    public const INVITED = 1;
    public const ACTIVE = 2;
    public const DISABLED = 3;

    private const LABELS = [
        self::INVITED => 'Invited',
        self::ACTIVE => 'Active',
        self::DISABLED => 'Disabled',
    ];

    public static function toLabel(int $status): string
    {
        return self::LABELS[$status] ?? 'Unknown';
    }

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return self::LABELS;
    }

    public static function isValid(int $status): bool
    {
        return isset(self::LABELS[$status]);
    }
}
