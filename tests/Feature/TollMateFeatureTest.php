<?php

use App\Models\Location;
use App\Models\Route;
use App\Models\RouteDetail;
use App\Models\SearchHistory;
use App\Models\TollConnection;
use App\Models\TollGate;
use App\Models\TollRoad;
use App\Models\TollTariff;
use App\Models\User;
use App\Models\VehicleClass;
use Database\Seeders\JavaTollTariffSeeder;

it('shows the calculator without displaying a made-up fare', function () {
    VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);

    $response = $this->get(route('home'));

    $response->assertOk()->assertSee('Hitung biaya tol')->assertSee('Jaringan perjalanan sedang disiapkan.');
});

it('calculates the selected vehicle class fare and saves an authenticated search', function () {
    $user = User::factory()->create();
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $origin = Location::query()->create(['name' => 'Jakarta']);
    $destination = Location::query()->create(['name' => 'Bogor']);
    $road = TollRoad::query()->create(['name' => 'Ruas Demo', 'is_demo' => true]);
    $entryGate = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $road->id, 'name' => 'Gerbang Masuk Demo']);
    $exitGate = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $road->id, 'name' => 'Gerbang Keluar Demo']);
    $connection = TollConnection::query()->create([
        'toll_road_id' => $road->id,
        'entry_gate_id' => $entryGate->id,
        'exit_gate_id' => $exitGate->id,
        'distance_km' => 42.5,
        'is_active' => true,
    ]);
    TollTariff::query()->create([
        'toll_connection_id' => $connection->id,
        'vehicle_class_id' => $vehicleClass->id,
        'amount' => 42000,
        'valid_from' => '2000-01-01',
        'is_demo' => true,
    ]);

    $response = $this->actingAs($user)->post(route('routes.calculate'), [
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
        'balance' => 40000,
    ]);

    $response->assertOk()
        ->assertSee('Rp 42.000')
        ->assertSee('Gerbang Masuk Demo')
        ->assertSee('Kurang sekitar')
        ->assertSee('Dataset demonstrasi');
    $this->assertDatabaseHas('search_histories', [
        'user_id' => $user->id,
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'total_fare' => 42000,
    ]);
});

it('calculates a distinct tariff for each of the five vehicle classes', function () {
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);
    $road = TollRoad::query()->create(['name' => 'Ruas Demo', 'is_demo' => true]);
    $entryGate = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $road->id, 'name' => 'Masuk']);
    $exitGate = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $road->id, 'name' => 'Keluar']);
    $connection = TollConnection::query()->create([
        'toll_road_id' => $road->id,
        'entry_gate_id' => $entryGate->id,
        'exit_gate_id' => $exitGate->id,
        'is_active' => true,
    ]);

    foreach (['I' => 10000, 'II' => 15000, 'III' => 20000, 'IV' => 25000, 'V' => 30000] as $code => $amount) {
        $vehicleClass = VehicleClass::query()->create(['code' => $code, 'name' => 'Golongan '.$code]);
        TollTariff::query()->create([
            'toll_connection_id' => $connection->id,
            'vehicle_class_id' => $vehicleClass->id,
            'amount' => $amount,
            'valid_from' => '2000-01-01',
            'is_demo' => true,
        ]);

        $this->post(route('routes.calculate'), [
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'vehicle_class_id' => $vehicleClass->id,
        ])->assertOk()->assertSee('Rp '.number_format($amount, 0, ',', '.'));
    }

    $this->assertDatabaseCount('search_histories', 0);
});

