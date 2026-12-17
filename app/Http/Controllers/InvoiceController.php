<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Response;

/** PDF d'une facture pour le client (lien signé). */
class InvoiceController extends Controller
{
    public function pdf(Invoice $invoice): Response
    {
        abort_if($invoice->isDraft(), 404);

        return $invoice->load('payments', 'estimate')->pdf()->download($invoice->fileName());
    }
}
