<?php
$orderNo = (string)$order['order_no'];
$status = (string)$order['status'];
$typeLabel = match ((string)$order['type']) { 'charge'=>'余额充值', 'vip'=>'会员开通', default=>'资源购买' };
?>
<div class="cmx-wrap cmx-page cmx-order-page">
    <nav class="cmx-crumbs" aria-label="面包屑"><a href="/">首页</a><span>/</span><a href="/me?tab=orders">我的订单</a><span>/</span><b>订单详情</b></nav>
    <header class="cmx-page-head">
        <div>
            <p class="cmx-eyebrow">ORDER DETAIL</p>
            <h1><?=e(cmx_order_status_label($status))?></h1>
            <p>订单号 <code><?=e($orderNo)?></code></p>
        </div>
        <span class="cmx-status <?=$status === 'paid' ? 'is-ok' : ($status === 'pending' ? 'is-wait' : 'is-muted')?>"><?=e(cmx_order_status_label($status))?></span>
    </header>
    <div class="cmx-order-detail">
        <dl>
            <div><dt>订单类型</dt><dd><?=e($typeLabel)?></dd></div>
            <div><dt>订单内容</dt><dd><?=e((string)$order['subject'])?></dd></div>
            <div><dt>订单金额</dt><dd class="cmx-price"><?=e(cmx_price((int)$order['amount_cents']))?></dd></div>
            <div><dt>支付通道</dt><dd><?=e((string)($order['gateway'] !== '' ? $order['gateway'] : '-'))?></dd></div>
            <div><dt>第三方交易号</dt><dd><code><?=e((string)($order['trade_no'] ?? '') !== '' ? $order['trade_no'] : '-')?></code></dd></div>
            <div><dt>创建时间</dt><dd><?=e(substr((string)$order['created_at'], 0, 16))?></dd></div>
            <div><dt>支付时间</dt><dd><?=e($order['paid_at'] ? substr((string)$order['paid_at'], 0, 16) : '-')?></dd></div>
        </dl>
        <div class="cmx-order-detail-actions">
            <?php if ($status === 'pending'): ?>
                <a class="cmx-btn is-primary" href="/shop/pay/<?=rawurlencode($orderNo)?>">去支付</a>
                <form method="post" action="/shop/order/<?=rawurlencode($orderNo)?>/cancel" data-confirm="确认关闭该订单？"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button class="cmx-btn is-small" type="submit">关闭订单</button></form>
            <?php elseif ($status === 'paid'): ?>
                <a class="cmx-btn is-primary" href="<?=e((string)$return_url)?>">查看内容</a>
            <?php endif; ?>
            <a class="cmx-btn" href="/me?tab=orders">返回订单列表</a>
        </div>
    </div>
</div>
