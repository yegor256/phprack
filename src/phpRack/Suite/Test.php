<?php
/**
 * SPDX-FileCopyrightText: Copyright (c) 2009-2026 Yegor Bugayenko
 * SPDX-License-Identifier: MIT
 *
 * @category phpRack
 * @package Tests
 * @subpackage suites
 */

/**
 * @see phpRack_Test
 */
require_once PHPRACK_PATH . '/Test.php';

/**
 * @see phpRack_Exception
 */
require_once PHPRACK_PATH . '/Exception.php';

/**
 * Parent class of all tests in suite library.
 *
 * @package Tests
 * @subpackage suites
 */
abstract class phpRack_Suite_Test extends phpRack_Test
{
    /**
     * Configuration options
     *
     * @var array
     * @see setConfig()
     */
    protected $_config = array();

    /**
     * Set configuration params
     *
     * @param array List of configuration options
     * @return void
     * @throws phpRack_Exception
     */
    public final function setConfig(array $config = array())
    {
        foreach ($config as $name=>$value) {
            if (!array_key_exists($name, $this->_config)) {
                throw new phpRack_Exception("Option '{$name}' is not allowed for " . get_class($this));
            }
            $this->_config[$name] = $value;
        }

        /**
         * set ajax option with config values, because we need to receive these
         * information back from front end
         */
        $this->setAjaxOptions(
            array(
                'data' => array(
                    'config' => $this->_config
                )
            )
        );
    }

    /**
     * Create new instance of the class, using a relative test label
     *
     * @param $label string ID of the test, its label
     * @param $runner phpRack_Runner Instance of test runner
     * @return phpRack_Suite_Test
     * @throws phpRack_Exception
     */
    public static function factory($label, phpRack_Runner $runner)
    {
        $fileName = self::_resolveFileName($label, PHPRACK_PATH . '/Suite/library');
        // workaround against ZCA static code analysis
        eval('require_once $fileName;');
        // fix for Windows
        $fileName = preg_replace('/\\\\+/', '/', $fileName);
        // extract relative part of path
        $path = substr(
            $fileName,
            strlen(PHPRACK_PATH) + strlen('/Suite/library/'),
            -strlen('.php')
        );
        // convert path to class name
        $className = 'phpRack_Suite_' . preg_replace('/\/+/', '_', $path);
        if (!class_exists($className)) {
            throw new phpRack_Exception("Test class is not defined");
        }
        return new $className($fileName, $runner);
    }

    /**
     * Get tests label.
     * @return string
     */
    public function getLabel()
    {
        return ltrim(substr($this->_fileName, strlen(PHPRACK_PATH . '/Suite/library/')), '/');
    }
}
