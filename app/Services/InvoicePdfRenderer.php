<?php

namespace App\Services;

use App\Models\CombinedOrder;
use App\Models\Upload;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;

class InvoicePdfRenderer
{
    public function localLogo($uploadId): string
    {
        $fallback = public_path('assets/img/placeholder.jpg');
        $upload = $uploadId ? Upload::find($uploadId) : null;
        if (!$upload || $upload->external_link || !$upload->file_name) {
            return $fallback;
        }
        $root = realpath(public_path());
        $path = realpath(public_path($upload->file_name));
        if ($root === false || $path === false || !is_file($path)) {
            return $fallback;
        }
        $prefix = rtrim(str_replace('\\', '/', $root), '/').'/';
        $normalized = str_replace('\\', '/', $path);
        $inside = DIRECTORY_SEPARATOR === '\\'
            ? strncasecmp($normalized, $prefix, strlen($prefix)) === 0
            : str_starts_with($normalized, $prefix);

        return $inside ? $path : $fallback;
    }

    public function download(CombinedOrder $order, string $view, string $filename): Response
    {
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot(public_path());
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view($view, compact('order'))->render());
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        $response = new Response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition('attachment', $filename));

        return $response;
    }
}
