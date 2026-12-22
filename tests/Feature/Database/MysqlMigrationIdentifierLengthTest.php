<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Tests\TestCase;

/**
 * Suite berjalan di SQLite, yang tidak membatasi panjang nama index/foreign key. MySQL membatasi 64
 * karakter, dan DDL-nya tidak bisa di-rollback: migration berhenti di tengah dan menahan semua
 * migration setelahnya. Di sini tiap migration di-compile dengan grammar MySQL tanpa dieksekusi.
 */
class MysqlMigrationIdentifierLengthTest extends TestCase
{
    private const MYSQL_MAX_IDENTIFIER_LENGTH = 64;

    public function test_every_migration_uses_identifiers_that_fit_the_mysql_limit(): void
    {
        // Compiler MySQL butuh PDO untuk quoting. PDO SQLite kosong dipakai supaya test tidak butuh
        // server MySQL dan query yang lolos dari pretend() tidak mungkin menyentuh DB asli.
        $pdo = new PDO('sqlite::memory:');
        config(['database.default' => 'mysql']);
        DB::connection('mysql')->setPdo($pdo)->setReadPdo($pdo);

        $identifierCount = 0;
        $tooLong = [];

        foreach (File::glob(database_path('migrations/*.php')) as $path) {
            $migration = require $path;

            foreach (DB::connection('mysql')->pretend(fn () => $migration->up()) as $query) {
                preg_match_all('/`([^`]+)`/', $query['query'], $matches);
                $identifierCount += count($matches[1]);

                foreach ($matches[1] as $identifier) {
                    if (mb_strlen($identifier) > self::MYSQL_MAX_IDENTIFIER_LENGTH) {
                        $tooLong[] = basename($path).': '.$identifier;
                    }
                }
            }
        }

        $this->assertGreaterThan(0, $identifierCount, 'No SQL was compiled, so nothing was checked.');
        $this->assertSame([], array_values(array_unique($tooLong)));
    }
}
