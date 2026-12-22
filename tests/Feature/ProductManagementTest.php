<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Product;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_product_without_photo_and_auto_generates_sequential_code(): void
    {
        $this->get(route('products.create'))
            ->assertOk()
            ->assertSee('value="BRG001"', false)
            ->assertSee('readonly', false);

        $firstResponse = $this->post(route('products.store'), [
            'code' => 'CUSTOM999',
            'name' => 'Rak Buku',
            'initial_stock' => 15,
        ]);

        $firstResponse->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'code' => 'BRG001',
            'name' => 'Rak Buku',
            'initial_stock' => 15,
            'photo_path' => null,
        ]);

        $secondResponse = $this->post(route('products.store'), [
            'name' => 'Meja Makan',
            'initial_stock' => 8,
        ]);

        $secondResponse->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'code' => 'BRG002',
            'name' => 'Meja Makan',
            'initial_stock' => 8,
        ]);
    }

    public function test_only_product_edit_form_requires_confirmation(): void
    {
        $product = Product::query()->create([
            'code' => 'BRG001',
            'name' => 'Meja Kantor',
            'initial_stock' => 20,
        ]);

        $this->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('data-confirm-title="Save changes?"', false)
            ->assertSee('data-confirm-text="Save changes to product BRG001?"', false)
            ->assertSee('data-confirm-button="Yes, save"', false)
            ->assertSee('data-confirm-variant="primary"', false)
            ->assertSee('data-confirm-icon="question"', false);

        $this->get(route('products.create'))
            ->assertOk()
            ->assertDontSee('data-confirm=', false);
    }

    public function test_product_delete_form_has_danger_confirmation_and_escapes_product_name(): void
    {
        Product::query()->create([
            'code' => 'BRG099',
            'name' => '<img src=x onerror=alert(1)>',
            'initial_stock' => 3,
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('data-confirm-title="Delete product?"', false)
            ->assertSee(
                'data-confirm-text="Delete product BRG099 - &lt;img src=x onerror=alert(1)&gt;? This action cannot be undone."',
                false,
            )
            ->assertSee('data-confirm-button="Yes, delete"', false)
            ->assertSee('data-confirm-variant="danger"', false)
            ->assertSee('data-confirm-icon="warning"', false)
            ->assertSee('data-confirm-focus-cancel="true"', false)
            ->assertSee('This action cannot be undone.', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('onsubmit="return confirm(', false);
    }

    public function test_can_create_product_with_photo(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('rak.jpg', 200, 200);

        $response = $this->post(route('products.store'), [
            'name' => 'Meja Rapat',
            'initial_stock' => 5,
            'photo' => $file,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::query()->where('code', 'BRG001')->firstOrFail();
        $this->assertNotNull($product->photo_path);
        Storage::disk('public')->assertExists($product->photo_path);
    }

    public function test_photo_validation_rejects_non_image_and_oversized_file(): void
    {
        Storage::fake('public');

        $nonImage = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
        $this->post(route('products.store'), [
            'name' => 'Test',
            'initial_stock' => 0,
            'photo' => $nonImage,
        ])->assertSessionHasErrors('photo');

        $oversized = UploadedFile::fake()->image('huge.jpg')->size(2500);
        $this->post(route('products.store'), [
            'name' => 'Test',
            'initial_stock' => 0,
            'photo' => $oversized,
        ])->assertSessionHasErrors('photo');
    }

    public function test_auto_generated_code_increments_from_existing_brg_codes(): void
    {
        Product::query()->create(['code' => 'BRG001', 'name' => 'Meja Kantor', 'initial_stock' => 20]);
        Product::query()->create(['code' => 'BRG002', 'name' => 'Kursi Kantor', 'initial_stock' => 30]);
        Product::query()->create(['code' => 'BRG003', 'name' => 'Lemari Arsip', 'initial_stock' => 10]);

        $this->get(route('products.create'))
            ->assertOk()
            ->assertSee('value="BRG004"', false);

        $this->post(route('products.store'), [
            'name' => 'Rak Buku',
            'initial_stock' => 12,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'code' => 'BRG004',
            'name' => 'Rak Buku',
        ]);
    }

    public function test_update_name_succeeds_and_code_cannot_be_changed(): void
    {
        $product = Product::query()->create([
            'code' => 'BRG001',
            'name' => 'Meja Kantor',
            'initial_stock' => 20,
        ]);

        $response = $this->put(route('products.update', $product), [
            'code' => 'BRG999',
            'name' => 'Meja Kantor Baru',
            'initial_stock' => 25,
        ]);

        $response->assertRedirect(route('products.index'));
        $product->refresh();
        $this->assertSame('BRG001', $product->code);
        $this->assertSame('Meja Kantor Baru', $product->name);
        $this->assertSame(25, $product->initial_stock);
    }

    public function test_update_initial_stock_is_rejected_when_product_has_transactions(): void
    {
        $product = Product::query()->create([
            'code' => 'BRG001',
            'name' => 'Meja Kantor',
            'initial_stock' => 20,
        ]);

        app(TransactionService::class)->record('BRG001', TransactionType::IN, 5);

        $response = $this->put(route('products.update', $product), [
            'name' => 'Meja Kantor',
            'initial_stock' => 50,
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(20, $product->fresh()->initial_stock);
    }

    public function test_replacing_and_removing_photo_deletes_old_file(): void
    {
        Storage::fake('public');
        $oldPhoto = UploadedFile::fake()->image('old.jpg');
        $oldPath = Storage::disk('public')->putFile('products', $oldPhoto);

        $product = Product::query()->create([
            'code' => 'BRG010',
            'name' => 'Kursi Tamu',
            'initial_stock' => 5,
            'photo_path' => $oldPath,
        ]);

        $newPhoto = UploadedFile::fake()->image('new.png');
        $this->put(route('products.update', $product), [
            'name' => 'Kursi Tamu',
            'initial_stock' => 5,
            'photo' => $newPhoto,
        ])->assertRedirect(route('products.index'));

        $product->refresh();
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($product->photo_path);

        $replacedPath = $product->photo_path;

        $this->put(route('products.update', $product), [
            'name' => 'Kursi Tamu',
            'initial_stock' => 5,
            'remove_photo' => '1',
        ])->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertNull($product->photo_path);
        Storage::disk('public')->assertMissing($replacedPath);
    }

    public function test_delete_product_without_transactions_succeeds_and_removes_photo(): void
    {
        Storage::fake('public');
        $photoPath = Storage::disk('public')->putFile('products', UploadedFile::fake()->image('sofa.jpg'));

        $product = Product::query()->create([
            'code' => 'BRG020',
            'name' => 'Sofa Minimalis',
            'initial_stock' => 3,
            'photo_path' => $photoPath,
        ]);

        $this->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($photoPath);
    }

    public function test_delete_product_with_transactions_is_rejected(): void
    {
        $product = Product::query()->create([
            'code' => 'BRG001',
            'name' => 'Meja Kantor',
            'initial_stock' => 20,
        ]);

        app(TransactionService::class)->record('BRG001', TransactionType::IN, 2);

        $this->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
