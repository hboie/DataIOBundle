<?php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use Hboie\DataIOBundle\Export\ExcelFileCreator;
use Hboie\DataIOBundle\Import\CSVLoader;
use Hboie\DataIOBundle\Import\ExcelFileLoader;
use Hboie\DataIOBundle\Validation\DatabaseLookup;
use Hboie\DataIOBundle\Validation\DataFieldValidatorFactory;
use Hboie\DataIOBundle\Validation\DataValidator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('dataio.excel_loader', ExcelFileLoader::class);
    $services->alias(ExcelFileLoader::class, 'dataio.excel_loader');

    $services->set('dataio.csv_loader', CSVLoader::class);
    $services->alias(CSVLoader::class, 'dataio.csv_loader');

    $services->set('dataio.excel_creator', ExcelFileCreator::class);
    $services->alias(ExcelFileCreator::class, 'dataio.excel_creator');

    $services->set('dataio.database.lookup', DatabaseLookup::class)
        ->args([service('doctrine.orm.entity_manager')]);
    $services->alias(DatabaseLookup::class, 'dataio.database.lookup');

    $services->set('dataio.data.validator', DataValidator::class)
        ->args([service('dataio.validator.factory')]);
    $services->alias(DataValidator::class, 'dataio.data.validator');

    $services->set('dataio.validator.factory', DataFieldValidatorFactory::class)
        ->args([
            service('validator'),
            service('doctrine.orm.entity_manager'),
            service('dataio.database.lookup'),
        ]);
    $services->alias(DataFieldValidatorFactory::class, 'dataio.validator.factory');
};
