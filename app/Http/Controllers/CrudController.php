<?php

namespace App\Http\Controllers;

use App\Http\Requests\CrudFormRequest;
use App\Services\ActivityLogger;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CrudController extends Controller
{
    public function __construct(
        protected DocumentNumberService $docNumber
    ) {}

    protected function resolveConfig(string $resource): array
    {
        $config = config("erp_resources.{$resource}");
        abort_unless($config, 404, 'Resource konfigurasi tidak ditemukan.');
        return $config;
    }

    public function index(Request $request, string $resource): View
    {
        $config = $this->resolveConfig($resource);
        $modelClass = $config['model'];

        $query = $modelClass::query()->with($config['with'] ?? []);

        // Global search on configured searchable columns
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($config, $search) {
                foreach ($config['searchable'] ?? [] as $col) {
                    $q->orWhere($col, 'like', "%{$search}%");
                }
            });
        }

        // Dynamic filter dropdowns
        foreach ($config['filters'] ?? [] as $filterKey => $filterDef) {
            if ($val = $request->query('filter_' . $filterKey)) {
                $query->where($filterKey, $val);
            }
        }

        // Sorting
        $sortField = $request->query('sort', $config['default_sort']['field'] ?? 'id');
        $sortDir = $request->query('dir', $config['default_sort']['direction'] ?? 'desc');
        $allowedSorts = collect($config['columns'])->where('sortable', true)->pluck('key')->push('id')->all();
        if (! in_array($sortField, $allowedSorts, true)) {
            $sortField = $config['default_sort']['field'] ?? 'id';
        }
        $sortDir = strtolower($sortDir) === 'asc' ? 'asc' : 'desc';

        $records = $query->orderBy($sortField, $sortDir)->paginate(12)->withQueryString();
        $totalCount = $modelClass::count();

        return view('crud.index', compact(
            'resource',
            'config',
            'records',
            'totalCount',
            'sortField',
            'sortDir'
        ));
    }

    public function create(string $resource): View
    {
        $config = $this->resolveConfig($resource);
        $record = null;
        $relationOptions = $this->loadRelationOptions($config);

        return view('crud.form', compact('resource', 'config', 'record', 'relationOptions'));
    }

    public function store(CrudFormRequest $request, string $resource): RedirectResponse
    {
        $config = $this->resolveConfig($resource);
        $modelClass = $config['model'];
        $data = $request->validated();

        if (! empty($config['auto_number'])) {
            $numField = $config['auto_number']['field'];
            if (empty($data[$numField])) {
                $data[$numField] = $this->docNumber->next($config['auto_number']['code']);
            }
        }

        if ($resource === 'purchase-requests') {
            $data['requested_by'] = Auth::id();
        }

        $record = $modelClass::create($data);

        ActivityLogger::log(
            $config['group'] ?? 'Master Data',
            'Tambah ' . $config['singular'],
            "Menambahkan {$config['singular']} baru: " . ($record->name ?? $record->pr_number ?? ('#' . $record->id)),
            $record->sku ?? $record->code ?? $record->pr_number ?? null
        );

        return redirect()->route('crud.index', $resource)
            ->with('toast_success', $config['singular'] . ' berhasil ditambahkan.');
    }

    public function edit(string $resource, int $id): View
    {
        $config = $this->resolveConfig($resource);
        $modelClass = $config['model'];
        $record = $modelClass::findOrFail($id);
        $relationOptions = $this->loadRelationOptions($config);

        return view('crud.form', compact('resource', 'config', 'record', 'relationOptions'));
    }

    public function update(CrudFormRequest $request, string $resource, int $id): RedirectResponse
    {
        $config = $this->resolveConfig($resource);
        $modelClass = $config['model'];
        $record = $modelClass::findOrFail($id);
        $record->update($request->validated());

        ActivityLogger::log(
            $config['group'] ?? 'Master Data',
            'Ubah ' . $config['singular'],
            "Memperbarui data {$config['singular']}: " . ($record->name ?? $record->pr_number ?? ('#' . $record->id)),
            $record->sku ?? $record->code ?? $record->pr_number ?? null
        );

        return redirect()->route('crud.index', $resource)
            ->with('toast_success', $config['singular'] . ' berhasil diperbarui.');
    }

    public function destroy(string $resource, int $id): RedirectResponse
    {
        $config = $this->resolveConfig($resource);
        $modelClass = $config['model'];
        $record = $modelClass::findOrFail($id);

        try {
            $label = $record->name ?? $record->pr_number ?? ('#' . $record->id);
            $record->delete();
            ActivityLogger::log($config['group'] ?? 'Master Data', 'Hapus ' . $config['singular'], "Menghapus {$config['singular']}: {$label}");

            return redirect()->route('crud.index', $resource)
                ->with('toast_success', $config['singular'] . ' berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->route('crud.index', $resource)
                ->with('toast_error', $config['singular'] . ' tidak dapat dihapus karena masih digunakan pada transaksi terkait.');
        }
    }

    protected function loadRelationOptions(array $config): array
    {
        $options = [];
        foreach ($config['fields'] as $field) {
            if (($field['type'] ?? '') === 'relation' && ! empty($field['relation_model'])) {
                $relModel = $field['relation_model'];
                $labelCol = $field['option_label'] ?? 'name';
                $options[$field['name']] = $relModel::orderBy($labelCol)->pluck($labelCol, 'id')->toArray();
            }
        }
        return $options;
    }
}
