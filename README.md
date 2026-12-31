# Doctrine in Symfony: Entities and CRUD 🏛️

![Doctrine in Symfony: Entities and CRUD](cover.png)

> Create Doctrine entities with attributes, save, find, change and delete records, and understand persist, flush and the identity map.

📖 Read on the blog: [blog.zimin.dev/symfony-doctrine-entities-create-read-update-delete](https://blog.zimin.dev/symfony-doctrine-entities-create-read-update-delete/)

▶️ Live demo: [zimindev.github.io/blog-symfony-entities](https://zimindev.github.io/blog-symfony-entities/)

Hi, friends! Doctrine turns rows of a table into ordinary PHP objects. You change an object, and Doctrine works out which SQL to send. The demo works with a real SQLite database in the memory of the browser.

```php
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
```

## Install

```bash
composer require symfony/orm-pack
composer require --dev symfony/maker-bundle
php bin/console doctrine:database:create
php bin/console make:entity Product
```

`.env.local`:

```text
DATABASE_URL="mysql://user:password@127.0.0.1:3306/shop?serverVersion=8.0.32&charset=utf8mb4"
```

Write the real version of your database: Doctrine chooses the SQL dialect by it.

## persist and flush

- `persist()`: watch this new object. No SQL yet.
- `flush()`: compare all the objects with how they were and send the changes in one transaction.

Call `flush()` once at the end, not in a loop. For objects that came from the database `persist()` is not needed.

## Columns

```php
#[ORM\Column(length: 180, unique: true)]
private string $email;

#[ORM\Column(type: Types::TEXT, nullable: true)]
private ?string $description = null;

#[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
private string $price;

#[ORM\Column]
private array $settings = [];                       // JSON

#[ORM\Column(enumType: Status::class)]
private Status $status = Status::New;
```

Doctrine takes the type from PHP. Money keep in cents as `int` or as `decimal`, never `float`.

## An entity is not just an array

Notice the method `changePrice()`: it does not allow a negative price. A constructor with required values does not allow a product without a name. This way wrong data does not even get to the database.

MakerBundle generates a setter for each field. Delete the ones that nobody needs.

## In a controller

```php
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
```

## Events of an entity

```php
#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class Product
{
    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
```

## Thousands of rows

Doctrine remembers every object, and memory runs out. Go in portions:

```php
foreach ($query->toIterable() as $i => $product) {
    $product->changePrice($product->getCents() + 100);
    if ($i % 200 === 199) {
        $em->flush();
        $em->clear();
    }
}
$em->flush();
```

Read more: [Databases and Doctrine](https://symfony.com/doc/current/doctrine.html) in the documentation.

## Code examples

The demo is in `index.html`, `style.css` and `script.js`. It runs a real Symfony application in the browser with [php-wasm](https://github.com/seanmorris/php-wasm) and [blog-symfony-playground](https://github.com/zimindev/blog-symfony-playground). All snippets from the article as separate files:

- [01-intro.php](examples/01-intro.php)
- [02-install.sh](examples/02-install.sh)
- [03-install.txt](examples/03-install.txt)
- [04-columns.php](examples/04-columns.php)
- [05-in-a-controller.php](examples/05-in-a-controller.php)
- [06-events-of-an-entity.php](examples/06-events-of-an-entity.php)
- [07-thousands-of-rows.php](examples/07-thousands-of-rows.php)

---

Author: [Sasha Zimin](https://zimin.dev) · Blog: [blog.zimin.dev](https://blog.zimin.dev)
