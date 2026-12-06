<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\UserEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kiểm thử phần mở rộng dữ liệu: thuộc tính sản phẩm, nhập CSV và ghi sự kiện người dùng.
 * Chạy bằng: php artisan test --filter=ProductContentTest
 */
class ProductContentTest extends TestCase
{
    use RefreshDatabase;

    private function csvFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'prod');
        file_put_contents($path, $content);

        return $path;
    }

    public function test_import_tao_san_pham_va_thuoc_tinh(): void
    {
        // Có BOM như file lưu từ Excel
        $path = $this->csvFile(
            "\xEF\xBB\xBFcategory,name,price,color,pattern,occasion,gender\n"
            . "Quần áo,Áo Thử,1000000,\"Lam, đỏ\",Mây như ý,Tết,nữ\n"
        );

        $this->artisan('products:import', ['file' => $path])->assertExitCode(0);

        $product = Product::where('slug', 'ao-thu')->first();

        $this->assertNotNull($product);
        $this->assertSame('Lam, đỏ', $product->color);
        $this->assertSame('Mây như ý', $product->pattern);
        $this->assertSame('Tết', $product->occasion);
        $this->assertSame('nu', $product->gender);
        $this->assertSame('Quần áo', $product->category->name);
    }

    public function test_import_chay_lai_thi_cap_nhat_khong_tao_ban_sao(): void
    {
        $first = $this->csvFile("category,name,price\nQuần áo,Áo Thử,1000000\n");
        $second = $this->csvFile("category,name,price,color\nQuần áo,Áo Thử,1200000,Lam\n");

        $this->artisan('products:import', ['file' => $first])->assertExitCode(0);
        $this->artisan('products:import', ['file' => $second])->assertExitCode(0);

        $this->assertSame(1, Product::count());
        $this->assertSame(1, Category::count());
        $this->assertEquals(1200000, Product::first()->price);
        $this->assertSame('Lam', Product::first()->color);
    }

    public function test_o_trong_khong_ghi_de_du_lieu_dang_co(): void
    {
        $first = $this->csvFile("category,name,price,color\nQuần áo,Áo Thử,1000000,Lam\n");
        $second = $this->csvFile("category,name,price,color\nQuần áo,Áo Thử,1100000,\n");

        $this->artisan('products:import', ['file' => $first])->assertExitCode(0);
        $this->artisan('products:import', ['file' => $second])->assertExitCode(0);

        $this->assertSame('Lam', Product::first()->color);
        $this->assertEquals(1100000, Product::first()->price);
    }

    public function test_dry_run_khong_ghi_du_lieu(): void
    {
        $path = $this->csvFile("category,name,price\nQuần áo,Áo Thử,1000000\n");

        $this->artisan('products:import', ['file' => $path, '--dry-run' => true])->assertExitCode(0);

        $this->assertSame(0, Product::count());
        $this->assertSame(0, Category::count());
    }

    public function test_dong_loi_bi_bo_qua_con_dong_hop_le_van_duoc_nhap(): void
    {
        $path = $this->csvFile(
            "category,name,price,gender\n"
            . "Quần áo,Áo Hợp Lệ,1000000,nam\n"
            . "Quần áo,Áo Sai Giá,abc,nam\n"
            . "Quần áo,Áo Sai Đối Tượng,2000000,robot\n"
        );

        $this->artisan('products:import', ['file' => $path])->assertExitCode(0);

        $this->assertSame(1, Product::count());
        $this->assertNotNull(Product::where('slug', 'ao-hop-le')->first());
    }

    public function test_import_bao_loi_khi_thieu_cot_bat_buoc(): void
    {
        $path = $this->csvFile("name,price\nÁo Thử,1000000\n");

        $this->artisan('products:import', ['file' => $path])->assertExitCode(1);

        $this->assertSame(0, Product::count());
    }

    public function test_user_event_ghi_nhan_hanh_vi_cua_khach(): void
    {
        $product = Product::create(['name' => 'A', 'slug' => 'a', 'price' => 1000]);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer);
        UserEvent::record(UserEvent::VIEW, $product->id);

        $this->assertDatabaseHas('user_events', [
            'user_id'    => $customer->id,
            'product_id' => $product->id,
            'event_type' => 'view',
        ]);
        // session_id là bản băm sha256 (64 ký tự), không phải mã phiên thật
        $this->assertSame(64, strlen(UserEvent::first()->session_id));
    }

    public function test_user_event_bo_qua_quan_tri_vien(): void
    {
        $product = Product::create(['name' => 'A', 'slug' => 'a', 'price' => 1000]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin);
        UserEvent::record(UserEvent::VIEW, $product->id);

        $this->assertSame(0, UserEvent::count());
    }

    public function test_admin_luu_thuoc_tinh_qua_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Quần áo', 'slug' => 'quan-ao']);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'        => 'Áo Thử Form',
            'price'       => 1500000,
            'stock'       => 5,
            'category_id' => $category->id,
            'material'    => 'Gấm',
            'color'       => 'Lam, đen',
            'pattern'     => 'Trống đồng',
            'occasion'    => 'Tết, lễ hội',
            'gender'      => 'unisex',
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'slug'     => 'ao-thu-form',
            'material' => 'Gấm',
            'color'    => 'Lam, đen',
            'pattern'  => 'Trống đồng',
            'occasion' => 'Tết, lễ hội',
            'gender'   => 'unisex',
        ]);
    }

    public function test_admin_khong_luu_duoc_gioi_tinh_khong_hop_le(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Quần áo', 'slug' => 'quan-ao']);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'        => 'Áo Lỗi',
            'price'       => 1000,
            'stock'       => 1,
            'category_id' => $category->id,
            'gender'      => 'robot',
        ])->assertSessionHasErrors('gender');

        $this->assertSame(0, Product::count());
    }
}
