<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\TollConnection;
use App\Models\TollGate;
use App\Models\TollRoad;
use App\Models\TollTariff;
use App\Models\VehicleClass;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class JavaTollTariffSeeder extends Seeder
{
    /**
     * Seed the official BPJT gate-pair tariff snapshot for Java.
     *
     * The source data is a machine-readable extract of the BPJT tariff PDFs.
     * Each row is one separately chargeable entry/exit gate pair. Fares are
     * stored for Golongan I, Golongan II/III, and Golongan IV/V.
     */
    public function run(): void
    {
        /** @var array{snapshot:string,locations:array<string,string|null>,roads:array<int,array<string,mixed>>} $dataset */
        $dataset = File::json(database_path('seeders/data/java-toll-tariffs.json'));

        $vehicleClasses = $this->seedVehicleClasses();
        $locations = $this->seedLocations($dataset['locations']);
        $validFrom = Carbon::parse($dataset['snapshot'].'-01-01')->toDateString();
        $tariffRows = [];

        DB::transaction(function () use ($dataset, $vehicleClasses, $locations, $validFrom, &$tariffRows): void {
            foreach ($dataset['roads'] as $roadData) {
                $road = TollRoad::query()->updateOrCreate(
                    ['name' => $roadData['name']],
                    [
                        'operator' => null,
                        'source_note' => $roadData['source_note'],
                        'is_demo' => false,
                    ],
                );

                $gateCache = TollGate::query()
                    ->where('toll_road_id', $road->id)
                    ->get()
                    ->keyBy(fn (TollGate $gate): string => mb_strtolower($gate->name));

                foreach ($roadData['connections'] as $connectionData) {
                    $entryGate = $this->gate(
                        $road,
                        $connectionData['entry_gate'],
                        $locations[$connectionData['entry']],
                        $gateCache,
                    );
                    $exitGate = $this->gate(
                        $road,
                        $connectionData['exit_gate'],
                        $locations[$connectionData['exit']],
                        $gateCache,
                    );

                    $connection = TollConnection::query()->updateOrCreate(
                        ['entry_gate_id' => $entryGate->id, 'exit_gate_id' => $exitGate->id],
                        ['toll_road_id' => $road->id, 'distance_km' => null, 'is_active' => true],
                    );

                    [$golonganI, $golonganIIIII, $golonganIVV] = $connectionData['fares'];
                    foreach ([
                        'I' => $golonganI,
                        'II' => $golonganIIIII,
                        'III' => $golonganIIIII,
                        'IV' => $golonganIVV,
                        'V' => $golonganIVV,
                    ] as $code => $amount) {
                        $tariffRows[] = [
                            'toll_connection_id' => $connection->id,
                            'vehicle_class_id' => $vehicleClasses[$code]->id,
                            'amount' => (int) $amount,
                            'valid_from' => $validFrom,
                            'valid_until' => null,
                            'source_url' => $roadData['source_url'],
                            'is_demo' => false,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            }

            foreach (array_chunk($tariffRows, 500) as $chunk) {
                TollTariff::query()->upsert(
                    $chunk,
                    ['toll_connection_id', 'vehicle_class_id', 'valid_from'],
                    ['amount', 'valid_until', 'source_url', 'is_demo', 'updated_at'],
                );
            }
        });
    }

    /** @return array<string, VehicleClass> */
    private function seedVehicleClasses(): array
    {
        $classes = [
            'I' => ['name' => 'Golongan I', 'description' => 'Sedan, jip, pikap, bus, dan truk ringan'],
            'II' => ['name' => 'Golongan II', 'description' => 'Truk 2 sumbu'],
            'III' => ['name' => 'Golongan III', 'description' => 'Truk 3 sumbu'],
            'IV' => ['name' => 'Golongan IV', 'description' => 'Truk 4 sumbu'],
            'V' => ['name' => 'Golongan V', 'description' => 'Truk 5 sumbu atau lebih'],
        ];

        $result = [];
        foreach ($classes as $code => $attributes) {
            $result[$code] = VehicleClass::query()->updateOrCreate(['code' => $code], $attributes);
        }

        return $result;
    }

    /**
     * @param  array<string, string|null>  $provinceByLocation
     * @return array<string, Location>
     */
    private function seedLocations(array $provinceByLocation): array
    {
        $existing = Location::query()->get()->keyBy(fn (Location $location): string => mb_strtolower($location->name));
        $result = [];

        foreach ($provinceByLocation as $name => $province) {
            $key = mb_strtolower($name);
            $location = $existing->get($key);

            if ($location === null) {
                $location = Location::query()->create([
                    'name' => $name,
                    'province' => $province,
                ]);
                $existing->put($key, $location);
            } elseif ($location->province !== $province) {
                $location->update(['province' => $province]);
            }

            $result[$name] = $location;
        }

        return $result;
    }

    /**
     * @param  Collection<string, TollGate>  $cache
     */
    private function gate(TollRoad $road, string $name, Location $location, Collection $cache): TollGate
    {
        $key = mb_strtolower($name);
        $gate = $cache->get($key);

        if ($gate === null) {
            $gate = TollGate::query()->updateOrCreate(
                ['toll_road_id' => $road->id, 'name' => $name],
                ['location_id' => $location->id],
            );
            $cache->put($key, $gate);
        } elseif ($gate->location_id !== $location->id) {
            $gate->update(['location_id' => $location->id]);
        }

        return $gate;
    }
}
