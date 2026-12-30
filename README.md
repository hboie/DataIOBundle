# DataIOBundle

A Symfony bundle for importing tabular data from **Excel or CSV files into
Doctrine entities** – with declarative, XML-based column mapping, type
validation and database lookups – and for **exporting data to Excel files**.

The typical use case: users upload spreadsheets (e.g. master data, measurement
series, financial figures), and the application has to map the columns to
entity fields, validate every value (type, length, precision, date format,
reference data) and report meaningful, per-row error messages before anything
is persisted.

## Requirements

- PHP >= 8.1
- Symfony 6.4 or 7.x
- Doctrine ORM 2.14+ / 3.x
- [phpoffice/phpspreadsheet](https://github.com/PHPOffice/PhpSpreadsheet)
  (installed automatically; requires the PHP `gd` and `zip` extensions)

For older Symfony versions, use the releases up to v1.x of this bundle.

## Installation

```shell
composer require hboie/data-io-bundle
```

If the bundle is not registered automatically by Symfony Flex, add it to
`config/bundles.php`:

```php
return [
    // ...
    Hboie\DataIOBundle\HboieDataIOBundle::class => ['all' => true],
];
```

No configuration is required.

## Services

| Service ID | Class | Purpose |
|---|---|---|
| `dataio.excel_loader` | `Import\ExcelFileLoader` | Read Excel files (sheet by sheet, row by row) |
| `dataio.csv_loader` | `Import\CSVLoader` | Read CSV files (with encoding conversion) |
| `dataio.excel_creator` | `Export\ExcelFileCreator` | Create Excel files and stream them as HTTP response |
| `dataio.data.validator` | `Validation\DataValidator` | Validate values/objects against configured field validators |
| `dataio.validator.factory` | `Validation\DataFieldValidatorFactory` | Create field validators (string, decimal, date, database) |
| `dataio.database.lookup` | `Validation\DatabaseLookup` | Translate unknown values via a lookup table |

All services have autowiring aliases, so they can be type-hinted directly.
The mapper classes (`Mapper\EntityMapper`, `Mapper\ValidationMapper`,
`Mapper\ImportMapper`, `Mapper\LookupMapper`) are lightweight and instantiated
directly where needed.

## The XML mapping file

Import behaviour is described declaratively in an XML mapping file. One
`<field>` element per entity field:

```xml
<mapping>
    <field name="Material">
        <validate type="string" length="25" nullable="false" severity="error"/>
        <column name="Materialnummer"/>
    </field>
    <field name="BookingDate" mandatory="true">
        <validate type="date" nullable="false" severity="warn" dateformat="Y-m-d|d.m.Y"/>
        <column name="Buchungsdatum"/>
    </field>
    <field name="Amount">
        <validate type="decimal" precision="9" scale="2" nullable="true"/>
        <column name="Betrag"/>
        <factor value="0.01"/>
    </field>
    <field name="CostCenter">
        <validate type="database" entity="App\Entity\CostCenter" field="code"
                  nullable="false" severity="error"/>
        <column name="Kostenstelle"/>
        <default value="UNKNOWN"/>
    </field>
</mapping>
```

Supported elements per field:

- **`<column name="..."/>`** – spreadsheet column (matched case-insensitively
  against the header row)
- **`<validate .../>`** – validation rule, see below
- **`<default value="..."/>`** – default value if the column is empty/missing
- **`<factor value="..."/>`** – numeric factor applied on import
- **`mandatory="true"`** (attribute) – column must be present in the file

### Validator types

| Type | Parameters | Checks |
|---|---|---|
| `string` | `length` | maximum length |
| `decimal` | `precision`, `scale` | valid decimal number, total digits / decimal places (incl. a workaround for floating-point representation artifacts) |
| `date` | `dateformat` | date matches one of the given formats (multiple formats separated by `\|`) |
| `database` | `entity`, `field`, `lookup-field` | value exists in the given entity field (reference data check) |

All validators support `nullable` ("false": value must not be blank) and
`severity`, which controls the judge of a failed validation: `info`, `warn`,
`error`, `drop` (drop the dataset) – or, if omitted, plain `NOT_VALID`.

### Database lookup

For `database` validators, unknown values can be translated automatically via
a lookup table (e.g. mapping customer-specific codes to internal keys).
The lookup entity is declared on the `<mapping>` root element:

```xml
<mapping lookup-entity="App\Entity\ImportLookup"
         lookup-prefix="lookup" target-prefix="target">
```

If a value is not found directly, the lookup table is consulted; on success
the value is replaced on the object (and reported in the validation message),
otherwise the validation result is marked `PENDING` and the missing mapping is
collected (`getPendingMapping()`) so the application can offer it to the user
for completion.

## Usage example: importing an Excel file

```php
use Hboie\DataIOBundle\Import\ExcelFileLoader;
use Hboie\DataIOBundle\Mapper\EntityMapper;
use Hboie\DataIOBundle\Mapper\ValidationMapper;
use Hboie\DataIOBundle\Validation\DataValidator;

public function import(
    ExcelFileLoader $loader,
    DataValidator $dataValidator,
    EntityManagerInterface $entityManager
): Response {
    $mappingFile = '/path/to/import.mapping.xml';

    $entityMapper = new EntityMapper($entityManager);
    $entityMapper->loadXmlMapping($mappingFile);

    $validationMapper = new ValidationMapper($dataValidator);
    $validationMapper->loadXmlMapping($mappingFile);

    $loader->openFile($upload->getPathname());
    $sheet = $loader->getCurrentExcelSheetLoader();

    // check that all mandatory columns are present
    if (!$entityMapper->containsMandatoryColumns($sheet->getColNames())) {
        // report missing columns ...
    }

    while ($sheet->valid()) {
        $entity = new ImportLine();
        $entityMapper->setObject($entity);
        $entityMapper->insertValues($sheet->getRow());
        $entityMapper->insertDefaultValues();

        $result = $validationMapper->validateObject($entity);
        if ($result->isValid()) {
            $entityMapper->flush();
        } else {
            // per-row feedback: $sheet->getCurrentRowIndex(), $result->getMessage()
        }

        $sheet->next();
    }
    $loader->closeFile();

    // ...
}
```

The `CSVLoader` implements the same `DataIOLoaderInterface` and can be used
interchangeably (`openFile()` accepts delimiter, enclosure and source encoding;
values are converted to UTF-8).

## Usage example: exporting an Excel file

```php
use Hboie\DataIOBundle\Export\ExcelFileCreator;
use Hboie\DataIOBundle\Export\ExcelSheetWriter;

public function export(ExcelFileCreator $creator): Response
{
    $sheet = new ExcelSheetWriter($creator->addSheet('Report'));

    $sheet->addColumn('Material');
    $sheet->addColumn('Amount');

    foreach ($lines as $line) {
        $sheet->setRow([
            'Material' => $line->getMaterial(),
            'Amount' => $line->getAmount(),
        ]);
    }

    $sheet->closeSheet();   // auto-size columns, bold header

    return $creator->getStreamedResponse('report.xlsx');
}
```

## Tests

The bundle ships with a self-contained PHPUnit test suite (no kernel, no
database and no real files required – Doctrine is mocked):

```shell
composer install
vendor/bin/phpunit
```

Test groups: `dataio.validator`, `dataio.mapper`, `dataio.import`
(e.g. `vendor/bin/phpunit --group dataio.mapper`).

## License

MIT
