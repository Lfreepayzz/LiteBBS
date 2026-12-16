<?= $partials->render('shop.paybox', [
    'order'=>$order,
    'wallet'=>$wallet,
    'epay_enabled'=>$epay_enabled,
    'epay_types'=>$epay_types,
    'alipay_enabled'=>$alipay_enabled,
]) ?>
