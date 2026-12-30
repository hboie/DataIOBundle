<?php

namespace Hboie\DataIOBundle\Tests\Validation;

use Doctrine\ORM\EntityRepository;
use Hboie\DataIOBundle\Tests\Entity\TestMappingEntity;
use Hboie\DataIOBundle\Tests\TestableDatabaseLookup;
use Hboie\DataIOBundle\Tests\ValidationTestCase;
use Hboie\DataIOBundle\Validation\DataFieldValidator;
use Hboie\DataIOBundle\Validation\DataFieldValidatorFactory;
use Hboie\DataIOBundle\Validation\DataValidator;
use Hboie\DataIOBundle\Validation\ValidationResult;
use PHPUnit\Framework\Attributes\Group;

class DataFieldDatabaseValidatorTest extends ValidationTestCase
{
    private function createFactory(): DataFieldValidatorFactory
    {
        return $this->createValidatorFactory($this->createEntityManagerWithTestRepository());
    }

    /**
     * Factory whose DatabaseLookup is a TestableDatabaseLookup returning a
     * preset result.
     */
    private function createFactoryWithLookup(?object $lookupResult): DataFieldValidatorFactory
    {
        $lookupEntityManager = $this->createEntityManagerMock();
        $lookupEntityManager->method('getRepository')
            ->willReturn($this->createMock(EntityRepository::class));

        $databaseLookup = new TestableDatabaseLookup($lookupEntityManager);
        $databaseLookup->setLookupAttributes([
            'lookup-entity' => 'TestMappingEntity',
            'lookup-prefix' => 'lookup',
            'target-prefix' => 'target'
        ]);
        $databaseLookup->setLookupResult($lookupResult);

        return $this->createValidatorFactory($this->createEntityManagerWithTestRepository(), $databaseLookup);
    }

    #[Group('dataio.validator')]
    public function testNullable()
    {
        $databaseValidator = $this->createFactory()->createDatabaseValidator([
            'nullable' => false,
            'entity' => 'TestEntity',
            'field' => 'testValue'
        ]);

        $testObject = new DataFieldTestObject();

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());

        $testObject->setStringValue('');

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(), 'This value should not be blank.');

        $databaseValidator->setNullable(true);
        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());
    }

    #[Group('dataio.validator')]
    public function testDatabase()
    {
        $databaseValidator = $this->createFactory()->createDatabaseValidator([
            'nullable' => false,
            'entity' => 'TestEntity',
            'field' => 'testValue'
        ]);

        $testObject = new DataFieldTestObject();

        $testObject->setStringValue('100');

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(),
            'This value is not contained in field "testValue" in table "TestEntity".');

        $testObject->setStringValue('mockValue');

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());
    }

    #[Group('dataio.validator')]
    public function testFactory()
    {
        $databaseValidator = $this->createFactory()->createValidator([
            'type' => DataValidator::DATABASE_VAL,
            'nullable' => false,
            'entity' => 'TestEntity',
            'field' => 'testValue'
        ]);

        $testObject = new DataFieldTestObject();

        $testObject->setStringValue('100');

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(),
            'This value is not contained in field "testValue" in table "TestEntity".');

        $testObject->setStringValue('mockValue');

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());
    }

    #[Group('dataio.validator')]
    public function testSeverity()
    {
        $factory = $this->createFactory();

        $databaseValidator = $factory->createDatabaseValidator([
            'nullable' => false,
            'severity' => DataFieldValidator::ERROR
        ]);

        $testObject = new DataFieldTestObject();

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertEquals($errorList->getJudge(), DataFieldValidator::ERROR);
        $this->assertNotEquals($errorList->getJudge(), DataFieldValidator::WARNING);
        $this->assertNotEquals($errorList->getJudge(), DataFieldValidator::INFO);

        $databaseValidator = $factory->createDatabaseValidator([
            'nullable' => false,
            'severity' => DataFieldValidator::WARNING
        ]);

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertNotEquals($errorList->getJudge(), DataFieldValidator::ERROR);
        $this->assertEquals($errorList->getJudge(), DataFieldValidator::WARNING);
        $this->assertNotEquals($errorList->getJudge(), DataFieldValidator::INFO);
    }

    #[Group('dataio.validator')]
    public function testLookup()
    {
        $testMappingObject = new TestMappingEntity();
        $testMappingObject->setLookupField('lookupField');
        $testMappingObject->setLookupValue('lookupValue');
        $testMappingObject->setTargetField('testValue');
        $testMappingObject->setTargetValue('mockValue');

        $databaseValidator = $this->createFactoryWithLookup($testMappingObject)->createValidator([
            'type' => DataValidator::DATABASE_VAL,
            'nullable' => false,
            'entity' => 'TestEntity',
            'field' => 'testValue',
            'lookup-field' => 'mockLookup'
        ]);

        $testObject = new DataFieldTestObject();

        $testObject->setStringValue('mockValue');
        $testObject->setMockLookup('lookupValue');
        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('');

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $msg = 'This value should not be blank, ';
        $msg .= 'replaced by value "mockValue" from field "mockLookup" from lookup-table.';
        $this->assertTrue($errorList->isValid());
        $this->assertEquals($errorList->getMessage(), $msg);
        $this->assertEquals($errorList->getJudge(), ValidationResult::VALID);

        // successful lookup replaces the value on the object
        $this->assertEquals($testObject->getStringValue(), 'mockValue');
    }

    #[Group('dataio.validator')]
    public function testPending()
    {
        $lookupEntityManager = $this->createEntityManagerMock();
        $lookupEntityManager->method('getRepository')
            ->willReturn($this->createMock(EntityRepository::class));

        $databaseLookup = new TestableDatabaseLookup($lookupEntityManager);
        $databaseLookup->setLookupAttributes([
            'lookup-entity' => 'TestMappingEntity',
            'lookup-prefix' => 'lookup',
            'target-prefix' => 'target'
        ]);
        $databaseLookup->setLookupResult(null);

        $factory = $this->createValidatorFactory($this->createEntityManagerWithTestRepository(), $databaseLookup);

        $databaseValidator = $factory->createValidator([
            'type' => DataValidator::DATABASE_VAL,
            'nullable' => false,
            'entity' => 'TestEntity',
            'field' => 'testValue',
            'lookup-field' => 'mockLookup'
        ]);

        $testObject = new DataFieldTestObject();

        $testObject->setStringValue('mockValue');
        $testObject->setMockLookup('lookupValue');

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $this->assertTrue($errorList->isValid());

        $testObject->setStringValue('');

        $errorList = $databaseValidator->validate('stringValue', $testObject);

        $msg = 'This value should not be blank, ';
        $msg .= 'the value "lookupValue" cannot be found in field "mockLookup" in lookup-table.';
        $this->assertFalse($errorList->isValid());
        $this->assertEquals($errorList->getMessage(), $msg);
        $this->assertEquals($errorList->getJudge(), ValidationResult::PENDING);

        $mapping = $databaseLookup->getPendingMapping();
        $pending = array_pop($mapping);

        $this->assertEquals($pending['lookupField'], 'mockLookup');
        $this->assertEquals($pending['lookupValue'], 'lookupValue');
        $this->assertEquals($pending['targetField'], 'stringValue');
    }
}
