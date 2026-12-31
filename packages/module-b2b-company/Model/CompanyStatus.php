<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompany\Model;

/**
 * Company approval status values and labels.
 */
class CompanyStatus
{
    public const PENDING = 1;
    public const APPROVED = 2;
    public const REJECTED = 3;
    public const BLOCKED = 4;
    public const CLOSED = 5;

    private const LABELS = [
        self::PENDING => 'Pending',
        self::APPROVED => 'Approved',
        self::REJECTED => 'Rejected',
        self::BLOCKED => 'Blocked',
        self::CLOSED => 'Closed',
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
