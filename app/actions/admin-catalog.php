<?php
declare(strict_types=1);

if ($action === 'admin_category_save') {
    action_create_category_service(strtoupper(post_string('code',5)),post_string('name',100),post_string('description',255));flash('Đã thêm loại áo.');redirect('admin/categories');
}
if ($action === 'admin_product_save') {
    action_create_product_service(['sku'=>strtoupper(post_string('sku',40)),'name'=>post_string('name',180),'category_id'=>(int)($_POST['category_id']??0),'material_id'=>(int)($_POST['material_id']??0),'brand'=>post_string('brand',100),'description'=>post_string('description',2000),'price'=>input_integer($_POST['price']??'', 'Giá bán', 1000, 4294967295),'image_path'=>post_string('image_path',255)],is_array($_POST['stock']??null)?$_POST['stock']:[]);
    flash('Đã tạo sản phẩm.');redirect('admin/products');
}
if ($action === 'admin_product_toggle') {
    action_toggle_product_service((int)($_POST['product_id']??0));flash('Đã cập nhật trạng thái sản phẩm.');redirect('admin/products');
}
