<?php

declare(strict_types=1);

namespace App\Addressing\Migrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261129065700FoldedAddressNameColumns extends AbstractMigration
{
    /** @var list<string> */
    private const array TABLES = [
        'address_city',
        'address_country',
        'address_province',
    ];

    public function getDescription(): string
    {
        return 'Normalize folded legacy Addressing name columns without modifying migration history or data.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Addressing folded name-column migration supports PostgreSQL only.',
        );

        foreach (self::TABLES as $table) {
            $this->addSql(sprintf(
                <<<'SQL'
DO $$
DECLARE
    matching_count integer;
    existing_name text;
BEGIN
    SELECT count(*), min(column_name)
    INTO matching_count, existing_name
    FROM information_schema.columns
    WHERE table_schema = 'public'
      AND table_name = '%1$s'
      AND column_name IN ('nameEntity', 'nameentity', 'name_entity');

    IF matching_count <> 1 THEN
        RAISE EXCEPTION 'Expected exactly one recognized Addressing name column on %1$s; manual reconciliation is required.';
    END IF;

    IF existing_name <> 'name_entity' THEN
        EXECUTE format('ALTER TABLE %%I.%%I RENAME COLUMN %%I TO %%I',
            'public', '%1$s', existing_name, 'name_entity');
    END IF;
END
$$
SQL,
                $table,
            ));
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException(
            'Canonical Addressing physical column naming is intentionally irreversible.',
        );
    }
}
