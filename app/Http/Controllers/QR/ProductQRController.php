<?php

namespace App\Http\Controllers\QR;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ProductQRController extends Controller
{
    /** Build the signed URL payload for a product */
    protected function buildVerifyUrl(Product $product): string
    {
        // Ensure secret exists
        if (empty($product->qr_secret)) {
            $product->qr_secret = Str::lower(Str::random(32));
            $product->save();
        }

        // Signature = HMAC(product_id) with per-product secret
        $sig = hash_hmac('sha256', (string)$product->product_id, $product->qr_secret);

        // Public verify URL e.g. /qr/verify?pid=123&sig=abc...
        return URL::to('/qr/verify') . '?pid=' . $product->product_id . '&sig=' . $sig;
    }

    /** GET /qr/product/{product}/image — returns a PNG QR (use in back office or print) */
    public function image(Product $product)
    {
        $url = $this->buildVerifyUrl($product);

        // Generate QR PNG (300px)
        $png = \QrCode::format('png')->size(300)->margin(1)->generate($url);

        return response($png)->header('Content-Type', 'image/png');
    }

    /** POST /qr/product/{product}/regenerate — rotates secret (invalidates old QRs) */
    public function regenerate(Product $product)
    {
        $product->qr_secret = Str::lower(Str::random(32));
        $product->save();

        return back()->with('success', 'QR secret regenerated. All old QR codes are now invalid.');
    }

    /** POST /qr/product/{product}/revoke — marks this product as revoked */
    public function revoke(Product $product, Request $request)
    {
        $product->qr_revoked = true;
        $product->save();

        return back()->with('success', 'QR revoked for this product.');
    }

    /** GET /qr/verify?pid=...&sig=... — public scan page */
    public function verify(Request $request)
    {
        $pid = (int)$request->query('pid');
        $sig = (string)$request->query('sig', '');

        $product = Product::query()->where('product_id', $pid)->first();

        $isValid = false;
        $reason  = null;

        if (!$product) {
            $reason = 'not_found';
        } elseif ($product->qr_revoked) {
            $reason = 'revoked';
        } elseif (empty($product->qr_secret)) {
            $reason = 'no_secret';
        } else {
            $expected = hash_hmac('sha256', (string)$product->product_id, $product->qr_secret);
            // timing-safe compare
            $isValid = hash_equals($expected, $sig);
            if (!$isValid) {
                $reason = 'bad_signature';
            }
        }

        return view('qr.verify', [
            'isValid' => $isValid,
            'reason'  => $reason,
            'product' => $product,
        ]);
    }
}
