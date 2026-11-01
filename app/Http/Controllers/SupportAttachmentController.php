<?php

namespace App\Http\Controllers;

use App\Services\SupportAttachments;
use App\Services\SupportTicketAccess;
use Illuminate\Http\Request;

class SupportAttachmentController extends Controller
{
    public function download(Request $request, $ticket, $attachment, SupportTicketAccess $access, SupportAttachments $files)
    {
        $ticket = $access->readable($request->user(),$ticket);
        return $files->download($ticket,$attachment);
    }
}
