<?php

namespace Hboie\DataIOBundle\Tests\Mapper;

use Doctrine\ORM\EntityManagerInterface;
use Hboie\DataIOBundle\Mapper\EntityMapper;
use Hboie\DataIOBundle\Tests\Validation\DataFieldTestObject;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

class EntityMapper1Test extends TestCase
{
    #[Group('dataio.mapper')]
    public function testBasic()
    {
        $mockEntityManager = $this->createMock(EntityManagerInterface::class);

        $entityMapper = new EntityMapper($mockEntityManager);

        $entityMapper->loadXmlMapping(__DIR__ . '/../Resources/config/test_basic.mapping.xml');

        // test mapping
        $map = $entityMapper->getMap();

        $this->assertEquals($map['date'], 'DateValue');
        $this->assertEquals($map['decimal'], 'DecimalValue');
        $this->assertEquals($map['string'], 'StringValue');

        $testObject = new DataFieldTestObject();
        $entityMapper->setObject($testObject);

        $this->assertNull($testObject->getStringValue());

        $entityMapper->insertDefaultValues();
        $this->assertEquals($testObject->getStringValue(), 'DefaultValue');
    }

    #[Group('dataio.mapper')]
    public function testMandatoryColumns()
    {
        $mockEntityManager = $this->createMock(EntityManagerInterface::class);

        $entityMapper = new EntityMapper($mockEntityManager);

        $entityMapper->loadXmlMapping(__DIR__ . '/../Resources/config/test_basic.mapping.xml');

        $this->assertEquals(['DateValue'], $entityMapper->getMandatoryFields());
        $this->assertEquals(['date'], $entityMapper->getMandatoryColumns());

        $this->assertTrue($entityMapper->containsMandatoryColumns(['date', 'string']));
        $this->assertFalse($entityMapper->containsMandatoryColumns(['string', 'decimal']));
    }

    #[Group('dataio.mapper')]
    public function testInsertValues()
    {
        $mockEntityManager = $this->createMock(EntityManagerInterface::class);

        $entityMapper = new EntityMapper($mockEntityManager);

        $entityMapper->loadXmlMapping(__DIR__ . '/../Resources/config/test_basic.mapping.xml');

        $testObject = new DataFieldTestObject();
        $entityMapper->setObject($testObject);

        $inserted = $entityMapper->insertValues([
            'string' => 'Hello',
            'decimal' => '25.07',
            'unknown' => 'ignored'
        ]);

        $this->assertTrue($inserted);
        $this->assertEquals($testObject->getStringValue(), 'Hello');
        $this->assertEquals($testObject->getDecimalValue(), '25.07');
    }
}
