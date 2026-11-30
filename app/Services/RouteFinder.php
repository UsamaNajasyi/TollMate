<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Route as TollRoute;
use App\Models\TollConnection;
use App\Models\VehicleClass;
use Illuminate\Support\Carbon;

class RouteFinder
{
    /** @param array<int, int> $vehicleClassIds
     * @return array<int, array<int, array<int, int>>>
     */
    public function availabilityMap(array $vehicleClassIds): array
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $locations = Location::query()->with('gates:id,location_id')->get();
        $connections = TollConnection::query()->with([
            'entryGate:id,location_id',
            'exitGate:id,location_id',
            'tariffs' => fn ($query) => $query->whereIn('vehicle_class_id', $vehicleClassIds)
                ->where('valid_from', '<=', $today)
                ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $today)),
        ])->where('is_active', true)->get();

        $availability = [];
        foreach ($vehicleClassIds as $vehicleClassId) {
            $edges = [];
            foreach ($connections as $connection) {
                if (! $connection->tariffs->contains('vehicle_class_id', $vehicleClassId)) {
                    continue;
                }

                $edges[$connection->entryGate->location_id][] = $connection->exitGate->location_id;
            }

            foreach ($locations as $origin) {
                $pending = [$origin->id];
                $visited = [];
                $reachable = [];

                while ($pending !== []) {
                    $locationId = array_shift($pending);
                    if (isset($visited[$locationId])) {
                        continue;
                    }
                    $visited[$locationId] = true;

                    if ($locationId !== $origin->id) {
                        $reachable[$locationId] = $locationId;
                    }

                    foreach ($edges[$locationId] ?? [] as $exitLocationId) {
                        if (! isset($visited[$exitLocationId])) {
                            $pending[] = $exitLocationId;
                        }
                    }
                }

                $availability[$vehicleClassId][$origin->id] = array_values($reachable);
            }
        }

        return $availability;
    }

    /** @return array{origin:string,destination:string,vehicle:string,total:int,distance:float|null,legs:array<int,array<string,mixed>>,is_demo:bool}|null */
    public function find(int $originId, int $destinationId, int $vehicleClassId): ?array
    {
        return $this->findWithoutConnections($originId, $destinationId, $vehicleClassId, []);
    }

    /** @return array<int, array<string, mixed>> */
    public function findAlternatives(int $originId, int $destinationId, int $vehicleClassId): array
    {
        $curatedRoutes = $this->curatedRoutes($originId, $destinationId, $vehicleClassId);
        if ($curatedRoutes !== null) {
            return $curatedRoutes;
        }

        $primary = $this->find($originId, $destinationId, $vehicleClassId);
        if ($primary === null) {
            return [];
        }

        $alternatives = [$primary];
        $signatures = [implode('-', array_column($primary['legs'], 'connection_id')) => true];
        foreach (array_slice($primary['legs'], 0, 8) as $leg) {
            $candidate = $this->findWithoutConnections($originId, $destinationId, $vehicleClassId, [$leg['connection_id']]);
            if ($candidate === null) {
                continue;
            }
            $signature = implode('-', array_column($candidate['legs'], 'connection_id'));
            if (! isset($signatures[$signature])) {
                $signatures[$signature] = true;
                $alternatives[] = $candidate;
            }
            if (count($alternatives) === 3) {
                break;
            }
        }

        usort($alternatives, fn (array $first, array $second): int => $first['total'] <=> $second['total']);

        return $alternatives;
    }

    /** @return array<int, array<string, mixed>>|null */
    private function curatedRoutes(int $originId, int $destinationId, int $vehicleClassId): ?array
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $vehicleClass = VehicleClass::findOrFail($vehicleClassId);
        $routes = TollRoute::query()->where('origin_id', $originId)
            ->where('destination_id', $destinationId)
            ->where('is_active', true)
            ->with([
                'origin:id,name',
                'destination:id,name',
                'details.connection.road:id,name,is_demo',
                'details.connection.entryGate:id,name,location_id',
                'details.connection.exitGate:id,name,location_id',
                'details.connection.tariffs' => fn ($query) => $query->where('vehicle_class_id', $vehicleClassId)
                    ->where('valid_from', '<=', $today)
                    ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $today)),
            ])->get();

        if ($routes->isEmpty()) {
            return null;
        }

        $originGateLocationIds = $routes->first()->origin->gates()->pluck('location_id')->all();
        $results = [];
        foreach ($routes as $route) {
            if ($route->details->isEmpty() || $originGateLocationIds === []) {
                continue;
            }

            $previousExitLocationId = null;
            $routeIsValid = true;
            foreach ($route->details as $detail) {
                $connection = $detail->connection;
                if (! $connection->is_active || $connection->tariffs->isEmpty()
                    || ($previousExitLocationId === null && ! in_array($connection->entryGate->location_id, $originGateLocationIds))
                    || ($previousExitLocationId !== null && $connection->entryGate->location_id !== $previousExitLocationId)) {
                    $routeIsValid = false;
                    break;
                }

                $previousExitLocationId = $connection->exitGate->location_id;
            }

            if (! $routeIsValid || $previousExitLocationId !== $destinationId) {
                continue;
            }

            $legs = $route->details->map(function ($detail): array {
                $connection = $detail->connection;
                $tariff = $connection->tariffs->sortByDesc('valid_from')->first();

                return [
                    'connection_id' => $connection->id,
                    'road' => $connection->road->name,
                    'entry' => $connection->entryGate->name,
                    'exit' => $connection->exitGate->name,
                    'fare' => (int) $tariff->amount,
                    'source_url' => $tariff->source_url,
                    'distance' => $connection->distance_km === null ? null : (float) $connection->distance_km,
                    'is_demo' => $connection->road->is_demo || $tariff->is_demo,
                ];
            })->all();

            $results[] = [
                'origin' => $route->origin->name,
                'destination' => $route->destination->name,
                'vehicle' => $vehicleClass->name,
                'total' => array_sum(array_column($legs, 'fare')),
                'distance' => $this->totalDistance($legs),
                'legs' => $legs,
                'is_demo' => collect($legs)->contains(fn (array $leg): bool => $leg['is_demo']),
            ];
        }

        usort($results, fn (array $first, array $second): int => $first['total'] <=> $second['total']);

        if ($results === []) {
            return null;
        }

        return array_slice($results, 0, 3);
    }

    /**
     * Find the cheapest sequence of separately charged gate pairs.
     *
     * A toll road usually charges one fare for an entry/exit pair. When the
     * published table has a direct pair, chaining smaller pairs on the same
     * road would undercount, so those continuations are skipped. Some roads
     * have an open section followed by a closed section; there is no direct
     * pair for the full trip, and the smaller pairs are the correct split.
     *
     * @param  array<int, int>  $excludedConnectionIds
     * @return array{origin:string,destination:string,vehicle:string,total:int,distance:float|null,legs:array<int,array<string,mixed>>,is_demo:bool}|null
     */
    private function findWithoutConnections(int $originId, int $destinationId, int $vehicleClassId, array $excludedConnectionIds): ?array
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $origin = Location::with('gates')->findOrFail($originId);
        $destination = Location::with('gates')->findOrFail($destinationId);
        $vehicleClass = VehicleClass::findOrFail($vehicleClassId);
        $sourceLocationIds = $origin->gates->pluck('location_id')->unique()->all();
        $targetLocationId = $destination->id;

        if ($sourceLocationIds === [] || $origin->id === $destination->id) {
            return null;
        }

        $connections = TollConnection::query()->with([
            'road:id,name,is_demo',
            'entryGate:id,name,location_id',
            'exitGate:id,name,location_id',
            'tariffs' => fn ($query) => $query->where('vehicle_class_id', $vehicleClassId)
                ->where('valid_from', '<=', $today)
                ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $today)),
        ])->where('is_active', true)
            ->get()->filter(fn (TollConnection $connection) => $connection->tariffs->isNotEmpty());

        $edges = [];
        $directConnections = [];
        foreach ($connections as $connection) {
            $entryLocationId = $connection->entryGate->location_id;
            $exitLocationId = $connection->exitGate->location_id;

            // Keep the direct-pair map complete even when an edge is excluded
            // while building an alternative. Excluding a direct fare must not
            // make its smaller sub-pairs look like a valid alternative.
            $directConnections[$connection->toll_road_id][$entryLocationId][$exitLocationId] = true;

            if (in_array($connection->id, $excludedConnectionIds, true)) {
                continue;
            }

            $tariff = $connection->tariffs->sortByDesc('valid_from')->first();
            $edges[$entryLocationId][] = [
                'connection' => $connection,
                'road_id' => $connection->toll_road_id,
                'exit_location_id' => $exitLocationId,
                'fare' => (int) $tariff->amount,
                'source_url' => $tariff->source_url,
                'is_demo' => $connection->road->is_demo || $tariff->is_demo,
            ];
        }

        $distance = [];
        $previous = [];
        $stateLocations = [];
        $stateRoadIds = [];
        $stateEntryLocations = [];
        $unvisited = [];
        $settled = [];

        foreach ($sourceLocationIds as $locationId) {
            $state = $locationId.'|0|0';
            $distance[$state] = 0;
            $stateLocations[$state] = $locationId;
            $stateRoadIds[$state] = 0;
            $stateEntryLocations[$state] = 0;
            $unvisited[$state] = true;
        }

        $targetState = null;
        while ($unvisited !== []) {
            $currentState = array_key_first($unvisited);
            $currentCost = INF;
            foreach (array_keys($unvisited) as $state) {
                if (($distance[$state] ?? INF) < $currentCost) {
                    $currentState = $state;
                    $currentCost = $distance[$state];
                }
            }

            if ($currentCost === INF) {
                break;
            }
            unset($unvisited[$currentState]);
            $settled[$currentState] = true;
            $currentLocationId = $stateLocations[$currentState];
            $runRoadId = $stateRoadIds[$currentState];
            $runEntryLocationId = $stateEntryLocations[$currentState];

            if ($currentLocationId === $targetLocationId) {
                $targetState = $currentState;
                break;
            }

            foreach ($edges[$currentLocationId] ?? [] as $edge) {
                $nextLocationId = $edge['exit_location_id'];
                $edgeRoadId = $edge['road_id'];

                if ($nextLocationId === $currentLocationId) {
                    continue;
                }

                if ($edgeRoadId === $runRoadId) {
                    if ($runEntryLocationId !== 0
                        && isset($directConnections[$runRoadId][$runEntryLocationId][$nextLocationId])) {
                        continue;
                    }

                    $nextRoadId = $runRoadId;
                    $nextEntryLocationId = $runEntryLocationId;
                } else {
                    $nextRoadId = $edgeRoadId;
                    $nextEntryLocationId = $currentLocationId;
                }

                $nextState = $nextLocationId.'|'.$nextRoadId.'|'.$nextEntryLocationId;
                $candidate = $currentCost + $edge['fare'];
                if (! isset($settled[$nextState]) && $candidate < ($distance[$nextState] ?? INF)) {
                    $distance[$nextState] = $candidate;
                    $previous[$nextState] = ['state' => $currentState, 'edge' => $edge];
                    $stateLocations[$nextState] = $nextLocationId;
                    $stateRoadIds[$nextState] = $nextRoadId;
                    $stateEntryLocations[$nextState] = $nextEntryLocationId;
                    $unvisited[$nextState] = true;
                }
            }
        }

        if ($targetState === null) {
            return null;
        }

        $legs = [];
        $cursor = $targetState;
        while (isset($previous[$cursor])) {
            $step = $previous[$cursor];
            $connection = $step['edge']['connection'];
            $legs[] = [
                'connection_id' => $connection->id,
                'road' => $connection->road->name,
                'entry' => $connection->entryGate->name,
                'exit' => $connection->exitGate->name,
                'fare' => $step['edge']['fare'],
                'source_url' => $step['edge']['source_url'],
                'distance' => $connection->distance_km === null ? null : (float) $connection->distance_km,
                'is_demo' => $step['edge']['is_demo'],
            ];
            $cursor = $step['state'];
        }

        $legs = array_reverse($legs);

        return [
            'origin' => $origin->name,
            'destination' => $destination->name,
            'vehicle' => $vehicleClass->name,
            'total' => $distance[$targetState],
            'distance' => $this->totalDistance($legs),
            'legs' => $legs,
            'is_demo' => collect($legs)->contains(fn (array $leg) => $leg['is_demo']),
        ];
    }

    /** @param array<int, array<string, mixed>> $legs */
    private function totalDistance(array $legs): ?float
    {
        foreach ($legs as $leg) {
            if ($leg['distance'] === null) {
                return null;
            }
        }

        return array_sum(array_column($legs, 'distance'));
    }
}
