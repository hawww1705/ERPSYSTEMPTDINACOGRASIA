<?php

namespace App\Services;

use App\Models\Bom;
use App\Models\BomItem;
use App\Models\Material;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class BomService
{
    public function save(array $data, ?Bom $bom = null): Bom
    {
        return DB::transaction(function () use ($data, $bom) {
            $isNew = $bom === null;

            $product = Product::findOrFail($data['product_id']);
            $yield = max(1, (float) $data['batch_yield']);
            $laborCost = (float) ($data['labor_cost'] ?? 0);
            $overheadCost = (float) ($data['overhead_cost'] ?? 0);

            if ($isNew) {
                $code = $data['code'] ?? ('BOM-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $product->sku), 0, 8)) . '-' . strtoupper(str_replace('.', '', $data['version'] ?? 'V10')));
                if (Bom::where('code', $code)->exists()) {
                    $code .= '-' . rand(10, 99);
                }
                $bom = new Bom(['code' => $code]);
            }

            $bom->fill([
                'product_id' => $product->id,
                'version' => $data['version'] ?? 'v1.0',
                'batch_yield' => $yield,
                'labor_cost' => $laborCost,
                'overhead_cost' => $overheadCost,
                'status' => $data['status'] ?? 'Aktif',
                'effective_date' => $data['effective_date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);
            $bom->save();

            $bom->items()->delete();
            $materialTotal = 0;

            foreach ($data['items'] as $row) {
                if (empty($row['material_id']) || (float) ($row['quantity'] ?? 0) <= 0) {
                    continue;
                }
                $material = Material::findOrFail($row['material_id']);
                $qty = (float) $row['quantity'];
                $unitCost = isset($row['unit_cost']) && $row['unit_cost'] !== ''
                    ? (float) $row['unit_cost']
                    : (float) $material->unit_cost;
                $subtotal = round($qty * $unitCost, 2);
                $materialTotal += $subtotal;

                BomItem::create([
                    'bom_id' => $bom->id,
                    'material_id' => $material->id,
                    'quantity' => $qty,
                    'unit_cost_snapshot' => $unitCost,
                    'subtotal_cost' => $subtotal,
                    'notes' => $row['notes'] ?? null,
                ]);
            }

            $hppPerUnit = round(($materialTotal + $laborCost + $overheadCost) / $yield, 2);
            $bom->update([
                'material_cost_total' => $materialTotal,
                'hpp_per_unit' => $hppPerUnit,
            ]);

            if ($bom->status === 'Aktif') {
                Bom::where('product_id', $product->id)
                    ->where('id', '!=', $bom->id)
                    ->where('status', 'Aktif')
                    ->update(['status' => 'Arsip']);

                $product->update(['hpp_cost' => $hppPerUnit]);
            }

            ActivityLogger::log(
                'Formula / BOM',
                $isNew ? 'Buat BOM' : 'Ubah BOM',
                "Formula {$bom->code} ({$bom->version}) untuk {$product->name} — HPP otomatis Rp " . number_format($hppPerUnit, 0, ',', '.'),
                $bom->code
            );

            return $bom->fresh(['product', 'items.material.unit']);
        });
    }
}
