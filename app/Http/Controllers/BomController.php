<?php

namespace App\Http\Controllers;

use App\Http\Requests\BomRequest;
use App\Models\Bom;
use App\Models\Material;
use App\Models\Product;
use App\Services\BomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BomController extends Controller
{
    public function __construct(
        protected BomService $bomService
    ) {}

    public function index(Request $request): View
    {
        $query = Bom::with(['product.unit', 'items.material.unit']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('code', 'like', "%{$search}%")
                ->orWhereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('brand', 'like', "%{$search}%"));
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $boms = $query->orderByRaw("CASE status WHEN 'Aktif' THEN 1 WHEN 'Draft' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'active_count' => Bom::where('status', 'Aktif')->count(),
            'avg_hpp' => (float) Bom::where('status', 'Aktif')->avg('hpp_per_unit'),
            'total_versions' => Bom::count(),
        ];

        return view('bom.index', compact('boms', 'stats'));
    }

    public function create(): View
    {
        $products = Product::orderBy('brand')->orderBy('name')->get();
        $materials = Material::with('unit')->orderBy('type')->orderBy('name')->get();
        $bom = null;

        return view('bom.form', compact('products', 'materials', 'bom'));
    }

    public function store(BomRequest $request): RedirectResponse
    {
        $bom = $this->bomService->save($request->validated());

        return redirect()->route('bom.show', $bom)
            ->with('toast_success', "Formula {$bom->code} berhasil disimpan. HPP per unit: Rp " . number_format((float) $bom->hpp_per_unit, 0, ',', '.'));
    }

    public function show(Bom $bom): View
    {
        $bom->load(['product.unit', 'items.material.unit']);
        $otherVersions = Bom::where('product_id', $bom->product_id)
            ->where('id', '!=', $bom->id)
            ->latest()
            ->get();

        return view('bom.show', compact('bom', 'otherVersions'));
    }

    public function edit(Bom $bom): View
    {
        $bom->load('items.material');
        $products = Product::orderBy('brand')->orderBy('name')->get();
        $materials = Material::with('unit')->orderBy('type')->orderBy('name')->get();

        return view('bom.form', compact('products', 'materials', 'bom'));
    }

    public function update(BomRequest $request, Bom $bom): RedirectResponse
    {
        $bom = $this->bomService->save($request->validated(), $bom);

        return redirect()->route('bom.show', $bom)
            ->with('toast_success', "Formula {$bom->code} diperbarui. HPP/unit otomatis: Rp " . number_format((float) $bom->hpp_per_unit, 0, ',', '.'));
    }

    public function destroy(Bom $bom): RedirectResponse
    {
        $code = $bom->code;
        $bom->delete();

        return redirect()->route('bom.index')
            ->with('toast_success', "Formula {$code} berhasil dihapus.");
    }
}
