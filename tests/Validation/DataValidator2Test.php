<?php

namespace Hboie\DataIOBundle\Tests\Validation;

use Hboie\DataIOBundle\Tests\ValidationTestCase;
use Hboie\DataIOBundle\Validation\DataValidator;
use PHPUnit\Framework\Attributes\Group;

class DataValidator2Test extends ValidationTestCase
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

    #[Group('dataio.validator')]
    public function testNull()
    {
        $this->dataValidator->addValidator('stringValue', [
            'type' => DataValidator::DATABASE_VAL,
            'nullable' => false,
            'entity' => 'TestEntity',
            'field' => 'testValue'
        ]);

        $testObject = new DataFieldTestObject();

        $errorList = $this->dataValidator->validateObject($testObject);

        $this->assertFalse($errorList->isValid());

        $testObject->setStringValue('');

        $errorList = $this->dataValidator->validateObject($testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(), 'The value "stringValue" should not be blank.');
    }

    #[Group('dataio.validator')]
    public function testDatabase()
    {
        $this->dataValidator->addValidator('stringValue', [
            'type' => DataValidator::DATABASE_VAL,
            'nullable' => 'true',
            'entity' => 'TestEntity',
            'field' => 'testValue'
        ]);

        $testObject = new DataFieldTestObject();

        $testObject->setStringValue('100');

        $errorList = $this->dataValidator->validateObject($testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(),
            'The value "stringValue" is not contained in field "testValue" in table "TestEntity".');

        $testObject->setStringValue('mockValue');

        $errorList = $this->dataValidator->validateObject($testObject);

        $this->assertTrue($errorList->isValid());
    }
}
