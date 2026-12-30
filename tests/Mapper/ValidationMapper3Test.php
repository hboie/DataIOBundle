<?php

namespace Hboie\DataIOBundle\Tests\Mapper;

use Doctrine\ORM\EntityRepository;
use Hboie\DataIOBundle\Mapper\ValidationMapper;
use Hboie\DataIOBundle\Tests\Entity\TestMappingEntity;
use Hboie\DataIOBundle\Tests\TestableDatabaseLookup;
use Hboie\DataIOBundle\Tests\Validation\DataFieldTestObject;
use Hboie\DataIOBundle\Tests\ValidationTestCase;
use Hboie\DataIOBundle\Validation\DataValidator;
use PHPUnit\Framework\Attributes\Group;

class ValidationMapper3Test extends ValidationTestCase
{
    /**
     * @var DataValidator
     */
    protected $dataValidator;

    /**
     * @var TestableDatabaseLookup
     */
    protected $databaseLookup;

    protected function setUp(): void
    {
        // lookup table entry: testValue <- mockValue (via mockLookup = lookupValue)
        $testMappingObject = new TestMappingEntity();
        $testMappingObject->setLookupField('mockLookup');
        $testMappingObject->setLookupValue('lookupValue');
        $testMappingObject->setTargetField('StringValue');
        $testMappingObject->setTargetValue('mockValue');

        $lookupEntityManager = $this->createEntityManagerMock();
        $lookupEntityManager->method('getRepository')
            ->willReturn($this->createMock(EntityRepository::class));

        $this->databaseLookup = new TestableDatabaseLookup($lookupEntityManager);
        $this->databaseLookup->setLookupResult($testMappingObject);

        $factory = $this->createValidatorFactory(
            $this->createEntityManagerWithTestRepository(),
            $this->databaseLookup
        );

        $this->dataValidator = new DataValidator($factory);
    }

    #[Group('dataio.mapper')]
    public function testLookup()
    {
        $validationMapper = new ValidationMapper($this->dataValidator);

        $validationMapper->loadXmlMapping(__DIR__ . '/../Resources/config/test_doctrine_lookup.mapping.xml');

        $testObject = new DataFieldTestObject();
        $testObject->setStringValue('mockValue');
        $testObject->setDecimalValue('25.07');
        $testObject->setDateValue('2015-01-05');
        $testObject->setMockLookup('lookupValue');

        // test validation
        $valResList = $validationMapper->validateObject($testObject);

        $this->assertTrue($valResList->isValid());
        $this->assertEquals($valResList->getJudge(), DataValidator::VALID);

        // empty value is resolved via the lookup table
        $testObject->setStringValue('');

        $valResList = $validationMapper->validateObject($testObject);

        $this->assertTrue($valResList->isValid());
        $this->assertEquals($valResList->getJudge(), DataValidator::VALID);
        $this->assertEquals($testObject->getStringValue(), 'mockValue');
    }
}
