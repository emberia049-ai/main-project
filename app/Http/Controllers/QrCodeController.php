<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductSellerMap;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeController extends Controller
{
    public function productSkin(Request $request, string $slug, string $token)
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('approved', 1)
            ->where('published', 1)
            ->firstOrFail();

        $map = ProductSellerMap::resolveByCartSkin($token);
        if (!$map || (int) $map->product_id !== (int) $product->id) {
            abort(404);
        }

        $skinSegment = $map->encrypted_hash ?: $map->original_skin;
        $url = route('product.skin_url', [$product->slug, $skinSegment]);

        $format = $request->query('format', 'png');
        if ($format === 'svg') {
            return response(QrCode::format('svg')->size(280)->generate($url))
                ->header('Content-Type', 'image/svg+xml');
        }

        return response(QrCode::format('png')->size(280)->generate($url))
            ->header('Content-Type', 'image/png');
    }
}