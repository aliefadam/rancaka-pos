<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\StockOpnameStatus;
use App\Http\Controllers\Controller;
use App\Models\RawMaterial;
use App\Models\StockOpnameItem;
use App\Services\StockMovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RawMaterialController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $rawMaterials = RawMaterial::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->when($search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($status, fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->get();

        return Inertia::render('Tenant/RawMaterials/Index', [
            'rawMaterials' => $rawMaterials,
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $validated['average_cost'] = (float) ($validated['average_cost'] ?? 0);
        if ((float) ($validated['stock'] ?? 0) > 0) {
            $validated['opening_cost_confirmed_at'] = now();
            $validated['opening_cost_confirmed_by'] = $request->user()->id;
        }

        DB::transaction(function () use ($request, $validated) {
            $rawMaterial = $request->user()->tenant->rawMaterials()->create($validated);
            StockMovementService::logOpening($rawMaterial, $request->user()->id);
        });

        return redirect()->route('tenant.raw-materials.index')->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function update(Request $request, RawMaterial $rawMaterial): RedirectResponse
    {
        $this->authorizeTenant($request, $rawMaterial);

        $validated = $this->validated($request, $rawMaterial);

        if ((float) ($validated['stock'] ?? $rawMaterial->stock) !== (float) $rawMaterial->stock && $this->isInActiveOpname($rawMaterial)) {
            throw ValidationException::withMessages(['stock' => 'Stok tidak dapat diubah dari data toko selama cek stok aktif. Gunakan transaksi atau selesaikan sesi opname.']);
        }

        if ($rawMaterial->opening_cost_confirmed_at) {
            unset($validated['average_cost']);
        } else {
            $validated['average_cost'] = (float) ($validated['average_cost'] ?? 0);
            if ((float) ($validated['stock'] ?? 0) > 0) {
                $validated['opening_cost_confirmed_at'] = now();
                $validated['opening_cost_confirmed_by'] = $request->user()->id;
            }
        }

        DB::transaction(function () use ($request, $rawMaterial, $validated) {
            $rawMaterial = RawMaterial::lockForUpdate()->findOrFail($rawMaterial->id);
            $stockBefore = (float) $rawMaterial->stock;
            $costBefore = (float) $rawMaterial->average_cost;
            $rawMaterial->update($validated);
            StockMovementService::logManualEdit($rawMaterial, $stockBefore, $costBefore, $request->user()->id);
        });

        return redirect()->route('tenant.raw-materials.index')->with('success', 'Bahan baku berhasil diperbarui.');
    }

    public function destroy(Request $request, RawMaterial $rawMaterial): RedirectResponse
    {
        $this->authorizeTenant($request, $rawMaterial);

        if ($this->isInActiveOpname($rawMaterial)) {
            throw ValidationException::withMessages(['raw_material' => 'Bahan baku tidak dapat dihapus karena masih termasuk dalam cek stok aktif.']);
        }

        $rawMaterial->delete();

        return redirect()->route('tenant.raw-materials.index')->with('success', 'Bahan baku berhasil dihapus.');
    }

    private function authorizeTenant(Request $request, RawMaterial $rawMaterial): void
    {
        abort_unless($rawMaterial->tenant_id === $request->user()->tenant_id, 403);
    }

    private function isInActiveOpname(RawMaterial $rawMaterial): bool
    {
        return StockOpnameItem::query()
            ->where('stockable_type', $rawMaterial->getMorphClass())
            ->where('stockable_id', $rawMaterial->id)
            ->whereHas('stockOpname', fn ($query) => $query->whereIn('status', [
                StockOpnameStatus::Draft,
                StockOpnameStatus::Counting,
                StockOpnameStatus::Submitted,
            ]))->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?RawMaterial $rawMaterial = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('raw_materials', 'name')
                    ->where('tenant_id', $request->user()->tenant_id)
                    ->ignore($rawMaterial?->id),
            ],
            'unit' => ['required', 'string', 'max:50'],
            'stock' => ['nullable', 'numeric', 'min:0'],
            'average_cost' => [
                Rule::requiredIf(
                    ! $rawMaterial?->opening_cost_confirmed_at
                    && (float) $request->input('stock', 0) > 0
                ),
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999',
            ],
            'is_active' => ['boolean'],
        ], [
            'average_cost.required' => 'Modal per item awal wajib diisi jika stok bahan baku lebih dari 0.',
        ], [
            'average_cost' => 'Modal per item awal',
        ]);
    }
}
