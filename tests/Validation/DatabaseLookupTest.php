<?php

namespace Hboie\DataIOBundle\Tests\Validation;

use Doctrine\ORM\EntityRepository;
use Hboie\DataIOBundle\Tests\Entity\TestMappingEntity;
use Hboie\DataIOBundle\Tests\TestableDatabaseLookup;
use Hboie\DataIOBundle\Tests\ValidationTestCase;
use Hboie\DataIOBundle\Validation\DatabaseLookup;
use PHPUnit\Framework\Attributes\Group;

class DatabaseLookupTest extends ValidationTestCase
{
    private function createLookup(): TestableDatabaseLookup
    {
        $entityManager = $this->createEntityManagerMock();
        $entityManager->method('getRepository')
            ->willReturn($this->createMock(EntityRepository::class));

        $databaseLookup = new TestableDatabaseLookup($entityManager);
        $databaseLookup->setLookupAttributes([
            'lookup-entity' => 'TestMappingEntity',
            'lookup-prefix' => 'lookup',
            'target-prefix' => 'target'
        ]);

        return $databaseLookup;
    }

    #[Group('dataio.validator')]
    public function testLookupReturnsTargetValue()
    {
        $testObject = new TestMappingEntity();

        $result = 'mockTargetValue';

        $testObject->setLookupField('mockLookupField');
        $testObject->setLookupValue('mockLookupValue');
        $testObject->setTargetField('mockTargetField');
        $testObject->setTargetValue($result);

        $databaseLookup = $this->createLookup();
        $databaseLookup->setLookupResult($testObject);

        $this->assertTrue($databaseLookup->isRegistered());
        $this->assertEquals($result, $databaseLookup->lookup('mockTargetField', 'mockLookupField', 'mockLookupValue'));
    }

    #[Group('dataio.validator')]
    public function testLookupWithoutResultRecordsPendingMapping()
    {
        $databaseLookup = $this->createLookup();
        $databaseLookup->setLookupResult(null);

        $this->assertNull($databaseLookup->lookup('mockTargetField', 'mockLookupField', 'mockLookupValue'));

        $mapping = $databaseLookup->getPendingMapping();
        $pending = array_pop($mapping);

        $this->assertEquals($pending['lookupField'], 'mockLookupField');
        $this->assertEquals($pending['lookupValue'], 'mockLookupValue');
        $this->assertEquals($pending['targetField'], 'mockTargetField');
    }

    #[Group('dataio.validator')]
    public function testLookupWithoutRegisteredEntityRecordsPendingMapping()
    {
        $databaseLookup = new DatabaseLookup($this->createEntityManagerMock());
        $databaseLookup->setLookupAttributes([
            'lookup-prefix' => 'lookup',
            'target-prefix' => 'target'
        ]);

        $this->assertFalse($databaseLookup->isRegistered());
        $this->assertNull($databaseLookup->lookup('mockTargetField', 'mockLookupField', 'mockLookupValue'));

        $mapping = $databaseLookup->getPendingMapping();
        $this->assertCount(1, $mapping);
    }
}
