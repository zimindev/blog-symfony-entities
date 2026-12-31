<?php
namespace App;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Product
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\Column(length: 80)] private string $name,
        #[ORM\Column] private int $cents,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getPrice(): float { return $this->cents / 100; }

    public function changePrice(int $cents): void
    {
        if ($cents <= 0) {
            throw new \InvalidArgumentException('The price must be positive');
        }
        $this->cents = $cents;
    }
}

create_tables();
$em = service(EntityManagerInterface::class);

$coffee = new Product('Coffee', 24050);
$em->persist($coffee);                      // remember it
$em->persist(new Product('Tea', 8000));
echo 'Before flush: '; var_dump($coffee->getId());
$em->flush();                               // now the SQL has gone
echo 'After flush:  '; var_dump($coffee->getId());

$coffee->changePrice(26000);
$em->flush();                               // UPDATE, without persist

$products = $em->getRepository(Product::class);
$em->clear();                               // forget the objects, read again
foreach ($products->findBy([], ['name' => 'DESC']) as $product) {
    printf("%d. %s: %.2f UAH\n", $product->getId(), $product->getName(), $product->getPrice());
}

$em->remove($products->findOneBy(['name' => 'Tea']));
$em->flush();
echo 'Left: ', $products->count(), "\n";
echo 'One object: '; var_dump($products->find(1) === $products->find(1));
