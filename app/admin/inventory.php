<?php
declare(strict_types=1);
$types = ['receipt'=>'Nhập kho', 'adjustment'=>'Giảm kho', 'sale'=>'Bán hàng', 'return'=>'Hoàn kho do hủy đơn'];
?>
<div class="admin-split inventory-tools">
    <?php foreach (['admin_receipt', 'admin_adjustment'] as $operation):
        $reduce = $operation === 'admin_adjustment'; ?>
        <section class="panel form-panel">
            <span class="eyebrow"><?=$reduce ? 'ĐIỀU CHỈNH KHO' : 'NHẬP KHO'?></span>
            <h2><?=$reduce ? 'Giảm tồn kho' : 'Ghi nhận hàng mới'?></h2>
            <form method="post" action="<?=url()?>" class="form-stack">
                <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
                <input type="hidden" name="action" value="<?=$operation?>">
                <input type="hidden" name="_back" value="admin/inventory">
                <label>Sản phẩm · size
                    <select name="variant_id" required>
                        <option value="">Chọn sản phẩm và kích cỡ</option>
                        <?php foreach ($variants as $v): ?>
                            <option value="<?=$v['variant_id']?>" <?=$reduce && !$v['stock'] ? 'disabled' : ''?>>
                                <?=e($v['sku'])?><?=$v['is_active'] ? '' : ' (ngừng bán)'?>
                                · <?= e(size_label($v['size'])) ?> · còn <?= $v['stock'] ?> · <?= e($v['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Số lượng <?=$reduce ? 'giảm' : 'nhập'?><input type="number" name="quantity" min="1" max="100000" required></label>
                <?php if ($reduce): ?>
                    <input type="hidden" name="adjustment_token" value="<?=$adjustmentToken?>">
                    <label>
                        Lý do điều chỉnh
                        <textarea name="reason" maxlength="255" required
                                  placeholder="Ví dụ, hàng hỏng hoặc nhập nhầm phiếu"></textarea>
                    </label>
                    <button class="btn btn-outline">Xác nhận giảm kho</button>
                <?php else: ?>
                    <label>Mã phiếu nhập<input name="reference_code" maxlength="60" required placeholder="PN-2026-001"></label>
                    <label>Ghi chú<textarea name="note" maxlength="500"></textarea></label>
                    <button class="btn btn-dark">Xác nhận nhập kho ↗</button>
                <?php endif; ?>
            </form>
        </section>
    <?php endforeach; ?>
</div>
<section class="panel stock-panel">
    <div class="panel-heading">
        <h2>Biến động kho gần đây</h2>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>SKU · Size</th>
                    <th>Loại</th>
                    <th>Số lượng</th>
                    <th>Người ghi</th>
                    <th>Phiếu / Đơn</th>
                    <th>Lý do / Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $m): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></td>
                        <td><?= e($m['sku']) ?> · <?= e(size_label($m['size'])) ?></td>
                        <td><?= e($types[$m['movement_type']]) ?></td>
                        <td>
                            <b><?= sprintf('%+d', $m['quantity_change']) ?></b>
                        </td>
                        <td><?= e($m['full_name']) ?></td>
                        <td><?= e($m['reference_code'] ?? ($m['order_number'] ?? '—')) ?></td>
                        <td><?= e($m['movement_type'] === 'receipt' ? $m['receipt_note'] : $m['note']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$movements): ?>
                    <tr>
                        <td colspan="7">Chưa có biến động kho.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="panel stock-panel">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">TỒN KHO THEO KÍCH CỠ</span>
            <h2>Kiểm kê hiện tại</h2>
        </div>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>SKU</th>
                    <th>Size</th>
                    <th>Giá</th>
                    <th>Tồn kho</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($variants as $v): ?>
                    <tr>
                        <td>
                            <?= e($v['name']) ?>
                            <?php if (!$v['is_active']): ?>
                                <small>Ngừng bán</small>
                            <?php endif; ?>
                        </td>
                        <td><?= e($v['sku']) ?></td>
                        <td><?= e(size_label($v['size'])) ?></td>
                        <td><?= money($v['price']) ?></td>
                        <td><?= e($v['stock']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
