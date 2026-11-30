<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function show(Supplier $supplier): View
    {
        $supplier->load(['documents', 'certifications.certification']);

        $isSaved = auth()->check()
            && $supplier->savedBy()->where('user_id', auth()->id())->exists();

        $similarSuppliers = Supplier::with('certifications.certification')
            ->where('industry_category', $supplier->industry_category)
            ->where('id', '!=', $supplier->id)
            ->limit(3)
            ->get();

        $recentIds = array_values(array_unique(array_merge(
            [$supplier->id],
            array_map('intval', (array) session()->get('recently_viewed_suppliers', []))
        )));
        session()->put('recently_viewed_suppliers', array_slice($recentIds, 0, 6));

        return view('suppliers.show', compact('supplier', 'isSaved', 'similarSuppliers'));
    }
}
