<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\StockCard;
use App\Models\StockTransfer;
use Illuminate\View\View;

class DocumentReportController extends Controller
{
    /**
     * Menampilkan riwayat invoice supplier dan dokumen transfer dalam cakupan akses pengguna.
     */
    public function index(): View
    {
        $invoices = Purchase::with(['supplier', 'store', 'recorder'])
            ->withCount([
                'returns as active_returns_count' => fn ($query) => $query->whereIn('status', ['pending', 'approved']),
            ])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'invoice_page');

        $transfers = StockTransfer::with(['fromStore', 'toStore', 'product', 'requester', 'approver'])
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'transfer_page');

        $stockCards = StockCard::with(['product', 'store'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'stock_card_page');

        return view('reports.documents', compact('invoices', 'transfers', 'stockCards'));
    }
}
