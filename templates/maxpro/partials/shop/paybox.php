<?php
$orderNo = (string)$order['order_no'];
$amount = (int)$order['amount_cents'];
$type = (string)$order['type'];
$balanceUsable = $type !== 'charge';
$balanceEnough = $balanceUsable && (int)$wallet >= $amount;
$hasGateway = $epay_enabled || $alipay_enabled;
$walletIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8a2.5 2.5 0 0 1 2.5-2.5H18a2 2 0 0 1 2 2V18H6.5A2.5 2.5 0 0 1 4 15.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M4 8h14.5" stroke="currentColor" stroke-width="1.7"/><path d="M15.2 11.4H20v3.2h-4.8a1.6 1.6 0 0 1 0-3.2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>';
$alipayIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="2.5" width="19" height="19" rx="5" fill="#1677ff"/><text x="12" y="16.4" text-anchor="middle" font-size="11.5" font-weight="700" font-family="sans-serif" fill="#fff">支</text></svg>';
$wechatIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="2.5" width="19" height="19" rx="5" fill="#07c160"/><path d="M9.4 7.9c-2.4 0-4.3 1.6-4.3 3.7 0 1.1.6 2.1 1.6 2.8l-.5 1.5 1.7-.9c.5.1.9.2 1.4.2h.5a3.4 3.4 0 0 1-.2-1.1c0-2 1.9-3.6 4.2-3.6h.5c-.5-1.5-2.3-2.6-4.4-2.6Z" fill="#fff"/><path d="M19.2 14.1c0-1.7-1.6-3-3.5-3s-3.5 1.3-3.5 3 1.6 3 3.5 3c.4 0 .9-.1 1.3-.2l1.3.7-.4-1.2c.8-.6 1.3-1.4 1.3-2.3Z" fill="#fff"/></svg>';
?>
<div class="cmx-pay-methods">
    <h2>选择支付方式</h2>
    <?php if ($balanceUsable): ?>
        <form class="cmx-pay-method" method="post" action="/shop/order/<?=rawurlencode($orderNo)?>/pay">
            <input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="method" value="balance">
            <div class="cmx-pay-label"><span class="cmx-pay-icon is-balance"><?=$walletIcon?></span><span class="cmx-pay-text"><strong>余额支付</strong><small>当前余额 <?=e(cmx_price((int)$wallet))?><?=$balanceEnough ? '' : '（余额不足）'?></small></span></div>
            <button class="cmx-btn is-primary" type="submit"<?=$balanceEnough ? '' : ' disabled'?>>余额支付</button>
        </form>
    <?php else: ?>
        <p class="cmx-muted">充值订单请选择在线支付。</p>
    <?php endif; ?>
    <?php if ($epay_enabled): ?>
        <?php foreach ($epay_types as $channel): ?>
            <form class="cmx-pay-method" method="post" action="/shop/order/<?=rawurlencode($orderNo)?>/pay">
                <input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="method" value="epay"><input type="hidden" name="channel" value="<?=e($channel)?>">
                <div class="cmx-pay-label"><span class="cmx-pay-icon is-brand"><?=$channel === 'wxpay' ? $wechatIcon : $alipayIcon?></span><span class="cmx-pay-text"><strong><?=$channel === 'wxpay' ? '微信支付' : '支付宝（易支付）'?></strong><small>跳转第三方收银台完成支付</small></span></div>
                <button class="cmx-btn" type="submit">去支付</button>
            </form>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($alipay_enabled): ?>
        <form class="cmx-pay-method" method="post" action="/shop/order/<?=rawurlencode($orderNo)?>/pay">
            <input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="method" value="alipay">
            <div class="cmx-pay-label"><span class="cmx-pay-icon is-brand"><?=$alipayIcon?></span><span class="cmx-pay-text"><strong>支付宝官方</strong><small>跳转支付宝网页支付</small></span></div>
            <button class="cmx-btn" type="submit">去支付</button>
        </form>
    <?php endif; ?>
    <?php if ($balanceUsable && !$balanceEnough && $hasGateway): ?><p class="cmx-pay-note">余额不足？<a href="/me?tab=charge">先去充值</a></p><?php endif; ?>
    <?php if (!$hasGateway && !($balanceUsable && $balanceEnough)): ?><p class="cmx-pay-note">暂未配置可用的支付方式，请联系管理员。</p><?php endif; ?>
</div>
