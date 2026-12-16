<?php
$orderNo = (string)$order['order_no'];
$amount = (int)$order['amount_cents'];
$type = (string)$order['type'];
$typeLabel = match ($type) { 'charge'=>'余额充值', 'vip'=>'会员开通', default=>'资源购买' };
?>
<div class="cmx-wrap cmx-cashier">
    <nav class="cmx-crumbs" aria-label="面包屑"><a href="/">首页</a><span>/</span><b>收银台</b></nav>
    <div class="cmx-cashier-grid">
        <section class="cmx-cashier-main">
            <div class="cmx-cashier-head">
                <p class="cmx-eyebrow">CHECKOUT</p>
                <h1>订单支付</h1>
                <p>订单号 <code><?=e($orderNo)?></code></p>
            </div>
            <div class="cmx-paybox">
                <div class="cmx-paybox-amount"><span>应付金额</span><strong><?=e(cmx_price($amount))?></strong></div>
                <?= $partials->render('shop.paybox', [
                    'order'=>$order,
                    'wallet'=>$wallet,
                    'epay_enabled'=>$epay_enabled,
                    'epay_types'=>$epay_types,
                    'alipay_enabled'=>$alipay_enabled,
                ]) ?>
            </div>
        </section>
        <aside class="cmx-cashier-side">
            <div class="cmx-order-summary">
                <h2>订单信息</h2>
                <dl>
                    <div><dt>类型</dt><dd><?=e($typeLabel)?></dd></div>
                    <div><dt>内容</dt><dd><?=e((string)$order['subject'])?></dd></div>
                    <div><dt>金额</dt><dd class="cmx-price"><?=e(cmx_price($amount))?></dd></div>
                    <div><dt>状态</dt><dd><?=e(cmx_order_status_label((string)$order['status']))?></dd></div>
                    <div><dt>创建时间</dt><dd><?=e(substr((string)$order['created_at'], 0, 16))?></dd></div>
                </dl>
                <a class="cmx-link" href="/shop/order/<?=rawurlencode($orderNo)?>">查看订单详情 →</a>
                <form method="post" action="/shop/order/<?=rawurlencode($orderNo)?>/cancel" data-confirm="确认关闭该订单？"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button class="cmx-btn is-small is-wide" type="submit">关闭订单</button></form>
            </div>
        </aside>
    </div>
</div>
