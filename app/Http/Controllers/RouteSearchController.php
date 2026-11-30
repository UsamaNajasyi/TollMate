<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\SearchHistory;
use App\Models\TollConnection;
use App\Models\TollGate;
use App\Models\TollRoad;
use App\Models\TollTariff;
use App\Models\VehicleClass;
use App\Services\RouteFinder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RouteSearchController extends Controller
{
    public function index(): View
    {
        $vehicleClasses = VehicleClass::query()->orderBy('code')->get();
        $routeAvailability = app(RouteFinder::class)->availabilityMap($vehicleClasses->modelKeys());
        $availableLocationIds = [];
        foreach ($routeAvailability as $origins) {
            foreach ($origins as $originId => $destinations) {
                if ($destinations === []) {
                    continue;
                }

                $availableLocationIds[] = (int) $originId;
                array_push($availableLocationIds, ...$destinations);
            }
        }

        return view('home', [
            'locations' => Location::query()->with('gates.road:id,name')->whereIn('id', array_unique($availableLocationIds))
                ->orderBy('name')->get(),
            'vehicleClasses' => $vehicleClasses,
            'routeAvailability' => $routeAvailability,
            'datasetReady' => collect($routeAvailability)->flatten(2)->isNotEmpty(),
            'stats' => [
                'roads' => TollRoad::query()->count(),
                'gates' => TollGate::query()->count(),
                'connections' => TollConnection::query()->where('is_active', true)->count(),
                'tariffs' => TollTariff::query()->count(),
                'locations' => Location::query()->count(),
            ],
        ]);
    }

    public function calculate(Request $request, RouteFinder $routeFinder): View|RedirectResponse
    {
        $validated = $request->validate([
            'origin_id' => ['required', 'integer', 'exists:locations,id', 'different:destination_id'],
            'destination_id' => ['required', 'integer', 'exists:locations,id'],
            'vehicle_class_id' => ['required', 'integer', 'exists:vehicle_classes,id'],
            'balance' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ]);

        $alternatives = $routeFinder->findAlternatives(
            (int) $validated['origin_id'],
            (int) $validated['destination_id'],
            (int) $validated['vehicle_class_id'],
        );
        $result = $alternatives[0] ?? null;

        if ($result === null) {
            return back()->withInput()->withErrors(['route' => 'Belum ada jalur dan tarif terverifikasi untuk pilihan ini. Pilih tujuan yang tersedia pada daftar.']);
        }

        if ($request->user() !== null) {
            SearchHistory::create([
                'user_id' => $request->user()->id,
                'origin_id' => $validated['origin_id'],
                'destination_id' => $validated['destination_id'],
                'vehicle_class_id' => $validated['vehicle_class_id'],
                'balance' => $validated['balance'] ?? null,
                'total_fare' => $result['total'],
                'route_snapshot' => $result,
            ]);
        }

        return view('routes.result', [
            'result' => $result,
            'alternatives' => $alternatives,
            'balance' => $validated['balance'] ?? null,
            'locations' => Location::query()->orderBy('name')->get(),
            'vehicleClasses' => VehicleClass::query()->orderBy('code')->get(),
        ]);
    }
}
