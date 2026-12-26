<?php
declare(strict_types=1);

if ($action === 'admin_category_save') {
    $id = input_integer($_POST['category_id'] ?? 0, 'Danh mục', 0, PHP_INT_MAX);
    action_create_category_service(strtoupper(post_string('code',5)), post_string('name',100), post_string('description',255), $id);
    flash($id ? 'Đã cập nhật danh mục.' : 'Đã thêm loại áo.');
    redirect('admin/categories');
}
if ($action === 'admin_product_save') {
    $id = input_integer($_POST['product_id'] ?? 0, 'Sản phẩm', 0, PHP_INT_MAX);
    $prices = $id ? ($_POST['prices'] ?? []) : array_fill_keys(['S','M','L','XL','XXL'], $_POST['price'] ?? '');
    save_product_service($id, [
        'sku' => strtoupper(post_string('sku',40)),
        'name' => post_string('name',180),
        'category_id' => input_integer($_POST['category_id'] ?? '', 'Danh mục', 1, PHP_INT_MAX),
        'material_id' => input_integer($_POST['material_id'] ?? 0, 'Chất liệu', 0, PHP_INT_MAX),
        'brand' => post_string('brand',100),
        'description' => post_string('description',2000),
        'image_path' => post_string('image_path',255),
    ], is_array($prices) ? $prices : [], is_array($_POST['stock'] ?? null) ? $_POST['stock'] : []);
    flash($id ? 'Đã cập nhật sản phẩm.' : 'Đã tạo sản phẩm.');
    redirect('admin/products');
}
if ($action === 'admin_product_toggle') {
    action_toggle_product_service(input_integer($_POST['product_id'] ?? '', 'Sản phẩm', 1, PHP_INT_MAX));
    flash('Đã cập nhật trạng thái sản phẩm.');
    redirect('admin/products');
}