it('shows alternate priced paths with a comparison against the cheapest route', function () {
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);
    $north = Location::query()->create(['name' => 'Kota Utara']);
    $south = Location::query()->create(['name' => 'Kota Selatan']);
    foreach ([
        ['Ruas Utara Bagian 1', $origin, $north, 5000],
        ['Ruas Utara Bagian 2', $north, $destination, 5000],
        ['Ruas Selatan Bagian 1', $origin, $south, 7000],
        ['Ruas Selatan Bagian 2', $south, $destination, 7000],
    ] as [$roadName, $entryLocation, $exitLocation, $amount]) {
        $road = TollRoad::query()->create(['name' => $roadName, 'is_demo' => true]);
        $entryGate = TollGate::query()->create([
            'location_id' => $entryLocation->id,
            'toll_road_id' => $road->id,
            'name' => 'GT '.$entryLocation->name,
        ]);
        $exitGate = TollGate::query()->create([
            'location_id' => $exitLocation->id,
            'toll_road_id' => $road->id,
            'name' => 'GT '.$exitLocation->name,
        ]);
        $connection = TollConnection::query()->create([
            'toll_road_id' => $road->id,
            'entry_gate_id' => $entryGate->id,
            'exit_gate_id' => $exitGate->id,
            'is_active' => true,
        ]);
        TollTariff::query()->create([
            'toll_connection_id' => $connection->id,
            'vehicle_class_id' => $vehicleClass->id,
            'amount' => $amount,
            'valid_from' => '2000-01-01',
            'is_demo' => true,
        ]);
    }

    $response = $this->post(route('routes.calculate'), [
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
    ]);

    $response->assertOk()
        ->assertSee('BIAYA TERENDAH')
        ->assertSee('ALTERNATIF 02')
        ->assertSee('+ Rp 4.000 dari yang termurah');
});

it('returns a clear message when the selected locations have no priced connection', function () {
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);

    $response = $this->from(route('home'))->post(route('routes.calculate'), [
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
    ]);

    $response->assertRedirect(route('home'))
        ->assertSessionHasErrors('route');
    $this->assertDatabaseCount('search_histories', 0);
});

it('shows only destinations reachable with a current tariff for each vehicle class', function () {
    $firstClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $secondClass = VehicleClass::query()->create(['code' => 'II', 'name' => 'Golongan II']);
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);
    $road = TollRoad::query()->create(['name' => 'Ruas Aktif', 'is_demo' => false]);
    $entryGate = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $road->id, 'name' => 'Gerbang Masuk']);
    $exitGate = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $road->id, 'name' => 'Gerbang Keluar']);
    $connection = TollConnection::query()->create([
        'toll_road_id' => $road->id,
        'entry_gate_id' => $entryGate->id,
        'exit_gate_id' => $exitGate->id,
        'is_active' => true,
    ]);
    TollTariff::query()->create([
        'toll_connection_id' => $connection->id,
        'vehicle_class_id' => $firstClass->id,
        'amount' => 10000,
        'valid_from' => '2000-01-01',
        'is_demo' => false,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertViewHas('routeAvailability', function (array $availability) use ($firstClass, $secondClass, $origin, $destination): bool {
            return in_array($destination->id, $availability[$firstClass->id][$origin->id], true)
                && $availability[$secondClass->id][$origin->id] === [];
        });
});

it('seeds the official java tariff snapshot and calculates a long-distance route', function () {
    $this->seed(JavaTollTariffSeeder::class);

    expect(TollRoad::query()->count())->toBe(57)
        ->and(TollConnection::query()->count())->toBe(944)
        ->and(TollTariff::query()->count())->toBe(4720);
    $this->assertDatabaseHas('locations', ['name' => 'Cikupa', 'province' => 'Banten']);

    $origin = Location::query()->where('name', 'Jakarta')->firstOrFail();
    $destination = Location::query()->where('name', 'Waru')->firstOrFail();
    $vehicleClass = VehicleClass::query()->where('code', 'I')->firstOrFail();

    $this->post(route('routes.calculate'), [
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
    ])->assertOk()
        ->assertSee('Rp 762.500')
        ->assertSee('Semarang-Batang')
        ->assertSee('Surabaya-Mojokerto');
});

