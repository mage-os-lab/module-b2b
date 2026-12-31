<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace MageOS\B2BSales\Test\Unit\Model\Session;

use MageOS\B2BSales\Model\Session\BuyingContextSelection;
use MageOS\B2BSales\Model\Session\SelectionStorageInterface;
use PHPUnit\Framework\TestCase;

class BuyingContextSelectionTest extends TestCase
{
    private BuyingContextSelection $selection;

    protected function setUp(): void
    {
        $this->selection = new BuyingContextSelection($this->inMemoryStorage());
    }

    private function inMemoryStorage(): SelectionStorageInterface
    {
        return new class implements SelectionStorageInterface {
            /** @var array<string, mixed> */
            private array $bag = [];

            public function get(string $key)
            {
                return $this->bag[$key] ?? null;
            }

            public function set(string $key, $value): void
            {
                $this->bag[$key] = $value;
            }

            public function remove(string $key): void
            {
                unset($this->bag[$key]);
            }
        };
    }

    public function testNoSelectionByDefault(): void
    {
        self::assertFalse($this->selection->hasSelection());
        self::assertNull($this->selection->getCompanyId());
        self::assertNull($this->selection->getUnitId());
    }

    public function testItStoresACompanySelection(): void
    {
        $this->selection->setSelection(7, 3);

        self::assertTrue($this->selection->hasSelection());
        self::assertSame(7, $this->selection->getCompanyId());
        self::assertSame(3, $this->selection->getUnitId());
    }

    public function testPersonalIsAChosenSelectionWithNullCompany(): void
    {
        $this->selection->setSelection(null, null);

        self::assertTrue($this->selection->hasSelection(), 'chose personal is still a choice');
        self::assertNull($this->selection->getCompanyId());
    }

    public function testClearResetsToUnchosen(): void
    {
        $this->selection->setSelection(7, 3);
        $this->selection->clear();

        self::assertFalse($this->selection->hasSelection());
        self::assertNull($this->selection->getCompanyId());
        self::assertNull($this->selection->getUnitId());
    }
}
