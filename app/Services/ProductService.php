<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ProductHasTransactionsException;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    /**
     * Get paginated products for Master Barang listing.
     *
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = Product::query()
            ->withCount('stockTransactions')
            ->orderBy('code');

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term);
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Check whether the given product already has stock transactions.
     */
    public function hasTransactions(Product $product): bool
    {
        return $product->stockTransactions()->exists();
    }

    /**
     * Generate the next sequential product code in BRG001 format.
     */
    public function generateNextCode(): string
    {
        $codes = Product::query()
            ->where('code', 'like', 'BRG%')
            ->lockForUpdate()
            ->pluck('code');

        $maxNumber = 0;

        foreach ($codes as $code) {
            if (preg_match('/^BRG(\d+)$/', (string) $code, $matches) === 1) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        return sprintf('BRG%03d', $maxNumber + 1);
    }

    /**
     * Create a new product with an auto-generated code and optional photo upload.
     *
     * @param  array{name: string, initial_stock: int|string}  $data
     */
    public function create(array $data, ?UploadedFile $photo = null): Product
    {
        $photoPath = $photo !== null ? $this->storePhoto($photo) : null;

        return DB::transaction(function () use ($data, $photoPath): Product {
            return Product::query()->create([
                'code' => $this->generateNextCode(),
                'name' => trim((string) $data['name']),
                'initial_stock' => (int) $data['initial_stock'],
                'photo_path' => $photoPath,
            ]);
        });
    }

    /**
     * Update an existing product and manage its photo.
     *
     * @param  array{name: string, initial_stock?: int|string}  $data
     *
     * @throws ProductHasTransactionsException
     */
    public function update(
        Product $product,
        array $data,
        ?UploadedFile $photo = null,
        bool $removePhoto = false,
    ): Product {
        $hasTransactions = $this->hasTransactions($product);

        if (array_key_exists('initial_stock', $data) && (int) $data['initial_stock'] !== $product->initial_stock) {
            if ($hasTransactions) {
                throw new ProductHasTransactionsException(
                    sprintf(
                        'Initial stock for product "%s" cannot be changed because it already has transaction history.',
                        $product->code,
                    ),
                );
            }

            $product->initial_stock = (int) $data['initial_stock'];
        }

        $product->name = trim((string) $data['name']);

        if ($photo !== null) {
            $newPhotoPath = $this->storePhoto($photo);
            $this->deletePhotoFile($product->photo_path);
            $product->photo_path = $newPhotoPath;
        } elseif ($removePhoto) {
            $this->deletePhotoFile($product->photo_path);
            $product->photo_path = null;
        }

        $product->save();

        return $product;
    }

    /**
     * Delete a product if it has no transactions, and remove its photo if any.
     *
     * @throws ProductHasTransactionsException
     */
    public function delete(Product $product): void
    {
        if ($this->hasTransactions($product)) {
            throw new ProductHasTransactionsException(
                sprintf('Product "%s" cannot be deleted because it already has transaction history.', $product->code),
            );
        }

        $photoPath = $product->photo_path;
        $product->delete();
        $this->deletePhotoFile($photoPath);
    }

    private function storePhoto(UploadedFile $photo): string
    {
        return (string) Storage::disk('public')->putFile('products', $photo);
    }

    private function deletePhotoFile(?string $photoPath): void
    {
        if ($photoPath !== null && $photoPath !== '') {
            Storage::disk('public')->delete($photoPath);
        }
    }
}