it('prefers a published direct fare over chaining smaller fares on the same toll road', function () {
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $middle = Location::query()->create(['name' => 'Kota Tengah']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);
    $road = TollRoad::query()->create(['name' => 'Ruas Tertutup', 'is_demo' => false]);
    $originGate = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $road->id, 'name' => 'Masuk']);
    $middleGate = TollGate::query()->create(['location_id' => $middle->id, 'toll_road_id' => $road->id, 'name' => 'Tengah']);
    $destinationGate = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $road->id, 'name' => 'Keluar']);

    foreach ([[$originGate, $middleGate, 10000], [$middleGate, $destinationGate, 10000], [$originGate, $destinationGate, 90000]] as [$entry, $exit, $amount]) {
        $connection = TollConnection::query()->create([
            'toll_road_id' => $road->id,
            'entry_gate_id' => $entry->id,
            'exit_gate_id' => $exit->id,
            'is_active' => true,
        ]);
        TollTariff::query()->create([
            'toll_connection_id' => $connection->id,
            'vehicle_class_id' => $vehicleClass->id,
            'amount' => $amount,
            'valid_from' => '2000-01-01',
            'is_demo' => false,
        ]);
    }

    $this->post(route('routes.calculate'), [
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
    ])->assertOk()->assertSee('Rp 90.000')->assertDontSee('Rp 20.000');
});

it('allows chaining two published pairs when an open section has no direct fare', function () {
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $middle = Location::query()->create(['name' => 'Batas Terbuka']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);
    $road = TollRoad::query()->create(['name' => 'Ruas Terbuka-Tertutup', 'is_demo' => false]);
    $originGate = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $road->id, 'name' => 'Masuk']);
    $middleGate = TollGate::query()->create(['location_id' => $middle->id, 'toll_road_id' => $road->id, 'name' => 'Batas']);
    $destinationGate = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $road->id, 'name' => 'Keluar']);

    foreach ([[$originGate, $middleGate, 5000], [$middleGate, $destinationGate, 10000]] as [$entry, $exit, $amount]) {
        $connection = TollConnection::query()->create([
            'toll_road_id' => $road->id,
            'entry_gate_id' => $entry->id,
            'exit_gate_id' => $exit->id,
            'is_active' => true,
        ]);
        TollTariff::query()->create([
            'toll_connection_id' => $connection->id,
            'vehicle_class_id' => $vehicleClass->id,
            'amount' => $amount,
            'valid_from' => '2000-01-01',
            'is_demo' => false,
        ]);
    }

    $this->post(route('routes.calculate'), [
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
    ])->assertOk()->assertSee('Rp 15.000')->assertSee('Batas');
});

it('uses an active graph path when a saved route contains an inactive connection', function () {
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);
    $inactiveRoad = TollRoad::query()->create(['name' => 'Ruas Nonaktif', 'is_demo' => false]);
    $inactiveEntry = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $inactiveRoad->id, 'name' => 'Gerbang Nonaktif']);
    $inactiveExit = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $inactiveRoad->id, 'name' => 'Keluar Nonaktif']);
    $inactiveConnection = TollConnection::query()->create([
        'toll_road_id' => $inactiveRoad->id,
        'entry_gate_id' => $inactiveEntry->id,
        'exit_gate_id' => $inactiveExit->id,
        'is_active' => false,
    ]);
    TollTariff::query()->create([
        'toll_connection_id' => $inactiveConnection->id,
        'vehicle_class_id' => $vehicleClass->id,
        'amount' => 5000,
        'valid_from' => '2000-01-01',
        'is_demo' => false,
    ]);
    $savedRoute = Route::query()->create([
        'name' => 'Rute tersimpan nonaktif',
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'is_active' => true,
    ]);
    RouteDetail::query()->create([
        'route_id' => $savedRoute->id,
        'toll_connection_id' => $inactiveConnection->id,
        'sequence' => 1,
    ]);

    $activeRoad = TollRoad::query()->create(['name' => 'Ruas Aktif', 'is_demo' => false]);
    $activeEntry = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $activeRoad->id, 'name' => 'Gerbang Aktif']);
    $activeExit = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $activeRoad->id, 'name' => 'Keluar Aktif']);
    $activeConnection = TollConnection::query()->create([
        'toll_road_id' => $activeRoad->id,
        'entry_gate_id' => $activeEntry->id,
        'exit_gate_id' => $activeExit->id,
        'is_active' => true,
    ]);
    TollTariff::query()->create([
        'toll_connection_id' => $activeConnection->id,
        'vehicle_class_id' => $vehicleClass->id,
        'amount' => 12000,
        'valid_from' => '2000-01-01',
        'is_demo' => false,
    ]);

    $this->post(route('routes.calculate'), [
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
    ])->assertOk()->assertSee('Gerbang Aktif')->assertSee('Rp 12.000')->assertDontSee('Gerbang Nonaktif');
});

