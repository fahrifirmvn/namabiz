<?php

namespace App\Http\Controllers;

use App\Models\SavedSupplier;
use App\Models\Supplier;
use App\Support\SqlLike;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SavedSupplierController extends Controller
{
    /**
     * Display the user's saved suppliers.
     */
    public function index(Request $request): View
    {
        $query = $request->user()->savedSuppliers()
            ->with('supplier')
            ->latest();

        if ($request->filled('q') && is_string($request->query('q'))) {
            $pattern = SqlLike::pattern($request->query('q'));
            if ($pattern !== null) {
                $query->whereHas('supplier', function ($q) use ($pattern) {
                    $q->where('name', 'like', $pattern)
                        ->orWhere('industry_category', 'like', $pattern)
                        ->orWhere('city', 'like', $pattern)
                        ->orWhere('country', 'like', $pattern);
                });
            }
        }

        $savedSuppliers = $query->paginate(12)->withQueryString();

        $currentSupplierIds = $savedSuppliers->pluck('supplier_id')->filter()->unique()->values()->toArray();

        return view('saved-suppliers.index', compact('savedSuppliers', 'currentSupplierIds'));
    }

    /**
     * Toggle bookmark/saved status of a supplier.
     */
    public function toggle(Supplier $supplier): RedirectResponse
    {
        $existing = SavedSupplier::where('user_id', Auth::id())
            ->where('supplier_id', $supplier->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $message = "Pemasok '{$supplier->name}' dihapus dari daftar tersimpan.";
        } else {
            SavedSupplier::create([
                'user_id' => Auth::id(),
                'supplier_id' => $supplier->id,
            ]);
            $message = "Pemasok '{$supplier->name}' berhasil disimpan ke daftar Anda.";
        }

        return back()->with('success', $message);
    }

    /**
     * Remove a saved supplier directly.
     */
    public function destroy(SavedSupplier $savedSupplier): RedirectResponse
    {
        if ($savedSupplier->user_id !== Auth::id()) {
            abort(403, 'Akses tidak sah ke data simpan.');
        }

        $name = $savedSupplier->supplier->name ?? 'Pemasok';
        $savedSupplier->delete();

        return back()->with('success', "Pemasok '{$name}' telah dihapus dari daftar tersimpan.");
    }
}
