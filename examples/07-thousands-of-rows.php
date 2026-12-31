<?php

foreach ($query->toIterable() as $i => $product) {
    $product->changePrice($product->getCents() + 100);
    if ($i % 200 === 199) {
        $em->flush();
        $em->clear();
    }
}
$em->flush();
