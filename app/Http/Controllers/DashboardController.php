<?php

namespace App\Http\Controllers;

use App\Models\SearchHistory;
use App\Models\VehicleClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $vehicleClassId = $request->integer('vehicle_class_id');

        $query = $request->user()->searchHistories()->with(['origin', 'destination', 'vehicleClass']);

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function (Builder $query) use ($term): void {
                $query->whereHas('origin', fn (Builder $query) => $query->where('name', 'like', $term))
                    ->orWhereHas('destination', fn (Builder $query) => $query->where('name', 'like', $term))
                    ->orWhereHas('vehicleClass', fn (Builder $query) => $query->where('name', 'like', $term));
            });
        }

        if ($vehicleClassId !== 0) {
            $query->where('vehicle_class_id', $vehicleClassId);
        }

        $histories = $query->latest()->paginate(8)->withQueryString();

        return view('dashboard', [
            'histories' => $histories,
            'vehicleClasses' => VehicleClass::query()->orderBy('code')->get(),
            'search' => $search,
            'vehicleClassId' => $vehicleClassId,
            'stats' => [
                'trips' => $request->user()->searchHistories()->count(),
                'total' => (int) $request->user()->searchHistories()->sum('total_fare'),
                'last' => $request->user()->searchHistories()->latest()->value('created_at'),
            ],
        ]);
    }

    public function showHistory(Request $request, SearchHistory $searchHistory): View
    {
        abort_unless($searchHistory->user_id === $request->user()->id, 404);
        $searchHistory->load(['origin', 'destination', 'vehicleClass']);

        return view('history.show', [
            'history' => $searchHistory,
            'snapshot' => $searchHistory->route_snapshot,
        ]);
    }

    public function destroyHistory(Request $request, SearchHistory $searchHistory): RedirectResponse
    {
        abort_unless($searchHistory->user_id === $request->user()->id, 404);
        $searchHistory->delete();

        return back()->with('status', 'Riwayat perjalanan dihapus.');
    }
}
