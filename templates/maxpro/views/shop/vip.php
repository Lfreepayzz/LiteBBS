<?php
$vipName = cmx_setting('vip_name', 'VIP会员');
$isVip = $vip_until !== null;
?>
<section class="cmx-vip-hero">
    <div class="cmx-wrap cmx-vip-hero-grid">
        <div>
            <p class="cmx-eyebrow">MEMBERSHIP CLUB</p>
            <h1>开通<?=e($vipName)?><br>解锁全站资源</h1>
            <p>付费资源免费下载、每日更多下载次数、专属会员标识。一次开通，立即生效。</p>
            <?php if ($isVip): ?>
                <div class="cmx-vip-status-card"><span class="cmx-vip-badge">VIP 生效中</span><strong>有效期至 <?=e(substr((string)$vip_until, 0, 16))?></strong></div>
            <?php elseif (!is_array($viewer)): ?>
                <a class="cmx-btn is-primary" href="/login">登录后开通</a>
            <?php endif; ?>
        </div>
        <div class="cmx-vip-perks">
            <div><strong>01</strong><span>付费资源免费下载</span></div>
            <div><strong>02</strong><span>每日下载次数翻倍</span></div>
            <div><strong>03</strong><span>会员专属身份标识</span></div>
            <div><strong>04</strong><span>新资源优先获取</span></div>
        </div>
    </div>
</section>

<div class="cmx-wrap cmx-vip-body">
    <div class="cmx-section-head"><div><p class="cmx-eyebrow">CHOOSE A PLAN</p><h2>选择会员套餐</h2></div></div>
    <div class="cmx-plan-grid is-large">
        <?php foreach ($plans as $plan): ?>
            <div class="cmx-plan-card">
                <span class="cmx-plan-name"><?=e((string)$plan['name'])?></span>
                <strong class="cmx-plan-price"><?=e(cmx_price((int)$plan['price_cents']))?></strong>
                <small><?=(int)$plan['days']?> 天会员权益</small>
                <?php if (is_array($viewer)): ?>
                    <form method="post" action="/shop/vip/buy" data-cmx-pay><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="plan" value="<?=e((string)$plan['id'])?>"><button class="cmx-btn is-primary is-wide" type="submit">立即开通</button></form>
                <?php else: ?>
                    <a class="cmx-btn is-primary is-wide" href="/login">登录后开通</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if (!$plans): ?><p class="cmx-empty">管理员尚未配置会员套餐。</p><?php endif; ?>
    </div>

    <section class="cmx-vip-intro">
        <div class="cmx-section-head"><div><p class="cmx-eyebrow">MEMBERSHIP GUIDE</p><h2>会员介绍</h2></div></div>
        <div class="cmx-vip-intro-grid">
            <div class="cmx-vip-intro-main">
                <p>开通<?=e($vipName)?>后，站内全部付费资源可免费下载，每日下载次数上限翻倍，并享有会员专属标识与新资源优先获取权限。会员按天计算，一次开通全站通用。</p>
                <ol class="cmx-vip-steps">
                    <li><strong>01</strong><div><b>选择套餐</b><span>按需选择不同时长的套餐，权益一致，一次开通即可全站使用。</span></div></li>
                    <li><strong>02</strong><div><b>完成支付</b><span>选择在线支付并完成付款，系统确认到账后自动开通会员。</span></div></li>
                    <li><strong>03</strong><div><b>立即生效</b><span>开通后无需其他操作，付费资源即可直接下载。</span></div></li>
                </ol>
            </div>
            <aside class="cmx-vip-faq">
                <h3>常见问题</h3>
                <dl>
                    <div><dt>会员如何续费？</dt><dd>再次购买任意套餐即可，新时长会在当前到期时间上自动顺延，不会覆盖剩余天数。</dd></div>
                    <div><dt>会员到期后权益怎么办？</dt><dd>到期后付费资源需单独购买，已下载到本地的文件不受影响。</dd></div>
                    <div><dt>会员权益可以转让吗？</dt><dd>会员权益与账号绑定，仅限本人使用，不可转让或共享。</dd></div>
                </dl>
            </aside>
        </div>
    </section>
</div>
