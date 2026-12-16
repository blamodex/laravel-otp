<?php

declare(strict_types=1);

namespace Blamodex\Otp\Tests\Unit;

use Blamodex\Otp\Tests\TestCase;
use Illuminate\Support\Facades\Schema;

class MigrationTest extends TestCase
{
    /**
     * MySQL rejects identifiers over 64 characters. SQLite (used by these
     * tests) has no limit, so check the generated names explicitly.
     */
    public function test_index_names_fit_within_mysql_identifier_limit(): void
    {
        $indexes = Schema::getIndexes('one_time_passwords');

        $this->assertNotEmpty($indexes);

        foreach ($indexes as $index) {
            $this->assertLessThanOrEqual(
                64,
                strlen($index['name']),
                "Index name '{$index['name']}' is longer than MySQL's 64-character limit."
            );
        }
    }

    /**
     * The polymorphic columns are still indexed together.
     */
    public function test_polymorphic_columns_are_indexed(): void
    {
        $columns = array_map(
            fn (array $index) => $index['columns'],
            Schema::getIndexes('one_time_passwords')
        );

        $this->assertContains(['one_time_passwordable_type', 'one_time_passwordable_id'], $columns);
    }
}
