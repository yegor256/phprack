<?php
/**
 * SPDX-FileCopyrightText: Copyright (c) 2009-2026 Yegor Bugayenko
 * SPDX-License-Identifier: MIT
 */

/**
 * @see AbstractTest
 */
require_once 'src/test/AbstractTest.php';

use PHPUnit\Framework\Attributes\DataProvider;

class phpRack_Package_Qos_LatencyTest extends AbstractTest
{
    /**
     * @var phpRack_Package_Qos
     */
    private $_qos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_qos = $this->_test->assert->qos;
    }

    public function testSingleUrl()
    {
        $result = $this->_qos->latency('http://www.phprack.com');
        $this->assertInstanceOf(phpRack_Package_Qos::class, $result, 'latency did not return self');
    }

    public function testMultiUrl()
    {
        $result = $this->_qos->latency(
            array(
                'scenario' => array(
                    'http://www.phprack.com',
                    'http://www.phprack.com/index.html'
                ),
                'averageMs' => 500, // 500ms average per request
                'peakMs' => 2000, // 2s maximum per request
            )
        );
        $this->assertInstanceOf(phpRack_Package_Qos::class, $result, 'latency did not return self');
    }

    public static function scenarioRepetitionsProvider(): array
    {
        return array(
            'four links twice' => array(array('/one', '/two', '/three', '/four'), 2),
            'four links once' => array(array('/one', '/two', '/three', '/four'), 1),
            'single link twice' => array(array('/one'), 2),
            'default repetitions' => array(array('/one', '/two'), null)
        );
    }

    #[DataProvider('scenarioRepetitionsProvider')]
    public function testRepeatsEntireScenario(array $paths, ?int $repetitions): void
    {
        $process = proc_open(
            array(PHP_BINARY, __DIR__ . '/_files/server.php'),
            array(1 => array('pipe', 'w')),
            $pipes
        );
        try {
            stream_set_timeout($pipes[1], 5);
            $address = trim(fgets($pipes[1]));
            $this->assertNotSame('', $address, 'Local HTTP server did not start');
            $options = array(
                'scenario' => array_map(fn($path) => 'http://' . $address . $path, $paths),
                'averageMs' => 10000,
                'peakMs' => 15000
            );
            if ($repetitions !== null) {
                $options['testsTotal'] = $repetitions;
            }
            $this->_qos->latency($options);
            stream_set_blocking($pipes[1], false);
            $requested = explode("\n", trim(stream_get_contents($pipes[1])));
            $expected = array();
            for ($repeat = 0; $repeat < ($repetitions ?? 5); $repeat++) {
                $expected = array_merge($expected, $paths);
            }
            $this->assertSame($expected, $requested);
            $this->assertTrue($this->_test->assert->getResult()->wasSuccessful());
        } finally {
            fclose($pipes[1]);
            proc_terminate($process);
            proc_close($process);
        }
    }

    /**
     */
    public function testWithoutUrl(): void
    {
        $this->expectException(phpRack_Exception::class);
        $this->_qos->latency(
            array(
                'scenario' => array()
            )
        );
    }

    /**
     */
    public function testWithInvalidUrl(): void
    {
        $this->expectException(phpRack_Exception::class);
        $this->_qos->latency(
            array(
                'scenario' => array('/index.html')
            )
        );
    }

    /**
     */
    public function testWithInvalidOption(): void
    {
        $this->expectException(phpRack_Exception::class);
        $this->_qos->latency(
            array(
                'scenario' => array(
                    'http://www.example.com'
                ),
                'invalidOption' => 500
            )
        );
    }
}
