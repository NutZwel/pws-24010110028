<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Tugas3Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function tokenFor(string $email): string
    {
        return auth('api')->login(User::where('email', $email)->firstOrFail());
    }

    public function test_user_model_is_operator_and_role_fillable_protection(): void
    {
        $operator = new User(['name' => 'Op', 'email' => 'op@example.com', 'role' => 'operator']);
        $this->assertNull($operator->role); // role is not fillable

        $operator->role = 'operator';
        $this->assertTrue($operator->isOperator());
        $this->assertFalse($operator->isAdmin());

        $admin = new User(['name' => 'Adm', 'email' => 'adm@example.com']);
        $admin->role = 'admin';
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isOperator());

        $user = new User(['name' => 'Usr', 'email' => 'usr@example.com']);
        $user->role = 'user';
        $this->assertFalse($user->isAdmin());
        $this->assertFalse($user->isOperator());
    }

    public function test_user_seeder_creates_the_three_required_accounts(): void
    {
        $this->assertDatabaseHas('users', ['email' => 'admin@example.com', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'operator@example.com', 'role' => 'operator']);
        $this->assertDatabaseHas('users', ['email' => 'user@example.com', 'role' => 'user']);

        $this->assertNotFalse(auth('api')->attempt(['email' => 'admin@example.com', 'password' => 'admin123']));
        $this->assertNotFalse(auth('api')->attempt(['email' => 'operator@example.com', 'password' => 'operator123']));
        $this->assertNotFalse(auth('api')->attempt(['email' => 'user@example.com', 'password' => 'user123']));
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        $endpoints = [
            ['GET', '/api/provinces'],
            ['POST', '/api/provinces'],
            ['GET', '/api/provinces/1'],
            ['PUT', '/api/provinces/1'],
            ['DELETE', '/api/provinces/1'],
            ['GET', '/api/provinces/1/cities'],
            ['GET', '/api/cities'],
            ['POST', '/api/cities'],
            ['GET', '/api/cities/1'],
            ['PUT', '/api/cities/1'],
            ['DELETE', '/api/cities/1'],
            ['POST', '/api/cities/1/restore'],
            ['GET', '/api/cities/1/districts'],
            ['GET', '/api/districts'],
            ['POST', '/api/districts'],
            ['GET', '/api/districts/1'],
            ['PUT', '/api/districts/1'],
            ['DELETE', '/api/districts/1'],
            ['POST', '/api/districts/1/restore'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            // Without token
            $this->json($method, $uri)
                ->assertStatus(401)
                ->assertExactJson(['message' => 'Unauthenticated.']);

            // With broken token
            $this->withToken('broken.jwt.token')
                ->json($method, $uri)
                ->assertStatus(401)
                ->assertExactJson(['message' => 'Unauthenticated.']);
        }
    }

    public function test_user_role_can_read_but_cannot_write(): void
    {
        $token = $this->tokenFor('user@example.com');

        // Read: allowed (200)
        $this->withToken($token)->getJson('/api/provinces')->assertStatus(200);
        $this->withToken($token)->getJson('/api/provinces/1/cities')->assertStatus(200);
        $this->withToken($token)->getJson('/api/cities')->assertStatus(200);
        $this->withToken($token)->getJson('/api/cities/1')->assertStatus(200);
        $this->withToken($token)->getJson('/api/cities/1/districts')->assertStatus(200);
        $this->withToken($token)->getJson('/api/districts')->assertStatus(200);
        $this->withToken($token)->getJson('/api/districts/1')->assertStatus(200);

        // Write provinces: 403
        $this->withToken($token)->postJson('/api/provinces', ['code' => 'TEST', 'name' => 'Test Prov'])
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        $city = City::first();
        // Write cities: 403
        $this->withToken($token)->postJson('/api/cities', ['province_id' => 1, 'code' => '99.01', 'name' => 'Kota User'])
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);
        $this->withToken($token)->putJson("/api/cities/{$city->id}", ['province_id' => 1, 'code' => '99.01', 'name' => 'Kota User'])
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);
        $this->withToken($token)->deleteJson("/api/cities/{$city->id}")
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        $district = District::first();
        // Write districts: 403
        $this->withToken($token)->postJson('/api/districts', ['city_id' => 1, 'code' => '99.01.01', 'name' => 'Kec User'])
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);
        $this->withToken($token)->putJson("/api/districts/{$district->id}", ['city_id' => 1, 'code' => '99.01.01', 'name' => 'Kec User'])
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);
        $this->withToken($token)->deleteJson("/api/districts/{$district->id}")
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        // Restore: 403
        $this->withToken($token)->postJson("/api/cities/{$city->id}/restore")
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);
        $this->withToken($token)->postJson("/api/districts/{$district->id}/restore")
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        $this->assertDatabaseMissing('cities', ['code' => '99.01']);
        $this->assertDatabaseMissing('districts', ['code' => '99.01.01']);
    }

    public function test_operator_role_can_manage_regions_but_not_provinces_or_restore(): void
    {
        $token = $this->tokenFor('operator@example.com');
        $province = Province::first();

        // Operator cannot manage provinces (403)
        $this->withToken($token)->postJson('/api/provinces', ['code' => 'OP', 'name' => 'Prov Op'])
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);
        $this->withToken($token)->putJson("/api/provinces/{$province->id}", ['code' => 'OP', 'name' => 'Prov Op'])
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);
        $this->withToken($token)->deleteJson("/api/provinces/{$province->id}")
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        // Operator CAN create, update, delete city
        $createCityRes = $this->withToken($token)->postJson('/api/cities', [
            'province_id' => $province->id,
            'code' => '75.90',
            'name' => 'Kota Operator',
        ])->assertStatus(201);
        $cityId = $createCityRes->json('data.id');

        $this->withToken($token)->putJson("/api/cities/{$cityId}", [
            'province_id' => $province->id,
            'code' => '75.90',
            'name' => 'Kota Operator Edit',
        ])->assertStatus(200);

        // Operator CAN create, update, delete district
        $createDistRes = $this->withToken($token)->postJson('/api/districts', [
            'city_id' => $cityId,
            'code' => '75.90.01',
            'name' => 'Kecamatan Operator',
        ])->assertStatus(201);
        $distId = $createDistRes->json('data.id');

        $this->withToken($token)->putJson("/api/districts/{$distId}", [
            'city_id' => $cityId,
            'code' => '75.90.01',
            'name' => 'Kecamatan Operator Edit',
        ])->assertStatus(200);

        // Delete district first, then city
        $this->withToken($token)->deleteJson("/api/districts/{$distId}")->assertStatus(204);
        $this->assertSoftDeleted('districts', ['id' => $distId]);

        $this->withToken($token)->deleteJson("/api/cities/{$cityId}")->assertStatus(204);
        $this->assertSoftDeleted('cities', ['id' => $cityId]);

        // Operator CANNOT restore city (403)
        $this->withToken($token)->postJson("/api/cities/{$cityId}/restore")
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);

        // Operator CANNOT restore district (403)
        $this->withToken($token)->postJson("/api/districts/{$distId}/restore")
            ->assertStatus(403)
            ->assertExactJson(['message' => 'This action is unauthorized.']);
    }

    public function test_admin_restore_city_and_district_lifecycle(): void
    {
        $token = $this->tokenFor('admin@example.com');
        $province = Province::first();

        // 1. Create and delete city & district
        $cityRes = $this->withToken($token)->postJson('/api/cities', [
            'province_id' => $province->id,
            'code' => '75.91',
            'name' => 'Kota Uji Restore',
        ])->assertStatus(201);
        $cityId = $cityRes->json('data.id');

        $distRes = $this->withToken($token)->postJson('/api/districts', [
            'city_id' => $cityId,
            'code' => '75.91.01',
            'name' => 'Kecamatan Uji Restore',
        ])->assertStatus(201);
        $distId = $distRes->json('data.id');

        $this->withToken($token)->deleteJson("/api/districts/{$distId}")->assertStatus(204);
        $this->withToken($token)->deleteJson("/api/cities/{$cityId}")->assertStatus(204);

        // 2. Admin restore city: 200
        $this->withToken($token)->postJson("/api/cities/{$cityId}/restore")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $cityId)
            ->assertJsonPath('data.code', '75.91');
        $this->assertNull(City::find($cityId)->deleted_at);

        // 3. Repeat restore: 404
        $this->withToken($token)->postJson("/api/cities/{$cityId}/restore")
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data not found.']);

        // 4. Restore missing city: 404
        $this->withToken($token)->postJson('/api/cities/999999/restore')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data not found.']);

        // 5. Admin restore district: 200
        $this->withToken($token)->postJson("/api/districts/{$distId}/restore")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $distId)
            ->assertJsonPath('data.code', '75.91.01');
        $this->assertNull(District::find($distId)->deleted_at);

        // 6. Repeat restore: 404
        $this->withToken($token)->postJson("/api/districts/{$distId}/restore")
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data not found.']);

        // 7. Restore missing district: 404
        $this->withToken($token)->postJson('/api/districts/999999/restore')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data not found.']);
    }

    public function test_rejects_city_restore_when_province_is_deleted(): void
    {
        $token = $this->tokenFor('admin@example.com');

        $pRes = $this->withToken($token)->postJson('/api/provinces', [
            'code' => 'P99',
            'name' => 'Provinsi Uji 409',
        ])->assertStatus(201);
        $pId = $pRes->json('data.id');

        $cRes = $this->withToken($token)->postJson('/api/cities', [
            'province_id' => $pId,
            'code' => '99.99',
            'name' => 'Kota Uji 409',
        ])->assertStatus(201);
        $cId = $cRes->json('data.id');

        $this->withToken($token)->deleteJson("/api/cities/{$cId}")->assertStatus(204);
        $this->withToken($token)->deleteJson("/api/provinces/{$pId}")->assertStatus(204);

        $this->withToken($token)->postJson("/api/cities/{$cId}/restore")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'Province is deleted.']);

        $this->assertSoftDeleted('cities', ['id' => $cId]);
    }

    public function test_rejects_district_restore_when_city_is_deleted(): void
    {
        $token = $this->tokenFor('admin@example.com');
        $province = Province::first();

        $cRes = $this->withToken($token)->postJson('/api/cities', [
            'province_id' => $province->id,
            'code' => '75.95',
            'name' => 'Kota Uji Dist 409',
        ])->assertStatus(201);
        $cId = $cRes->json('data.id');

        $dRes = $this->withToken($token)->postJson('/api/districts', [
            'city_id' => $cId,
            'code' => '75.95.01',
            'name' => 'Kecamatan Uji Dist 409',
        ])->assertStatus(201);
        $dId = $dRes->json('data.id');

        $this->withToken($token)->deleteJson("/api/districts/{$dId}")->assertStatus(204);
        $this->withToken($token)->deleteJson("/api/cities/{$cId}")->assertStatus(204);

        $this->withToken($token)->postJson("/api/districts/{$dId}/restore")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'City is deleted.']);

        $this->assertSoftDeleted('districts', ['id' => $dId]);
    }

    public function test_tugas_1_and_2_rules_remain_intact_for_admin(): void
    {
        $token = $this->tokenFor('admin@example.com');
        $city = City::first();
        $province = $city->province;

        // 422 Validation error
        $this->withToken($token)->postJson('/api/cities', [
            'province_id' => $province->id,
            'code' => $city->code, // duplicate
            'name' => 'Duplikat',
        ])->assertStatus(422)->assertJsonValidationErrors('code');

        // 404 Data not found
        $this->withToken($token)->getJson('/api/cities/999999')
            ->assertStatus(404)
            ->assertExactJson(['message' => 'Data not found.']);

        // 409 Delete province when cities exist
        $this->withToken($token)->deleteJson("/api/provinces/{$province->id}")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'Province still has cities.']);

        // 409 Delete city when districts exist
        $this->withToken($token)->deleteJson("/api/cities/{$city->id}")
            ->assertStatus(409)
            ->assertExactJson(['message' => 'City still has districts.']);
    }
}
