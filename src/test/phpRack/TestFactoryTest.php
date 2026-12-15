<?php
/**
 * SPDX-FileCopyrightText: Copyright (c) 2009-2026 Yegor Bugayenko
 * SPDX-License-Identifier: MIT
 */

require_once 'src/test/AbstractTest.php';
require_once PHPRACK_PATH . '/Suite/Test.php';

class TestFactoryTest extends AbstractTest
{
    private $_directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_directory = __DIR__ . '/../../../build/factory-' . uniqid();
        mkdir($this->_directory . '/tests', 0777, true);
        mkdir($this->_directory . '/tests-extra');
        file_put_contents(
            $this->_directory . '/tests-extra/ExternalTest.php',
            '<?php throw new RuntimeException("External PHP executed");'
        );
        symlink(
            $this->_directory . '/tests-extra/ExternalTest.php',
            $this->_directory . '/tests/LinkedTest.php'
        );
        $this->_runner = new phpRack_Runner(array('dir' => $this->_directory . '/tests'));
    }

    protected function tearDown(): void
    {
        unlink($this->_directory . '/tests/LinkedTest.php');
        unlink($this->_directory . '/tests-extra/ExternalTest.php');
        rmdir($this->_directory . '/tests');
        rmdir($this->_directory . '/tests-extra');
        rmdir($this->_directory);
        parent::tearDown();
    }

    public function testTraversalCannotIncludeExternalPhp()
    {
        $this->expectException(phpRack_Exception::class);
        phpRack_Test::factory('../tests-extra/ExternalTest.php', $this->_runner);
    }

    public function testSymlinkCannotIncludeExternalPhp()
    {
        $this->expectException(phpRack_Exception::class);
        phpRack_Test::factory('LinkedTest.php', $this->_runner);
    }

    public function testRejectedLabelsDoNotDiscloseTheTestDirectory()
    {
        foreach (array(
            'MissingTest.php',
            $this->_directory . '/tests-extra/ExternalTest.php',
            'https://example.com/RemoteTest.php',
            'php://filter/resource=RemoteTest.php',
            "Bad\0Test.php",
            '..\\tests-extra\\ExternalTest.php'
        ) as $label) {
            try {
                phpRack_Test::factory($label, $this->_runner);
                $this->fail('Invalid label was accepted');
            } catch (phpRack_Exception $exception) {
                $this->assertStringNotContainsString(realpath($this->_directory), $exception->getMessage());
            }
        }
    }

    public function testLibraryTraversalCannotIncludeExternalPhp()
    {
        $label = str_repeat('../', 4) . 'build/' . basename($this->_directory)
            . '/tests-extra/ExternalTest.php';
        $this->expectException(phpRack_Exception::class);
        phpRack_Suite_Test::factory($label, $this->_runner);
    }

    public function testNestedTestsKeepRelativeLabelsAndUrls()
    {
        global $phpRackConfig;
        $runner = new phpRack_Runner($phpRackConfig);
        $test = phpRack_Test::factory('Php/PhpinfoTest.php', $runner);
        $this->assertSame('Php/PhpinfoTest.php', $test->getLabel());
        $this->assertStringNotContainsString($runner->getDir(), $runner->getTestURL($test->getLabel()));
    }
}
