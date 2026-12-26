<?php $n = "variants[$i]"; $aria = static fn (string $l): string => 'aria-label="' . e($l) . '"'; ?>
<tr><td><input type="hidden" name="<?= $n ?>[id]" value="<?= (int) ($v['id'] ?? 0) ?>"><input class="field min-w-24" name="<?= $n ?>[size]" value="<?= e($v['size'] ?? '') ?>" maxlength="50" <?= $aria(setting('label_size')) ?>></td>
<td><input class="field min-w-24" name="<?= $n ?>[colour]" value="<?= e($v['colour'] ?? '') ?>" maxlength="50" <?= $aria(setting('label_colour')) ?>></td>
<td><input class="field min-w-32" name="<?= $n ?>[sku]" value="<?= e($v['sku'] ?? '') ?>" maxlength="60" placeholder="Automatic" <?= $aria('SKU') ?>></td>
<td><input class="field min-w-24" name="<?= $n ?>[price]" value="<?= !empty($v['price']) ? e(money_input($v['price'])) : '' ?>" inputmode="decimal" <?= $aria('Price') ?>></td>
<td><input class="field min-w-24" name="<?= $n ?>[mrp]" value="<?= !empty($v['mrp']) ? e(money_input($v['mrp'])) : '' ?>" inputmode="decimal" <?= $aria('MRP') ?>></td>
<td><?php if (!empty($v['id'])): ?><a class="link" href="<?= e(url('/admin/stock/' . $v['id'])) ?>"><?= (int) $v['stock'] ?></a><?php else: ?><input class="field min-w-20" name="<?= $n ?>[stock]" value="<?= (int) ($v['stock'] ?? 0) ?>" inputmode="numeric" <?= $aria('Opening stock') ?>><?php endif; ?></td>
<td><input class="field min-w-20" name="<?= $n ?>[low_stock_at]" value="<?= (int) ($v['low_stock_at'] ?? 5) ?>" inputmode="numeric" <?= $aria('Low stock warning') ?>></td>
<td class="text-center"><input type="checkbox" class="size-4" name="<?= $n ?>[is_active]" value="1" <?= ($v['is_active'] ?? 1) ? 'checked' : '' ?> <?= $aria('On sale') ?>></td></tr>
