<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Model;

use MageOS\B2BCompany\Api\Data\CompanyInterface;
use MageOS\B2BCompany\Api\FieldVisibilityInterface;

/**
 * The single place that shapes a Company entity into the value the GraphQL
 * Company type expects. Both the read path (Companies) and the write path
 * (SetCompanyCustomAttribute) go through here, so the customer-facing fields are
 * filtered the same way on both — add an admin-tier field to the map and it is
 * stripped from every path at once, rather than one path leaking it.
 *
 * Field values run through FieldVisibility::filterReadable (default-deny by
 * declaration); identity keys are not fields, so they stay out of the filter.
 */
class CompanyValueFormatter
{
    public function __construct(
        private readonly FieldVisibilityInterface $fieldVisibility
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function format(CompanyInterface $company): array
    {
        $attributes = $this->fieldVisibility->filterReadable(
            'company',
            [
                'name' => (string) $company->getName(),
                'email' => $company->getEmail(),
            ],
            FieldVisibilityInterface::AUDIENCE_CUSTOMER
        );

        return [
            'id' => (int) $company->getEntityId(),
            // Carried for the child resolvers; not part of the Company type.
            'model_id' => (int) $company->getEntityId(),
            // The loaded entity, so the custom-attributes resolver can read its
            // extension attributes without a second load. Not a Company field.
            'model' => $company,
        ] + $attributes;
    }
}
