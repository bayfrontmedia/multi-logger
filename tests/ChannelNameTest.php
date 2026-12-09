<?php

namespace Bayfront\MultiLogger\Tests;

use Bayfront\MultiLogger\ChannelName;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ChannelNameTest extends TestCase
{

    public function testConstantValuesMatchNames(): void
    {

        $constants = (new ReflectionClass(ChannelName::class))->getConstants();

        $this->assertNotEmpty($constants);

        foreach ($constants as $name => $value) {
            $this->assertSame($name, $value);
        }

    }

    public function testConstantsAreSortedAlphabetically(): void
    {

        $names = array_keys((new ReflectionClass(ChannelName::class))->getConstants());

        $sorted = $names;
        sort($sorted);

        $this->assertSame($sorted, $names);

    }

}
