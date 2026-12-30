<?php

namespace Hboie\DataIOBundle\Tests\Validation;

use Hboie\DataIOBundle\Tests\ValidationTestCase;
use Hboie\DataIOBundle\Validation\DataFieldValidator;
use Hboie\DataIOBundle\Validation\DataFieldValidatorFactory;
use Hboie\DataIOBundle\Validation\DataValidator;
use PHPUnit\Framework\Attributes\Group;

class DataFieldDateValidatorTest extends ValidationTestCase
{
    /**
     * @var DataFieldValidatorFactory
     */
    protected $validatorFactory;

    /**
     * Expected message for an invalid date (format Y-m-d)
     */
    private const INVALID_DATE_MSG = 'key "stringValue" not valid - no valid time format "Y-m-d"';

    protected function setUp(): void
    {
        $this->validatorFactory = $this->createValidatorFactory();
    }

    #[Group('dataio.validator')]
    public function testNullable()
    {
        $dateValidator = $this->validatorFactory->createDateValidator([
            'nullable' => false,
            'dateformat' => 'Y-m-d'
        ]);

        $testObject = new DataFieldTestObject();

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());

        $testObject->setStringValue('2015-01-05');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(), 'This value should not be blank.');

        $dateValidator->setNullable(true);
        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());
    }

    #[Group('dataio.validator')]
    public function testDate()
    {
        $dateValidator = $this->validatorFactory->createDateValidator([
            'dateformat' => 'Y-m-d'
        ]);

        $testObject = new DataFieldTestObject();

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('2015-01-05');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('2034-05-23');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('2034-13-23');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(), self::INVALID_DATE_MSG);

        $testObject->setStringValue('2034-10-35');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(), self::INVALID_DATE_MSG);

        $testObject->setStringValue('23.05.2015');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(), self::INVALID_DATE_MSG);
    }

    #[Group('dataio.validator')]
    public function testMultipleFormats()
    {
        $dateValidator = $this->validatorFactory->createDateValidator([
            'dateformat' => 'Y-m-d|d.m.Y'
        ]);

        $testObject = new DataFieldTestObject();

        $testObject->setStringValue('2015-01-05');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('23.05.2015');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('23/05/2015');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());
    }

    #[Group('dataio.validator')]
    public function testFactory()
    {
        $dateValidator = $this->validatorFactory->createValidator([
            'type' => DataValidator::DATE_VAL,
            'dateformat' => 'Y-m-d'
        ]);

        $testObject = new DataFieldTestObject();

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('2015-01-05');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('2034-13-23');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(), self::INVALID_DATE_MSG);
    }

    #[Group('dataio.validator')]
    public function testSeverity()
    {
        $dateValidator = $this->validatorFactory->createDateValidator([
            'nullable' => false,
            'severity' => DataFieldValidator::ERROR
        ]);

        $testObject = new DataFieldTestObject();

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertEquals($errorList->getJudge(), DataFieldValidator::ERROR);
        $this->assertNotEquals($errorList->getJudge(), DataFieldValidator::WARNING);
        $this->assertNotEquals($errorList->getJudge(), DataFieldValidator::INFO);

        $dateValidator = $this->validatorFactory->createDateValidator([
            'nullable' => false,
            'severity' => DataFieldValidator::WARNING
        ]);

        $testObject->setStringValue('NoDate');

        $errorList = $dateValidator->validate('stringValue', $testObject);

        $this->assertNotEquals($errorList->getJudge(), DataFieldValidator::ERROR);
        $this->assertEquals($errorList->getJudge(), DataFieldValidator::WARNING);
        $this->assertNotEquals($errorList->getJudge(), DataFieldValidator::INFO);
    }
}
