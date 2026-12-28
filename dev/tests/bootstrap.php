<?php
/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 *
 * Unit-test bootstrap for the B2B monorepo.
 *
 * Magento instantiates `*Factory`, `*Proxy` and extension-attribute classes at
 * runtime through code generation; they do not exist as source files. Outside a
 * compiled Magento install (as in CI, a bare `composer install`) they are
 * missing, so tests that mock them fail with "class does not exist". We register
 * the framework's own unit-test generators as a fallback autoloader — the same
 * mechanism Magento's `dev/tests/unit` suite uses — so those classes are
 * synthesised on demand into a throwaway system temp directory (kept out of
 * the repo so it never clutters the working tree or the IDE's index).
 */
declare(strict_types=1);

use Magento\Framework\Code\Generator\Io;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\TestFramework\Unit\Autoloader\ExtensionAttributesGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\ExtensionAttributesInterfaceGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\FactoryGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\GeneratedClassesAutoloader;
use Magento\Framework\TestFramework\Unit\Autoloader\ProxyGenerator;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$generatedDir = sys_get_temp_dir() . '/mageos-b2b-unit-generated';
$generatorIo = new Io(new File(), $generatedDir);
$generatedClassesAutoloader = new GeneratedClassesAutoloader(
    [
        new ExtensionAttributesGenerator(),
        new ExtensionAttributesInterfaceGenerator(),
        new FactoryGenerator(),
        new ProxyGenerator(),
    ],
    $generatorIo
);

// Append (prepend = false): Composer's autoloader runs first; this only kicks
// in for the generated classes it cannot find.
spl_autoload_register([$generatedClassesAutoloader, 'load'], true, false);