it('rejects a toll connection when a selected gate belongs to another road', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);
    $selectedRoad = TollRoad::query()->create(['name' => 'Ruas Terpilih']);
    $otherRoad = TollRoad::query()->create(['name' => 'Ruas Lain']);
    $wrongEntryGate = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $otherRoad->id, 'name' => 'Gerbang Salah']);
    $exitGate = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $selectedRoad->id, 'name' => 'Gerbang Tujuan']);

    $this->actingAs($admin)->from(route('admin.index', 'connections'))->post(route('admin.store', 'connections'), [
        'toll_road_id' => $selectedRoad->id,
        'entry_gate_id' => $wrongEntryGate->id,
        'exit_gate_id' => $exitGate->id,
        'is_active' => 1,
    ])->assertRedirect(route('admin.index', 'connections'))->assertSessionHasErrors('entry_gate_id');

    $this->assertDatabaseCount('toll_connections', 0);
});

it('rejects a duplicate tariff period before it reaches the database constraint', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);
    $road = TollRoad::query()->create(['name' => 'Ruas Tol']);
    $entryGate = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $road->id, 'name' => 'Masuk']);
    $exitGate = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $road->id, 'name' => 'Keluar']);
    $connection = TollConnection::query()->create([
        'toll_road_id' => $road->id,
        'entry_gate_id' => $entryGate->id,
        'exit_gate_id' => $exitGate->id,
        'is_active' => true,
    ]);
    TollTariff::query()->create([
        'toll_connection_id' => $connection->id,
        'vehicle_class_id' => $vehicleClass->id,
        'amount' => 10000,
        'valid_from' => '2025-01-01',
        'is_demo' => false,
    ]);

    $this->actingAs($admin)->from(route('admin.index', 'tariffs'))->post(route('admin.store', 'tariffs'), [
        'toll_connection_id' => $connection->id,
        'vehicle_class_id' => $vehicleClass->id,
        'amount' => 12000,
        'valid_from' => '2025-01-01',
        'source_url' => 'https://example.com/tarif',
        'is_demo' => 0,
    ])->assertRedirect(route('admin.index', 'tariffs'))->assertSessionHasErrors('valid_from');

    $this->assertDatabaseCount('toll_tariffs', 1);
});

it('allows an admin to update a tariff without conflicting with its own unique period', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $origin = Location::query()->create(['name' => 'Kota Asal']);
    $destination = Location::query()->create(['name' => 'Kota Tujuan']);
    $road = TollRoad::query()->create(['name' => 'Ruas Tol']);
    $entryGate = TollGate::query()->create(['location_id' => $origin->id, 'toll_road_id' => $road->id, 'name' => 'Masuk']);
    $exitGate = TollGate::query()->create(['location_id' => $destination->id, 'toll_road_id' => $road->id, 'name' => 'Keluar']);
    $connection = TollConnection::query()->create([
        'toll_road_id' => $road->id,
        'entry_gate_id' => $entryGate->id,
        'exit_gate_id' => $exitGate->id,
        'is_active' => true,
    ]);
    $tariff = TollTariff::query()->create([
        'toll_connection_id' => $connection->id,
        'vehicle_class_id' => $vehicleClass->id,
        'amount' => 10000,
        'valid_from' => '2025-01-01',
        'source_url' => 'https://example.com/tarif',
        'is_demo' => false,
    ]);

    $this->actingAs($admin)->put(route('admin.update', ['tariffs', $tariff->id]), [
        'toll_connection_id' => $connection->id,
        'vehicle_class_id' => $vehicleClass->id,
        'amount' => 12000,
        'valid_from' => '2025-01-01',
        'source_url' => 'https://example.com/tarif',
        'is_demo' => 0,
    ])->assertRedirect();

    $this->assertDatabaseHas('toll_tariffs', ['id' => $tariff->id, 'amount' => 12000]);
});

