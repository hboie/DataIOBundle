<?php

namespace Hboie\DataIOBundle\Tests\Mapper;

use Hboie\DataIOBundle\Mapper\ValidationMapper;
use Hboie\DataIOBundle\Tests\Validation\DataFieldTestObject;
use Hboie\DataIOBundle\Tests\ValidationTestCase;
use Hboie\DataIOBundle\Validation\DataValidator;
use PHPUnit\Framework\Attributes\Group;

class ValidationMapper1Test extends ValidationTestCase
{
    /**
     * @var DataValidator
     */
    protected $dataValidator;

    protected function setUp(): void
    {
        $this->dataValidator = new DataValidator($this->createValidatorFactory());
    }

    #[Group('dataio.mapper')]
    public function testBasic()
    {
        $validationMapper = new ValidationMapper($this->dataValidator);

        $validationMapper->loadXmlMapping(__DIR__ . '/../Resources/config/test_basic.mapping.xml');

        $testObject = new DataFieldTestObject();
        $testObject->setStringValue('Das ist ein Test');
        $testObject->setDecimalValue('25.07');
        $testObject->setDateValue('2015-01-05');

        // test validation

        $valResList = $validationMapper->validateObject($testObject);

        $this->assertTrue($valResList->isValid());

        $testObject->setStringValue('');

        $valResList = $validationMapper->validateObject($testObject);

        $this->assertFalse($valResList->isValid());
        $this->assertEquals($valResList->getMessage(), 'INFO: The value "StringValue" should not be blank.');
        $this->assertEquals($valResList->getJudge(), DataValidator::INFO);

        $testObject->setStringValue('Das ist ein Test');
        $testObject->setDecimalValue('25.07234');

        $valResList = $validationMapper->validateObject($testObject);

        $this->assertFalse($valResList->isValid());
        $this->assertEquals($valResList->getMessage(), 'The value "DecimalValue" has not the correct scale.');
        $this->assertEquals($valResList->getJudge(), DataValidator::NOT_VALID);

        $testObject->setDecimalValue('25.07');
        $testObject->setDateValue('05.01.2015');

        $valResList = $validationMapper->validateObject($testObject);

        $this->assertFalse($valResList->isValid());
        $this->assertEquals($valResList->getMessage(),
            'WARNING: key "DateValue" not valid - no valid time format "Y-m-d"');
        $this->assertEquals($valResList->getJudge(), DataValidator::WARNING);

        $testObject->setDecimalValue('25.07234');

        $valResList = $validationMapper->validateObject($testObject);

        $errMsg = 'WARNING: key "DateValue" not valid - no valid time format "Y-m-d", ';
        $errMsg .= 'the value "DecimalValue" has not the correct scale.';
        $this->assertFalse($valResList->isValid());
        $this->assertEquals($valResList->getMessage(), $errMsg);
        $this->assertEquals($valResList->getJudge(), DataValidator::NOT_VALID);
    }
}
