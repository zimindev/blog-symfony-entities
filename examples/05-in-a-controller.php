<?php

#[Route('/products/{id}', methods: ['GET'])]
public function show(Product $product): Response
{
    return $this->render('product/show.html.twig', ['product' => $product]);
}

#[Route('/products/{id}/delete', methods: ['POST'])]
public function delete(Product $product, EntityManagerInterface $em): Response
{
    $em->remove($product);
    $em->flush();

    return $this->redirectToRoute('product_index');
}
