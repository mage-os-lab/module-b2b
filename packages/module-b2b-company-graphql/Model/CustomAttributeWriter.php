<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BCompanyGraphQl\Model;

use Magento\Framework\App\ResourceConnection;
use MageOS\B2BCompany\Api\Data\CompanyInterface;

/**
 * Writes a single custom-attribute column on the company row, instead of saving
 * the whole entity through the repository. The repository save is a whole-row
 * read-modify-write — it would re-persist every other column from the in-memory
 * entity, so a concurrent change to an unrelated field could be clobbered. A
 * targeted UPDATE touches only the one column.
 *
 * This deliberately bypasses the repository and its plugins (no afterSave
 * events), which is fine for these denormalised columns but is the reason the
 * column allowlist lives here: the writer only ever touches columns it owns, so
 * the caller cannot steer it at an arbitrary identifier even if its own input
 * validation were bypassed.
 */
class CustomAttributeWriter
{
    /**
     * The columns this writer is allowed to touch. The values mirror the
     * columns added in db_schema.xml / exposed via extension_attributes.xml.
     *
     * @var list<string>
     */
    private const COLUMNS = ['po_reference', 'internal_rating'];

    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * @throws \InvalidArgumentException when asked to write a column it does not own
     */
    public function write(int $companyId, string $column, string $value): void
    {
        if (!in_array($column, self::COLUMNS, true)) {
            throw new \InvalidArgumentException(
                sprintf('CustomAttributeWriter cannot write the column "%s".', $column)
            );
        }

        $connection = $this->resourceConnection->getConnection();
        $connection->update(
            $this->resourceConnection->getTableName('company'),
            [$column => $value],
            [CompanyInterface::ENTITY_ID . ' = ?' => $companyId]
        );
    }
}
