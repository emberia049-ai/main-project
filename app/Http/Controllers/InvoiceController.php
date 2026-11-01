<?php

namespace App\Http\Controllers;

use App\Services\InvoicePdfRenderer;
use App\Services\OrderDocumentAccess;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function invoice_download($id, OrderDocumentAccess $documents, InvoicePdfRenderer $pdf): Response
    {
        $order = $documents->combined(request()->user(), $id);

        return $pdf->download($order, 'backend.invoices.invoice', 'order-BH000'.$order->id.'.pdf');
    }
}
