<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRolesGraphQl\Model;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use MageOS\B2BCompanyRoles\Model\CapabilityRegistry;

/**
 * Guards the capability tokens a mutation tries to grant: every token must be a
 * declared capability (the same registry the admin picker draws from), so the
 * storefront can never mint an unknown permission. Blanks are dropped and
 * duplicates collapsed, mirroring the admin normalisation.
 */
class ResourceValidator
{
    public function __construct(
        private readonly CapabilityRegistry $registry
    ) {
    }

    /**
     * @param array<int, mixed> $resources
     * @return string[]
     * @throws GraphQlInputException
     */
    public function validate(array $resources): array
    {
        $clean = [];
        foreach ($resources as $token) {
            $token = (string) $token;
            if ($token === '') {
                continue;
            }
            if (!$this->registry->has($token)) {
                throw new GraphQlInputException(__('Unknown capability "%1".', $token));
            }
            $clean[$token] = $token;
        }

        return array_values($clean);
    }
}
