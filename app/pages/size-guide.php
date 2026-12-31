<?php
declare(strict_types=1);

$heights = [160,165,170,173,178,183];
$weights = [55,56,61,67,73,78,82,87,92,97];
$labels = ['M','L','XL','2XL','3XL','4XL','5XL','6XL'];
// Một chữ số cho từng cột chiều cao, chỉ số bắt đầu từ M.
$matrix = [[0,0,0,0,1,1],[0,0,1,1,2,2],[1,1,1,1,2,2],[2,2,2,3,3,3],
           [3,3,3,3,3,3],[3,3,3,3,3,3],[4,4,4,4,4,4],[5,5,5,5,6,6],
           [5,5,6,6,7,7],[6,6,6,6,7,7]];
$measurements = [
    'Dài áo' => [71,73,75,77,79,80,81,82],
    'Dài lưng' => [70,72,74,76,77,78,79,80],
    'Ngang vai' => [44.5,45.5,46.5,47.5,48.5,49.5,50.5,51.5],
    'Dài tay' => [60,61,62,63,65,65,66,66],
    'Ngang eo' => [44.5,46.5,48.5,50.5,52.5,54.5,56.5,58.5],
    'Ngang ngực' => [48,50,52,54,56,58,60,62],
];
?>
<section id="sizeguide" class="fit-guide">
    <span class="eyebrow">SƠ MI VIỆT · KÍCH CỠ</span>
    <h2>Hướng dẫn chọn size</h2>
    <form class="fit-search">
        <label>Chiều cao (cm)<input type="number" name="height" min="160" max="187" step="0.1" placeholder="170" required></label>
        <label>Cân nặng (kg)<input type="number" name="weight" min="55" max="101" step="0.1" placeholder="65" required></label>
        <button type="submit" class="btn btn-dark">Tra size</button>
        <output aria-live="polite">Nhập chiều cao và cân nặng để tìm một size vừa người.</output>
        <button hidden type="button" class="fit-apply"></button>
    </form>
    <h3>Tra theo chiều cao và cân nặng</h3>
    <p>Đọc theo hàng cân nặng và cột chiều cao. Bảng ưu tiên cỡ nhỏ hơn khi có hai gợi ý. Ví dụ 170 cm, 65 kg chọn L.</p>
    <div class="fit-scroll" tabindex="0" role="region" aria-label="Bảng gợi ý size">
        <table class="fit-map">
            <thead><tr><th scope="col">kg / cm</th>
                <?php foreach ($heights as $j=>$start): ?>
                    <th scope="col" data-min="<?= $start ?>"><?= $start ?><span class="fit-dash">–</span><?= ($heights[$j+1]??188)-1 ?></th>
                <?php endforeach; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($weights as $i=>$from): ?>
                <tr data-min="<?= $from ?>"><th scope="row"><?= $from ?><?= $i?'–'.(($weights[$i+1]??102)-1):'' ?></th>
                    <?php foreach ($matrix[$i] as $index): ?><td><?= $labels[$index] ?></td><?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p>Mốc 160 cm được áp dụng đến dưới 165 cm. Từ 82 kg đến dưới 87 kg chọn 3XL. Số đo lẻ tính theo mốc dưới của từng khoảng.</p>
    <h3>Thông số áo trải phẳng <small>Đơn vị cm · Sai số 1–3 cm</small></h3>
    <p>Đo ngang từ mép này sang mép kia, không đo cả vòng. Dài tay chỉ áp dụng cho áo dài tay. Bảng tham khảo từ M đến 6XL, chưa có số đo S.</p>
    <div class="fit-scroll" tabindex="0" role="region" aria-label="Thông số áo theo size">
        <table class="fit-spec">
            <thead><tr><th scope="col">Size</th><?php foreach ($measurements as $title=>$values): ?><th scope="col"><?= $title ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($labels as $i=>$label): ?>
                <tr data-fit="<?= $label ?>"><th scope="row"><?= $label ?></th>
                    <?php foreach ($measurements as $values): ?><td><?= str_replace('.',',',(string)$values[$i]) ?></td><?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
