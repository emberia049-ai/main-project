<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BrandPartnerPortal
{
    public function products(int $brandId, string $search): array
    {
        $query = DB::table('products')->where('user_id', $brandId)->orderByDesc('id');
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return $query->get()->map(fn ($row) => $this->productRow($row))->all();
    }

    public function createProduct(int $brandId, string $name, string $unit, ?string $description): int
    {
        $name = trim($name);
        $unit = trim($unit);
        $description = trim((string) $description);
        if ($name === '' || strlen($name) > 200 || $unit === '' || strlen($unit) > 50 || strlen($description) > 2000) {
            throw ValidationException::withMessages(['product' => 'Enter a product name and unit.']);
        }

        $stamp = now();
        $id = DB::table('products')->insertGetId([
            'name' => $name,
            'slug' => Str::slug($name).'-'.strtolower(Str::random(8)),
            'unit' => $unit,
            'description' => $description !== '' ? $description : null,
            'user_id' => $brandId,
            'added_by' => 'seller',
            'unit_price' => 0,
            'approved' => 0,
            'published' => 0,
            'auction_product' => 0,
            'digital' => 0,
            'wholesale_product' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $this->writeTranslation($id, $name, $unit, $description);

        return $id;
    }

    public function attributes(int $brandId, int $productId): array
    {
        $row = $this->ownedProduct($brandId, $productId);

        return $this->productRow($row);
    }

    public function updateAttributes(int $brandId, int $productId, string $name, string $unit, ?string $description, $categoryId): void
    {
        $row = $this->ownedProduct($brandId, $productId);
        $name = trim($name);
        $unit = trim($unit);
        $description = trim((string) $description);
        if ($name === '' || strlen($name) > 200 || $unit === '' || strlen($unit) > 50 || strlen($description) > 2000) {
            throw ValidationException::withMessages(['product' => 'Enter a product name and unit.']);
        }
        $category = $categoryId === null || $categoryId === '' ? null : (int) $categoryId;
        if ($category !== null && ! DB::table('categories')->where('id', $category)->exists()) {
            throw ValidationException::withMessages(['category' => 'Choose a valid category.']);
        }

        DB::table('products')->where('id', $row->id)->update([
            'name' => $name,
            'unit' => $unit,
            'description' => $description !== '' ? $description : null,
            'category_id' => $category,
            'approved' => 0,
            'published' => 0,
            'updated_at' => now(),
        ]);
        $this->writeTranslation($row->id, $name, $unit, $description);
    }

    public function inquiries(int $brandId, string $search): array
    {
        return $this->inquiryQuery($brandId, $search)->get()->map(fn ($row) => $this->inquiryRow($row))->all();
    }

    public function inquiry(int $brandId, int $inquiryId): array
    {
        $row = $this->inquiryQuery($brandId, '')->where('product_queries.id', $inquiryId)->first();
        abort_unless($row, 404);

        return $this->inquiryRow($row);
    }

    public function reply(int $brandId, int $inquiryId, string $reply): void
    {
        $row = $this->inquiryQuery($brandId, '')->where('product_queries.id', $inquiryId)->first();
        abort_unless($row, 404);
        if ($row->reply !== null && trim((string) $row->reply) !== '') {
            throw ValidationException::withMessages(['reply' => 'This inquiry already has a response.']);
        }
        $reply = trim($reply);
        if ($reply === '' || strlen($reply) > 2000) {
            throw ValidationException::withMessages(['reply' => 'Enter an inquiry response.']);
        }
        DB::table('product_queries')->where('id', $inquiryId)->update([
            'reply' => $reply,
            'updated_at' => now(),
        ]);
    }

    public function createInquiry(int $customerId, int $productId, $quantity, string $contact, string $requiredDate, ?string $note): int
    {
        $product = DB::table('products')
            ->join('users', 'users.id', '=', 'products.user_id')
            ->where('products.id', $productId)
            ->where('users.user_type', 'seller')
            ->where('users.seller_type', 'brand_partner')
            ->where('products.approved', 1)
            ->where('products.published', 1)
            ->select('products.id', 'products.user_id', 'products.name')
            ->first();
        if (! $product) {
            throw ValidationException::withMessages(['product' => 'This product is not open for a B2B inquiry.']);
        }
        $quantity = (int) $quantity;
        $contact = trim($contact);
        $requiredDate = trim($requiredDate);
        $note = trim((string) $note);
        if ($quantity < 1 || $quantity > 100000 || $contact === '' || strlen($contact) > 255 || $requiredDate === '' || strlen($note) > 2000) {
            throw ValidationException::withMessages(['inquiry' => 'Enter the inquiry quantity, contact, and required date.']);
        }
        if (strtotime($requiredDate) === false) {
            throw ValidationException::withMessages(['inquiry' => 'Enter the inquiry quantity, contact, and required date.']);
        }

        $question = "Quantity {$quantity}\nContact {$contact}\nRequired date {$requiredDate}\nNote ".($note !== '' ? $note : 'None');

        return DB::table('product_queries')->insertGetId([
            'customer_id' => $customerId,
            'seller_id' => $product->user_id,
            'product_id' => $product->id,
            'question' => $question,
            'reply' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function customerInquiry(int $customerId, int $inquiryId): array
    {
        $row = DB::table('product_queries')
            ->join('products', 'products.id', '=', 'product_queries.product_id')
            ->where('product_queries.id', $inquiryId)
            ->where('product_queries.customer_id', $customerId)
            ->select('product_queries.*', 'products.name as product_name')
            ->first();
        abort_unless($row, 404);

        return $this->inquiryRow($row);
    }

    public function activity(string $search): array
    {
        $query = DB::table('users')->where('user_type', 'seller')->where('seller_type', 'brand_partner')->orderByDesc('id');
        if ($search !== '') {
            $query->where(function ($inner) use ($search) {
                $inner->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return $query->get()->map(function ($user) {
            $products = DB::table('products')->where('user_id', $user->id)->count();
            $pending = DB::table('products')->where('user_id', $user->id)->where('approved', 0)->count();
            $inquiries = DB::table('product_queries')->where('seller_id', $user->id)->count();

            return [
                'id' => (int) $user->id,
                'label' => "Brand partner {$user->id} {$user->name} products {$products} pending {$pending} inquiries {$inquiries}",
            ];
        })->all();
    }

    public function adminInquiries(string $search): array
    {
        $query = DB::table('product_queries')
            ->join('products', 'products.id', '=', 'product_queries.product_id')
            ->join('users', 'users.id', '=', 'products.user_id')
            ->where('users.seller_type', 'brand_partner')
            ->select('product_queries.*', 'products.name as product_name', 'users.name as brand_name')
            ->orderByDesc('product_queries.id');
        if ($search !== '') {
            $query->where(function ($inner) use ($search) {
                $inner->where('products.name', 'like', '%'.$search.'%')
                    ->orWhere('users.name', 'like', '%'.$search.'%')
                    ->orWhere('product_queries.question', 'like', '%'.$search.'%');
            });
        }

        return $query->get()->map(function ($row) {
            $item = $this->inquiryRow($row);
            $item['label'] = "Brand inquiry {$row->id} {$row->brand_name} {$row->product_name} {$item['state']}";

            return $item;
        })->all();
    }

    public function adminInquiry(int $inquiryId): array
    {
        $row = DB::table('product_queries')
            ->join('products', 'products.id', '=', 'product_queries.product_id')
            ->join('users', 'users.id', '=', 'products.user_id')
            ->where('users.seller_type', 'brand_partner')
            ->where('product_queries.id', $inquiryId)
            ->select('product_queries.*', 'products.name as product_name', 'users.name as brand_name')
            ->first();
        abort_unless($row, 404);
        $item = $this->inquiryRow($row);
        $item['brand'] = $row->brand_name;
        $item['brandLabel'] = 'Brand '.$row->brand_name;

        return $item;
    }

    private function ownedProduct(int $brandId, int $productId): object
    {
        $row = DB::table('products')->where('id', $productId)->where('user_id', $brandId)->first();
        abort_unless($row, 404);

        return $row;
    }

    private function inquiryQuery(int $brandId, string $search)
    {
        $query = DB::table('product_queries')
            ->join('products', 'products.id', '=', 'product_queries.product_id')
            ->where('products.user_id', $brandId)
            ->where('product_queries.seller_id', $brandId)
            ->select('product_queries.*', 'products.name as product_name')
            ->orderByDesc('product_queries.id');
        if ($search !== '') {
            $query->where(function ($inner) use ($search) {
                $inner->where('products.name', 'like', '%'.$search.'%')->orWhere('product_queries.question', 'like', '%'.$search.'%');
            });
        }

        return $query;
    }

    private function productRow(object $row): array
    {
        $state = (int) $row->approved === 1 ? 'approved' : 'pending';

        return [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'unit' => (string) ($row->unit ?? ''),
            'description' => (string) ($row->description ?? ''),
            'categoryId' => $row->category_id ? (int) $row->category_id : '',
            'state' => $state,
            'label' => "Brand product {$row->id} {$row->name} {$state}",
            'nameLabel' => 'Canonical name '.$row->name,
            'unitLabel' => 'Canonical unit '.($row->unit ?? ''),
            'descriptionLabel' => 'Canonical description '.(($row->description ?? '') !== '' ? $row->description : 'None'),
            'moderationLabel' => 'Moderation status '.$state,
        ];
    }

    private function inquiryRow(object $row): array
    {
        $answered = $row->reply !== null && trim((string) $row->reply) !== '';
        $state = $answered ? 'answered' : 'open';

        return [
            'id' => (int) $row->id,
            'product' => (string) $row->product_name,
            'question' => (string) $row->question,
            'reply' => $answered ? (string) $row->reply : '',
            'state' => $state,
            'label' => "Brand inquiry {$row->id} {$row->product_name} {$state}",
            'detailLabel' => 'Inquiry detail '.$row->question,
            'responseLabel' => $answered ? 'Inquiry response '.$row->reply : 'No inquiry response.',
        ];
    }

    private function writeTranslation(int $productId, string $name, string $unit, string $description): void
    {
        $exists = DB::table('product_translations')->where('product_id', $productId)->where('lang', 'en')->exists();
        $values = [
            'name' => $name,
            'unit' => $unit,
            'description' => $description !== '' ? $description : null,
        ];
        if ($exists) {
            DB::table('product_translations')->where('product_id', $productId)->where('lang', 'en')->update($values);
            return;
        }
        DB::table('product_translations')->insert($values + [
            'product_id' => $productId,
            'lang' => 'en',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
