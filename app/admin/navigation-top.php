<?php
declare(strict_types=1);

$titleMap=['admin/orders'=>'Duyệt đơn hàng','admin/products'=>'Quản lý sản phẩm','admin/categories'=>'Danh mục áo sơ mi','admin/inventory'=>'Kho hàng & nhập kho','admin/members'=>'Quản lý thành viên'];
$pageTitle=$titleMap[$page]??'Quản trị cửa hàng';
render_header('Quản trị · '.$page,'admin');?><section class="admin-hero compact"><div><span class="eyebrow">SƠ MI VIỆT · QUẢN TRỊ VIÊN</span><h1><?=e($pageTitle)?></h1><p>Quản lý cửa hàng và hỗ trợ khách hàng.</p></div><a class="btn btn-outline" href="<?=url('admin')?>">← Tổng quan</a></section><nav class="admin-nav"><a href="<?=url('admin')?>">Tổng quan</a><a class="<?=active_nav('admin/orders',$page)?>" href="<?=url('admin/orders')?>">Duyệt đơn</a><a class="<?=active_nav('admin/products',$page)?>" href="<?=url('admin/products')?>">Sản phẩm</a><a class="<?=active_nav('admin/categories',$page)?>" href="<?=url('admin/categories')?>">Danh mục</a><a class="<?=active_nav('admin/inventory',$page)?>" href="<?=url('admin/inventory')?>">Kho hàng</a><a class="<?=active_nav('admin/members',$page)?>" href="<?=url('admin/members')?>">Thành viên</a><a href="<?=url('admin/reports')?>">Báo cáo</a></nav>
