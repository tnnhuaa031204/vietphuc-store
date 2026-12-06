<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Nhập hàng loạt sản phẩm từ file CSV, dùng để xây dựng bộ dữ liệu 100 - 300 sản phẩm.
 *
 * Cột bắt buộc : category, name, price
 * Cột tùy chọn : description, stock, material, color, pattern, occasion, gender, image
 *
 * - Sản phẩm trùng slug (tạo từ tên) sẽ được cập nhật, không tạo thêm bản sao.
 * - Ô để trống không ghi đè dữ liệu đang có.
 * - Danh mục chưa có sẽ được tạo mới.
 * - Dòng lỗi bị bỏ qua và được liệt kê ở cuối.
 */
class ImportProducts extends Command
{
    protected $signature = 'products:import
                            {file : Đường dẫn tới file CSV (UTF-8)}
                            {--dry-run : Chỉ kiểm tra, không ghi vào cơ sở dữ liệu}';

    protected $description = 'Nhập hàng loạt sản phẩm từ file CSV (cập nhật nếu trùng tên)';

    private const COLUMNS = [
        'category', 'name', 'description', 'price', 'stock',
        'material', 'color', 'pattern', 'occasion', 'gender', 'image',
    ];

    private const REQUIRED = ['category', 'name', 'price'];

    public function handle(): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error("Không đọc được file: {$path}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, 0, ',', '"', '\\');

        if ($header === false || $header === [null]) {
            fclose($handle);
            $this->error('File CSV trống.');

            return self::FAILURE;
        }

        // Excel lưu UTF-8 kèm BOM ở đầu file, cần bỏ đi để tên cột đầu tiên khớp
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => Str::lower(trim((string) $h)), $header);

        $missing = array_diff(self::REQUIRED, $header);
        if ($missing) {
            fclose($handle);
            $this->error('Thiếu cột bắt buộc: ' . implode(', ', $missing));

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $created = $updated = 0;
        $errors = [];
        $line = 1;

        DB::beginTransaction();

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $line++;

            if ($row === [null]) {
                continue; // dòng trống
            }

            $row = array_slice(array_pad($row, count($header), null), 0, count($header));
            $data = array_intersect_key(array_combine($header, $row), array_flip(self::COLUMNS));

            // Ô trống -> null; bỏ khoảng trắng thừa
            $data = array_map(function ($v) {
                $v = $v === null ? null : trim((string) $v);

                return $v === '' ? null : $v;
            }, $data);

            if (isset($data['gender'])) {
                $data['gender'] = $this->normalizeGender($data['gender']);
            }

            $validator = Validator::make($data, [
                'category'    => 'required|string|max:100',
                'name'        => 'required|string|max:200',
                'price'       => 'required|numeric|min:0',
                'stock'       => 'nullable|integer|min:0',
                'description' => 'nullable|string',
                'material'    => 'nullable|string|max:100',
                'color'       => 'nullable|string|max:150',
                'pattern'     => 'nullable|string|max:100',
                'occasion'    => 'nullable|string|max:150',
                'gender'      => 'nullable|in:nam,nu,unisex',
                'image'       => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                $errors[] = ["Dòng {$line}", $validator->errors()->first()];

                continue;
            }

            try {
                $category = Category::firstOrCreate(
                    ['name' => $data['category']],
                    ['slug' => Str::slug($data['category'])]
                );

                $product = Product::firstOrNew(['slug' => Str::slug($data['name'])]);
                $wasExisting = $product->exists;

                $values = array_filter(
                    array_diff_key($data, ['category' => true]),
                    fn ($v) => $v !== null
                );

                $product->fill($values + ['category_id' => $category->id]);
                $product->save();

                $wasExisting ? $updated++ : $created++;
            } catch (\Throwable $e) {
                $errors[] = ["Dòng {$line}", $e->getMessage()];
            }
        }

        fclose($handle);

        if ($dryRun) {
            DB::rollBack();
        } else {
            DB::commit();
        }

        $this->info(($dryRun ? '[CHẠY THỬ, chưa ghi dữ liệu] ' : '')
            . "Tạo mới: {$created}, cập nhật: {$updated}, bỏ qua do lỗi: " . count($errors));

        if ($errors) {
            $this->table(['Vị trí', 'Lỗi'], $errors);
        }

        return self::SUCCESS;
    }

    /** Chấp nhận các cách viết quen thuộc: nam, nữ, nu, unisex, cả hai... */
    private function normalizeGender(string $value): string
    {
        $v = Str::lower(trim($value));

        return match ($v) {
            'nam' => 'nam',
            'nữ', 'nu', 'nư' => 'nu',
            'unisex', 'cả hai', 'nam và nữ', 'nam va nu' => 'unisex',
            default => $v, // để bộ kiểm tra báo lỗi
        };
    }
}
