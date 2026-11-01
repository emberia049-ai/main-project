<?php

namespace App\Http\Controllers\Api\V2;

use App\Services\InvoicePdfRenderer;
use App\Services\OrderDocumentAccess;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function invoice_download($id, OrderDocumentAccess $documents, InvoicePdfRenderer $pdf): Response
    {
        $order = $documents->apiOrder(request()->user(), $id);

        return $pdf->download($order, 'backend.invoices.invoice', 'order-'.preg_replace('/[^A-Za-z0-9_.-]/', '_', $order->orders->first()->code).'.pdf');
    }
}
