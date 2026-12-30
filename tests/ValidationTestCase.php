<?php

namespace Hboie\DataIOBundle\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Hboie\DataIOBundle\Tests\Entity\TestEntity;
use Hboie\DataIOBundle\Validation\DataFieldValidatorFactory;
use Hboie\DataIOBundle\Validation\DatabaseLookup;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Base class for the bundle tests. The original test suite booted a Symfony
 * kernel of the surrounding application; the services are now constructed
 * directly (standalone validator + mocked entity manager), so the tests run
 * without any kernel, database or configuration.
 */
abstract class ValidationTestCase extends TestCase
{
    protected function createFrameworkValidator(): ValidatorInterface
    {
        return Validation::createValidator();
    }

    protected function createEntityManagerMock(): EntityManagerInterface
    {
        return $this->createMock(EntityManagerInterface::class);
    }

    /**
     * Repository mock emulating a TestEntity table that contains exactly one
     * row with testValue = "mockValue".
     */
    protected function createTestEntityRepositoryMock(): EntityRepository
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('findBy')
            ->willReturnCallback(function (array $criteria) {
                if (($criteria['testValue'] ?? null) == 'mockValue') {
                    return [new TestEntity()];
                }

                return [];
            });

        return $repository;
    }

    protected function createEntityManagerWithTestRepository(): EntityManagerInterface
    {
        $entityManager = $this->createEntityManagerMock();
        $entityManager->method('getRepository')
            ->willReturn($this->createTestEntityRepositoryMock());

        return $entityManager;
    }

    protected function createValidatorFactory(
        ?EntityManagerInterface $entityManager = null,
        ?DatabaseLookup $databaseLookup = null
    ): DataFieldValidatorFactory {
        $entityManager = $entityManager ?? $this->createEntityManagerMock();
        $databaseLookup = $databaseLookup ?? new DatabaseLookup($entityManager);

        return new DataFieldValidatorFactory(
            $this->createFrameworkValidator(),
            $entityManager,
            $databaseLookup
        );
    }
}
