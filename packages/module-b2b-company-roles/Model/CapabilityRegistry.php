<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyRoles\Model;

/**
 * The declared vocabulary of capability tokens a role can grant, grouped for
 * presentation. Modules that introduce a capability add it here via di.xml, so
 * there is one place that answers "what capabilities exist" — which both feeds
 * the admin picker and documents the system.
 *
 * The structure is intentionally grouped (group => [token => label]) so a later
 * tree-style picker, like Magento's ACL resource tree, can render it without a
 * storage change; today the admin form flattens it into a multiselect.
 */
class CapabilityRegistry
{
    /**
     * @param array<string, array<string, string>> $capabilities group => [token => label]
     */
    public function __construct(
        private readonly array $capabilities = []
    ) {
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function getGroups(): array
    {
        return $this->capabilities;
    }

    /**
     * Flattened token => group-qualified label, for the multiselect source.
     *
     * @return array<string, string>
     */
    public function getFlat(): array
    {
        $flat = [];
        foreach ($this->capabilities as $group => $tokens) {
            foreach ($tokens as $token => $label) {
                $flat[(string) $token] = $group !== ''
                    ? sprintf('%s — %s', $group, $label)
                    : (string) $label;
            }
        }

        return $flat;
    }

    public function has(string $token): bool
    {
        return array_key_exists($token, $this->getFlat());
    }
}
