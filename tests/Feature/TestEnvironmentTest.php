<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * يتأكد أن الاختبارات تعمل على قاعدة MySQL منفصلة (nabtati_testing)،
 * وليس على SQLite ولا على قاعدة البيانات الحقيقية.
 */
class TestEnvironmentTest extends TestCase
{
    public function test_tests_run_on_the_separate_mysql_testing_database(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('nabtati_testing', DB::connection()->getDatabaseName());
    }
}