it('shows a clear message when an admin deletes a location that is still used by a toll gate', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $location = Location::query()->create(['name' => 'Kota Terhubung']);
    $road = TollRoad::query()->create(['name' => 'Ruas Terhubung']);
    TollGate::query()->create(['location_id' => $location->id, 'toll_road_id' => $road->id, 'name' => 'Gerbang Terhubung']);

    $this->actingAs($admin)->delete(route('admin.destroy', ['locations', $location->id]))
        ->assertRedirect()
        ->assertSessionHasErrors('record');

    $this->assertDatabaseHas('locations', ['id' => $location->id, 'name' => 'Kota Terhubung']);
});

it('keeps registration from granting the admin role', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Pengguna Baru',
        'email' => 'new-user@example.test',
        'password' => 'A-secure-password-123',
        'password_confirmation' => 'A-secure-password-123',
        'role' => 'admin',
    ]);

    $response->assertRedirectToRoute('dashboard');
    $this->assertDatabaseHas('users', ['email' => 'new-user@example.test', 'role' => 'user']);
});

it('requires an admin account to manage toll data', function () {
    $this->get(route('admin.index', 'locations'))->assertRedirectToRoute('login');

    $this->actingAs(User::factory()->create())->get(route('admin.index', 'locations'))->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->post(route('admin.store', 'locations'), ['name' => 'Bandung', 'province' => 'Jawa Barat'])
        ->assertRedirect();

    $this->assertDatabaseHas('locations', ['name' => 'Bandung', 'province' => 'Jawa Barat']);
});

it('deletes only the signed-in user search history', function () {
    $firstUser = User::factory()->create();
    $otherUser = User::factory()->create();
    $origin = Location::query()->create(['name' => 'Jakarta']);
    $destination = Location::query()->create(['name' => 'Bandung']);
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $ownHistory = SearchHistory::query()->create([
        'user_id' => $firstUser->id,
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
        'total_fare' => 10000,
        'route_snapshot' => [],
    ]);
    $otherHistory = SearchHistory::query()->create([
        'user_id' => $otherUser->id,
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
        'total_fare' => 10000,
        'route_snapshot' => [],
    ]);

    $this->actingAs($firstUser)
        ->delete(route('history.destroy', $otherHistory))
        ->assertNotFound();

    $this->delete(route('history.destroy', $ownHistory))->assertRedirect();
    $this->assertDatabaseMissing('search_histories', ['id' => $ownHistory->id]);
    $this->assertDatabaseHas('search_histories', ['id' => $otherHistory->id]);
});

it('shows the admin dataset overview and record forms', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $road = TollRoad::query()->create(['name' => 'Ruas Sunting', 'is_demo' => false]);

    $this->actingAs($admin)->get(route('admin.overview'))
        ->assertOk()
        ->assertSee('Ringkasan dataset');

    $this->actingAs($admin)->get(route('admin.create', 'locations'))
        ->assertOk()
        ->assertSee('Tambah Lokasi & gerbang kota');

    $this->actingAs($admin)->get(route('admin.edit', ['toll-roads', $road->id]))
        ->assertOk()
        ->assertSee('Edit Ruas jalan tol')
        ->assertSee('<option value="0" selected>Tidak</option>', false);
});

