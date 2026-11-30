<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Route as TollRoute;
use App\Models\RouteDetail;
use App\Models\SearchHistory;
use App\Models\TollConnection;
use App\Models\TollGate;
use App\Models\TollRoad;
use App\Models\TollTariff;
use App\Models\User;
use App\Models\VehicleClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DataController extends Controller
{
    /** @var array<string, array{title:string, model:class-string<Model>, search:array<int,string>, sortable:array<int,string>, fields:array<string, array{label:string, rule:string, type?:string, options?:string, default?:string}>}> */
    private const RESOURCES = [
        'users' => [
            'title' => 'Pengguna',
            'model' => User::class,
            'search' => ['name', 'email', 'role'],
            'sortable' => ['id', 'name', 'email', 'role'],
            'fields' => [
                'name' => ['label' => 'Nama', 'rule' => 'required|string|max:120'],
                'email' => ['label' => 'Email', 'rule' => 'required|email|max:255', 'type' => 'email'],
                'role' => ['label' => 'Peran', 'rule' => 'required|in:user,admin', 'options' => 'roles'],
                'password' => ['label' => 'Kata sandi', 'rule' => 'nullable|string|min:8', 'type' => 'password'],
            ],
        ],
        'vehicle-classes' => [
            'title' => 'Golongan kendaraan',
            'model' => VehicleClass::class,
            'search' => ['code', 'name', 'description'],
            'sortable' => ['id', 'code', 'name'],
            'fields' => [
                'code' => ['label' => 'Kode I–V', 'rule' => 'required|string|max:10'],
                'name' => ['label' => 'Nama', 'rule' => 'required|string|max:100'],
                'description' => ['label' => 'Keterangan', 'rule' => 'nullable|string|max:255', 'type' => 'textarea'],
            ],
        ],
        'locations' => [
            'title' => 'Lokasi & gerbang kota',
            'model' => Location::class,
            'search' => ['name', 'province'],
            'sortable' => ['id', 'name', 'province'],
            'fields' => [
                'name' => ['label' => 'Nama kota/gerbang', 'rule' => 'required|string|max:150'],
                'province' => ['label' => 'Provinsi', 'rule' => 'nullable|string|max:150'],
                'latitude' => ['label' => 'Latitude', 'rule' => 'nullable|numeric|between:-90,90'],
                'longitude' => ['label' => 'Longitude', 'rule' => 'nullable|numeric|between:-180,180'],
            ],
        ],
        'toll-roads' => [
            'title' => 'Ruas jalan tol',
            'model' => TollRoad::class,
            'search' => ['name', 'operator', 'source_note'],
            'sortable' => ['id', 'name', 'operator'],
            'fields' => [
                'name' => ['label' => 'Nama ruas', 'rule' => 'required|string|max:180'],
                'operator' => ['label' => 'Operator', 'rule' => 'nullable|string|max:180'],
                'source_note' => ['label' => 'Catatan sumber', 'rule' => 'required_if:is_demo,0|nullable|string|max:1000', 'type' => 'textarea'],
                'is_demo' => ['label' => 'Data demonstrasi?', 'rule' => 'required|boolean', 'options' => 'boolean', 'default' => '0'],
            ],
        ],
        'toll-gates' => [
            'title' => 'Gerbang tol',
            'model' => TollGate::class,
            'search' => ['name'],
            'sortable' => ['id', 'name'],
            'fields' => [
                'location_id' => ['label' => 'Lokasi', 'rule' => 'required|integer|exists:locations,id', 'options' => 'locations'],
                'toll_road_id' => ['label' => 'Ruas tol', 'rule' => 'required|integer|exists:toll_roads,id', 'options' => 'roads'],
                'name' => ['label' => 'Nama gerbang', 'rule' => 'required|string|max:180'],
            ],
        ],
        'connections' => [
            'title' => 'Koneksi & tarif pasangan gerbang',
            'model' => TollConnection::class,
            'search' => ['distance_km'],
            'sortable' => ['id', 'distance_km', 'is_active'],
            'fields' => [
                'toll_road_id' => ['label' => 'Ruas tol', 'rule' => 'required|integer|exists:toll_roads,id', 'options' => 'roads'],
                'entry_gate_id' => ['label' => 'Gerbang masuk', 'rule' => 'required|integer|exists:toll_gates,id', 'options' => 'gates'],
                'exit_gate_id' => ['label' => 'Gerbang keluar', 'rule' => 'required|integer|different:entry_gate_id|exists:toll_gates,id', 'options' => 'gates'],
                'distance_km' => ['label' => 'Jarak km (opsional)', 'rule' => 'nullable|numeric|min:0', 'type' => 'number'],
                'is_active' => ['label' => 'Koneksi aktif?', 'rule' => 'required|boolean', 'options' => 'boolean', 'default' => '1'],
            ],
        ],
        'tariffs' => [
            'title' => 'Tarif tol',
            'model' => TollTariff::class,
            'search' => ['amount', 'source_url'],
            'sortable' => ['id', 'amount', 'valid_from', 'valid_until'],
            'fields' => [
                'toll_connection_id' => ['label' => 'Pasangan gerbang', 'rule' => 'required|integer|exists:toll_connections,id', 'options' => 'connections'],
                'vehicle_class_id' => ['label' => 'Golongan kendaraan', 'rule' => 'required|integer|exists:vehicle_classes,id', 'options' => 'classes'],
                'amount' => ['label' => 'Tarif (rupiah)', 'rule' => 'required|integer|min:0', 'type' => 'number'],
                'valid_from' => ['label' => 'Berlaku mulai', 'rule' => 'required|date', 'type' => 'date'],
                'valid_until' => ['label' => 'Berlaku sampai (opsional)', 'rule' => 'nullable|date|after_or_equal:valid_from', 'type' => 'date'],
                'source_url' => ['label' => 'Tautan sumber resmi', 'rule' => 'required_if:is_demo,0|nullable|url|max:500', 'type' => 'url'],
                'is_demo' => ['label' => 'Data demonstrasi?', 'rule' => 'required|boolean', 'options' => 'boolean', 'default' => '0'],
            ],
        ],
        'routes' => [
            'title' => 'Rute tersimpan',
            'model' => TollRoute::class,
            'search' => ['name'],
            'sortable' => ['id', 'name'],
            'fields' => [
                'name' => ['label' => 'Nama rute', 'rule' => 'required|string|max:180'],
                'origin_id' => ['label' => 'Lokasi asal', 'rule' => 'required|integer|exists:locations,id', 'options' => 'locations'],
                'destination_id' => ['label' => 'Lokasi tujuan', 'rule' => 'required|integer|different:origin_id|exists:locations,id', 'options' => 'locations'],
                'is_active' => ['label' => 'Rute aktif?', 'rule' => 'required|boolean', 'options' => 'boolean', 'default' => '1'],
            ],
        ],
        'route-details' => [
            'title' => 'Detail urutan rute',
            'model' => RouteDetail::class,
            'search' => ['sequence'],
            'sortable' => ['id', 'sequence'],
            'fields' => [
                'route_id' => ['label' => 'Rute', 'rule' => 'required|integer|exists:routes,id', 'options' => 'routes'],
                'toll_connection_id' => ['label' => 'Koneksi tol', 'rule' => 'required|integer|exists:toll_connections,id', 'options' => 'connections'],
                'sequence' => ['label' => 'Urutan', 'rule' => 'required|integer|min:1|max:65535', 'type' => 'number'],
            ],
        ],
    ];

    public function overview(): View
    {
        $roads = TollRoad::query()
            ->withCount(['gates', 'connections'])
            ->orderBy('name')
            ->get();

        return view('admin.overview', [
            'roads' => $roads,
            'resources' => self::RESOURCES,
            'stats' => [
                'roads' => TollRoad::query()->count(),
                'gates' => TollGate::query()->count(),
                'connections' => TollConnection::query()->count(),
                'tariffs' => TollTariff::query()->count(),
                'locations' => Location::query()->count(),
                'vehicles' => VehicleClass::query()->count(),
                'routes' => TollRoute::query()->count(),
                'users' => User::query()->count(),
                'searches' => SearchHistory::query()->count(),
            ],
            'lastUpdated' => TollTariff::query()->max('updated_at'),
        ]);
    }

    public function index(Request $request, string $resource): View
    {
        $definition = $this->definition($resource);
        $model = $definition['model'];
        $search = trim($request->string('q')->toString());
        $sort = $request->string('sort')->toString();
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';
        $sort = in_array($sort, $definition['sortable'], true) ? $sort : 'id';

        $query = $model::query();
        $this->applySearch($query, $resource, $definition, $search);
        $this->applyFilters($query, $request, $resource);

        $records = $query->orderBy($sort, $direction)->paginate(15)->withQueryString();

        return view('admin.index', [
            'resource' => $resource,
            'definition' => $definition,
            'resources' => self::RESOURCES,
            'fieldOptions' => $this->fieldOptions($definition),
            'records' => $records,
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
            'filters' => [
                'road' => $request->integer('road'),
                'class' => $request->integer('class'),
                'demo' => $request->string('demo')->toString(),
            ],
            'filterRoads' => TollRoad::query()->orderBy('name')->pluck('name', 'id'),
            'filterClasses' => VehicleClass::query()->orderBy('code')->pluck('name', 'id'),
        ]);
    }

    public function create(string $resource): View
    {
        $definition = $this->definition($resource);

        return view('admin.form', [
            'resource' => $resource,
            'definition' => $definition,
            'resources' => self::RESOURCES,
            'fieldOptions' => $this->fieldOptions($definition),
            'record' => null,
            'action' => route('admin.store', $resource),
            'method' => 'POST',
        ]);
    }

    public function edit(string $resource, int $record): View
    {
        $definition = $this->definition($resource);
        $model = $definition['model'];
        $modelRecord = $model::query()->findOrFail($record);

        return view('admin.form', [
            'resource' => $resource,
            'definition' => $definition,
            'resources' => self::RESOURCES,
            'fieldOptions' => $this->fieldOptions($definition),
            'record' => $modelRecord,
            'action' => route('admin.update', [$resource, $modelRecord->getKey()]),
            'method' => 'PUT',
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $definition = $this->definition($resource);
        $validated = $request->validate($this->rules($definition, $request, true, $resource));

        $modelClass = $definition['model'];
        $modelClass::query()->create($this->clean($validated));

        return redirect()->route('admin.index', $resource)->with('status', 'Data berhasil ditambahkan.');
    }

    public function update(Request $request, string $resource, int $record): RedirectResponse
    {
        $definition = $this->definition($resource);
        $modelClass = $definition['model'];
        $model = $modelClass::query()->findOrFail($record);
        $validated = $request->validate($this->rules($definition, $request, false, $resource, $record));
        $model->update($this->clean($validated));

        return redirect()->route('admin.index', $resource)->with('status', 'Perubahan berhasil disimpan.');
    }

    public function destroy(Request $request, string $resource, int $record): RedirectResponse
    {
        $definition = $this->definition($resource);
        $modelClass = $definition['model'];
        $model = $modelClass::query()->findOrFail($record);
        abort_if($model instanceof User && $model->is($request->user()), 422, 'Akun yang sedang digunakan tidak dapat dihapus.');

        try {
            $model->delete();
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            return redirect()->route('admin.index', $resource)
                ->withErrors(['record' => 'Data ini masih dipakai oleh data perjalanan lain, jadi belum bisa dihapus.']);
        }

        return redirect()->route('admin.index', $resource)->with('status', 'Data berhasil dihapus.');
    }

    /** @param array{title:string, model:class-string<Model>, search:array<int,string>, sortable:array<int,string>, fields:array<string, array{label:string, rule:string, type?:string, options?:string, default?:string}>} $definition */
    private function applySearch(Builder $query, string $resource, array $definition, string $search): void
    {
        if ($search === '') {
            return;
        }

        $term = '%'.$search.'%';
        $query->where(function (Builder $query) use ($term, $resource, $definition): void {
            foreach ($definition['search'] as $field) {
                if ($resource === 'tariffs' && $field === 'amount') {
                    $query->orWhereRaw('CAST(amount AS CHAR) LIKE ?', [$term]);

                    continue;
                }

                $query->orWhere($field, 'like', $term);
            }

            if ($resource === 'connections') {
                $query->orWhereHas('road', fn (Builder $query) => $query->where('name', 'like', $term))
                    ->orWhereHas('entryGate', fn (Builder $query) => $query->where('name', 'like', $term))
                    ->orWhereHas('exitGate', fn (Builder $query) => $query->where('name', 'like', $term));
            }

            if ($resource === 'toll-gates') {
                $query->orWhereHas('location', fn (Builder $query) => $query->where('name', 'like', $term))
                    ->orWhereHas('road', fn (Builder $query) => $query->where('name', 'like', $term));
            }

            if ($resource === 'tariffs') {
                $query->orWhereHas('connection.road', fn (Builder $query) => $query->where('name', 'like', $term));
            }
        });
    }

    private function applyFilters(Builder $query, Request $request, string $resource): void
    {
        $roadId = $request->integer('road');
        if ($roadId !== 0 && in_array($resource, ['connections', 'toll-gates'], true)) {
            $query->where('toll_road_id', $roadId);
        }

        if ($roadId !== 0 && $resource === 'tariffs') {
            $query->whereHas('connection', fn (Builder $query) => $query->where('toll_road_id', $roadId));
        }

        $classId = $request->integer('class');
        if ($classId !== 0 && $resource === 'tariffs') {
            $query->where('vehicle_class_id', $classId);
        }

        $demo = $request->string('demo')->toString();
        if (in_array($demo, ['0', '1'], true)) {
            if (in_array($resource, ['toll-roads', 'tariffs'], true)) {
                $query->where('is_demo', $demo === '1');
            }
        }
    }

    /** @param array{title:string, model:class-string<Model>, search:array<int,string>, sortable:array<int,string>, fields:array<string, array{label:string, rule:string, type?:string, options?:string, default?:string}>} $definition
     * @return array<string, mixed>
     */
    private function fieldOptions(array $definition): array
    {
        $options = [
            'boolean' => collect(['1' => 'Ya', '0' => 'Tidak']),
            'roles' => collect(['user' => 'Pengguna', 'admin' => 'Admin']),
            'locations' => Location::query()->orderBy('name')->get()->mapWithKeys(fn (Location $location): array => [$location->id => $location->name.($location->province ? ', '.$location->province : '')]),
            'roads' => TollRoad::query()->orderBy('name')->pluck('name', 'id'),
            'classes' => VehicleClass::query()->orderBy('code')->pluck('name', 'id'),
            'gates' => TollGate::query()->with('location')->orderBy('name')->get()->mapWithKeys(fn (TollGate $gate): array => [$gate->id => $gate->name.' · '.$gate->location->name]),
            'connections' => TollConnection::query()->with(['entryGate', 'exitGate', 'road'])->get()->mapWithKeys(fn (TollConnection $connection): array => [$connection->id => $connection->road->name.' · '.$connection->entryGate->name.' → '.$connection->exitGate->name]),
            'routes' => TollRoute::query()->with(['origin', 'destination'])->get()->mapWithKeys(fn (TollRoute $route): array => [$route->id => $route->name.' · '.$route->origin->name.' → '.$route->destination->name]),
        ];

        return collect($definition['fields'])
            ->filter(fn (array $field): bool => isset($field['options']))
            ->mapWithKeys(fn (array $field, string $key): array => [$key => $options[$field['options']]])
            ->all();
    }

    /** @param array{title:string, model:class-string<Model>, search:array<int,string>, sortable:array<int,string>, fields:array<string, array{label:string, rule:string, type?:string, options?:string, default?:string}>} $definition
     * @return array<string, mixed>
     */
    private function rules(array $definition, Request $request, bool $creating, string $resource, ?int $recordId = null): array
    {
        $rules = [];
        foreach ($definition['fields'] as $field => $details) {
            if ($field === 'password') {
                if (! $creating && $request->string('password')->isEmpty()) {
                    continue;
                }
                if ($creating) {
                    $rules[$field] = 'required|string|min:8';

                    continue;
                }
            }
            $rules[$field] = $details['rule'];
        }

        $uniqueRule = match (true) {
            $resource === 'vehicle-classes' => Rule::unique('vehicle_classes', 'code'),
            $resource === 'connections' => Rule::unique('toll_connections', 'entry_gate_id')
                ->where('exit_gate_id', $request->input('exit_gate_id')),
            $resource === 'tariffs' => Rule::unique('toll_tariffs', 'valid_from')
                ->where('toll_connection_id', $request->input('toll_connection_id'))
                ->where('vehicle_class_id', $request->input('vehicle_class_id')),
            $resource === 'route-details' => Rule::unique('route_details', 'sequence')
                ->where('route_id', $request->input('route_id')),
            default => null,
        };

        if (isset($rules['email'])) {
            $rules['email'] = [...explode('|', $rules['email']), Rule::unique('users', 'email')->ignore($recordId)];
        }

        if ($uniqueRule !== null) {
            $uniqueField = match ($resource) {
                'vehicle-classes' => 'code',
                'connections' => 'entry_gate_id',
                'tariffs' => 'valid_from',
                'route-details' => 'sequence',
            };
            $uniqueRule->ignore($recordId);
            $rules[$uniqueField] = [...explode('|', $rules[$uniqueField]), $uniqueRule];
        }

        if ($resource === 'connections') {
            $tollRoadId = $request->integer('toll_road_id');
            foreach (['entry_gate_id', 'exit_gate_id'] as $gateField) {
                $gateRules = is_array($rules[$gateField]) ? $rules[$gateField] : explode('|', $rules[$gateField]);
                $rules[$gateField] = array_values(array_filter(
                    $gateRules,
                    fn (mixed $rule): bool => ! (is_string($rule) && str_starts_with($rule, 'exists:')),
                ));
                $rules[$gateField][] = Rule::exists('toll_gates', 'id')->where('toll_road_id', $tollRoadId);
            }
        }

        return $rules;
    }

    /** @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    private function clean(array $validated): array
    {
        if (isset($validated['password']) && $validated['password'] === '') {
            unset($validated['password']);
        }

        return $validated;
    }

    /** @return array{title:string, model:class-string<Model>, search:array<int,string>, sortable:array<int,string>, fields:array<string, array{label:string, rule:string, type?:string, options?:string, default?:string}>} */
    private function definition(string $resource): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);

        return self::RESOURCES[$resource];
    }
}
