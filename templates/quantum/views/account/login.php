<?php
declare(strict_types=1);
?>
<section class="qx-auth">
  <div class="qx-auth-copy">
    <p class="qx-eyebrow"><span class="qx-pulse"></span>MEMBER ACCESS</p>
    <h1>回到你的<br><span class="qx-grad">讨论现场</span></h1>
    <p>登录后可以发布主题、参与回复、收藏内容，并接收你关注的讨论动态。</p>
    <ul class="qx-auth-list">
      <li><span aria-hidden="true">◇</span>实时接收回复与私信提醒</li>
      <li><span aria-hidden="true">◇</span>收藏高质量讨论，建立知识索引</li>
      <li><span aria-hidden="true">◇</span>跨设备同步你的社区身份</li>
    </ul>
  </div>
  <div class="qx-auth-card">
    <div class="qx-auth-head"><span class="qx-mono">SECURE / SIGN IN</span><span class="qx-live-dot" aria-hidden="true"></span></div>
    <?= $content ?>
    <p class="qx-auth-alt">还没有账号？<a href="/register">创建账号 →</a></p>
  </div>
</section>