it('searches and filters admin records', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $bandung = Location::query()->create(['name' => 'Bandung', 'province' => 'Jawa Barat']);
    Location::query()->create(['name' => 'Semarang', 'province' => 'Jawa Tengah']);
    $road = TollRoad::query()->create(['name' => 'Ruas Pencarian', 'is_demo' => false]);
    $entry = TollGate::query()->create(['location_id' => $bandung->id, 'toll_road_id' => $road->id, 'name' => 'Gerbang Bandung']);
    $exitLocation = Location::query()->create(['name' => 'Cileunyi', 'province' => 'Jawa Barat']);
    $exit = TollGate::query()->create(['location_id' => $exitLocation->id, 'toll_road_id' => $road->id, 'name' => 'Gerbang Cileunyi']);
    $connection = TollConnection::query()->create([
        'toll_road_id' => $road->id,
        'entry_gate_id' => $entry->id,
        'exit_gate_id' => $exit->id,
        'is_active' => true,
    ]);

    $this->actingAs($admin)->get(route('admin.index', ['resource' => 'locations', 'q' => 'Bandung']))
        ->assertOk()
        ->assertSee('Bandung')
        ->assertDontSee('Semarang');

    $this->actingAs($admin)->get(route('admin.index', ['resource' => 'connections', 'road' => $road->id]))
        ->assertOk()
        ->assertSee('Gerbang Bandung')
        ->assertSee('Gerbang Cileunyi');

    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    TollTariff::query()->create([
        'toll_connection_id' => $connection->id,
        'vehicle_class_id' => $vehicleClass->id,
        'amount' => 17500,
        'valid_from' => '2025-01-01',
        'source_url' => 'https://example.com/tarif',
        'is_demo' => false,
    ]);

    $this->actingAs($admin)->get(route('admin.index', ['resource' => 'tariffs', 'road' => $road->id]))
        ->assertOk()
        ->assertSee('Rp 17.500');
});

it('shows a saved history detail only to its owner', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $origin = Location::query()->create(['name' => 'Jakarta']);
    $destination = Location::query()->create(['name' => 'Bandung']);
    $vehicleClass = VehicleClass::query()->create(['code' => 'I', 'name' => 'Golongan I']);
    $history = SearchHistory::query()->create([
        'user_id' => $owner->id,
        'origin_id' => $origin->id,
        'destination_id' => $destination->id,
        'vehicle_class_id' => $vehicleClass->id,
        'balance' => 150000,
        'total_fare' => 25000,
        'route_snapshot' => [
            'origin' => 'Jakarta',
            'destination' => 'Bandung',
            'vehicle' => 'Golongan I',
            'total' => 25000,
            'distance' => null,
            'legs' => [
                ['connection_id' => 1, 'road' => 'Ruas Contoh', 'entry' => 'Jakarta', 'exit' => 'Bandung', 'fare' => 25000, 'source_url' => 'https://example.com/tarif', 'distance' => null, 'is_demo' => false],
            ],
            'is_demo' => false,
        ],
    ]);

    $this->actingAs($owner)->get(route('history.show', $history))
        ->assertOk()
        ->assertSee('Ruas Contoh')
        ->assertSee('Rp 25.000');

    $this->actingAs($otherUser)->get(route('history.show', $history))->assertNotFound();
});

it('normalizes inconsistent directional fares in the java snapshot', function () {
    $this->seed(JavaTollTariffSeeder::class);

    $semarang = Location::query()->where('name', 'Semarang')->firstOrFail();
    $boyolali = Location::query()->where('name', 'Boyolali')->firstOrFail();
    $classI = VehicleClass::query()->where('code', 'I')->firstOrFail();

    foreach ([[$semarang, $boyolali], [$boyolali, $semarang]] as [$origin, $destination]) {
        $this->post(route('routes.calculate'), [
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'vehicle_class_id' => $classI->id,
        ])->assertOk()->assertSee('Rp 80.000');
    }

    $cinere = Location::query()->where('name', 'Cinere')->firstOrFail();
    $pamulang = Location::query()->where('name', 'Pamulang')->firstOrFail();
    $classIV = VehicleClass::query()->where('code', 'IV')->firstOrFail();

    $this->post(route('routes.calculate'), [
        'origin_id' => $cinere->id,
        'destination_id' => $pamulang->id,
        'vehicle_class_id' => $classIV->id,
    ])->assertOk()->assertSee('Rp 13.500');
});
