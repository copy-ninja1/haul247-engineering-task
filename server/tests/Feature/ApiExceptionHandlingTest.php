<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Shipment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiExceptionHandlingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/__test/db-error', function (): never {
            throw new QueryException(
                'mysql',
                'select * from users where id = ?',
                [],
                new \PDOException('SQLSTATE[42S02]: Base table or view not found'),
            );
        });

        Route::get('/api/__test/missing-model', function (): never {
            throw (new ModelNotFoundException)->setModel(Shipment::class);
        });
    }

    #[Test]
    public function it_hides_database_errors_from_api_clients(): void
    {
        $response = $this->getJson('/api/__test/db-error');

        $response
            ->assertStatus(500)
            ->assertJsonPath('message', 'Something went wrong on our end. Please try again later.')
            ->assertJsonMissing(['SQLSTATE', 'Base table']);
    }

    #[Test]
    public function it_returns_friendly_not_found_for_missing_models(): void
    {
        $response = $this->getJson('/api/__test/missing-model');

        $response
            ->assertStatus(404)
            ->assertJsonPath('message', 'The requested resource was not found.');
    }
}
