<?php

namespace Hboie\DataIOBundle\Tests\Mapper;

use Hboie\DataIOBundle\Mapper\ValidationMapper;
use Hboie\DataIOBundle\Tests\Validation\DataFieldTestObject;
use Hboie\DataIOBundle\Tests\ValidationTestCase;
use Hboie\DataIOBundle\Validation\DataValidator;
use PHPUnit\Framework\Attributes\Group;

class ValidationMapper2Test extends ValidationTestCase
{
    /**
     * @var DataValidator
     */
    protected $dataValidator;

    protected function setUp(): void
    {
        $factory = $this->createValidatorFactory($this->createEntityManagerWithTestRepository());

        $this->dataValidator = new DataValidator($factory);
    }

    #[Group('dataio.mapper')]
    public function testBasic()
    {
        $validationMapper = new ValidationMapper($this->dataValidator);

        $validationMapper->loadXmlMapping(__DIR__ . '/../Resources/config/test_doctrine.mapping.xml');

        $testObject = new DataFieldTestObject();
        $testObject->setStringValue('Das ist ein Test');
        $testObject->setDecimalValue('25.07');
        $testObject->setDateValue('2015-01-05');

        // test validation

        $valResList = $validationMapper->validateObject($testObject);

        $this->assertFalse($valResList->isValid());
        $this->assertEquals($valResList->getMessage(),
            'ERROR: The value "StringValue" is not contained in field "testValue" in table "TestEntity".');
        $this->assertEquals($valResList->getJudge(), DataValidator::ERROR);

        $testObject->setStringValue('mockValue');

        $valResList = $validationMapper->validateObject($testObject);

        $this->assertTrue($valResList->isValid());

        $testObject->setDateValue('05.01.2015');

        $valResList = $validationMapper->validateObject($testObject);

        $this->assertFalse($valResList->isValid());
        $this->assertEquals($valResList->getMessage(),
            'WARNING: key "DateValue" not valid - no valid time format "Y-m-d"');
        $this->assertEquals($valResList->getJudge(), DataValidator::WARNING);

        $testObject->setStringValue('not valid');

        $valResList = $validationMapper->validateObject($testObject);

        $errMsg = 'WARNING: key "DateValue" not valid - no valid time format "Y-m-d", ';
        $errMsg .= 'ERROR: The value "StringValue" is not contained in field "testValue" in table "TestEntity".';
        $this->assertFalse($valResList->isValid());
        $this->assertEquals($valResList->getMessage(), $errMsg);
        $this->assertEquals($valResList->getJudge(), DataValidator::ERROR);
    }
}
