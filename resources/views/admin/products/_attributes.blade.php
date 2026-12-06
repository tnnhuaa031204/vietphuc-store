{{--
    Thuộc tính nội dung của sản phẩm, dùng chung cho form thêm và form sửa.
    Các thuộc tính này là đầu vào cho gợi ý "sản phẩm tương tự" dựa trên nội dung.
    Ở form thêm, biến $product không tồn tại nên dùng null.
--}}
@php($p = $product ?? null)

<!-- THUỘC TÍNH NỘI DUNG -->
<div class="row">

    <div class="col-md-6 mb-3">

        <label class="form-label fw-bold">
            Chất liệu
        </label>

        <input type="text"
               name="material"
               class="form-control"
               value="{{ old('material', $p?->material) }}"
               placeholder="Ví dụ: Lụa tơ tằm, Gấm, Satin">

    </div>


    <div class="col-md-6 mb-3">

        <label class="form-label fw-bold">
            Màu sắc
        </label>

        <input type="text"
               name="color"
               class="form-control"
               value="{{ old('color', $p?->color) }}"
               placeholder="Nhiều màu cách nhau bằng dấu phẩy: Lam, đen, đỏ">

    </div>

</div>


<div class="row">

    <div class="col-md-6 mb-3">

        <label class="form-label fw-bold">
            Họa tiết
        </label>

        <input type="text"
               name="pattern"
               class="form-control"
               value="{{ old('pattern', $p?->pattern) }}"
               placeholder="Ví dụ: Trống đồng Đông Sơn, Mây như ý">

    </div>


    <div class="col-md-6 mb-3">

        <label class="form-label fw-bold">
            Dịp sử dụng
        </label>

        <input type="text"
               name="occasion"
               class="form-control"
               value="{{ old('occasion', $p?->occasion) }}"
               placeholder="Nhiều dịp cách nhau bằng dấu phẩy: Tết, lễ hội">

    </div>

</div>


<div class="mb-3">

    <label class="form-label fw-bold">
        Đối tượng sử dụng
    </label>

    <select name="gender" class="form-select">

        <option value="">
            -- Không xác định --
        </option>

        @foreach(\App\Models\Product::GENDERS as $value => $label)

            <option value="{{ $value }}"
                {{ old('gender', $p?->gender) === $value ? 'selected' : '' }}>

                {{ $label }}

            </option>

        @endforeach

    </select>

</div>
