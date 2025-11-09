<?php
session_start();

const DB_PATH = __DIR__ . '/data/orders.db';

$products = [
    'Вино' => [
        ['id' => 'wine-cab', 'name' => 'Каберне Совиньон', 'description' => 'Сухое красное вино из Чили', 'price' => 1490],
        ['id' => 'wine-chard', 'name' => 'Шардоне', 'description' => 'Белое вино с фруктовыми нотами', 'price' => 1290],
    ],
    'Водка' => [
        ['id' => 'vodka-classic', 'name' => 'Русская Классика', 'description' => 'Традиционная водка 40%', 'price' => 790],
        ['id' => 'vodka-premium', 'name' => 'Премиальная', 'description' => 'Фильтрованная на серебре', 'price' => 1190],
    ],
    'Виски и Ром' => [
        ['id' => 'whisky-highland', 'name' => 'Хайленд Виски', 'description' => 'Выдержка 12 лет', 'price' => 3290],
        ['id' => 'rum-carib', 'name' => 'Карибский Ром', 'description' => 'Темный ром из Тринидада', 'price' => 1890],
    ],
    'Пиво' => [
        ['id' => 'beer-craft', 'name' => 'Крафтовое IPA', 'description' => 'Цитрусовый аромат', 'price' => 390],
        ['id' => 'beer-lager', 'name' => 'Лагер Светлый', 'description' => 'Классический лагер', 'price' => 320],
    ],
    'Коньяк' => [
        ['id' => 'cognac-vsop', 'name' => 'Коньяк VSOP', 'description' => 'Богатый вкус и ванильные ноты', 'price' => 2790],
        ['id' => 'cognac-classic', 'name' => 'Коньяк Классический', 'description' => 'Выдержка 5 лет', 'price' => 2390],
    ],
    'Шампанское' => [
        ['id' => 'champagne-brut', 'name' => 'Брют', 'description' => 'Игристое сухое шампанское', 'price' => 1990],
        ['id' => 'champagne-rose', 'name' => 'Розе', 'description' => 'Розовое игристое с клубничными нотами', 'price' => 2190],
    ],
];

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $productId = $_POST['product_id'] ?? '';
        foreach ($products as $category => $items) {
            foreach ($items as $product) {
                if ($product['id'] === $productId) {
                    $_SESSION['cart'][] = $product;
                    $message = "Товар «{$product['name']}» добавлен в корзину.";
                    break 2;
                }
            }
        }
    }

    if ($action === 'clear_cart') {
        $_SESSION['cart'] = [];
        $message = 'Корзина очищена.';
    }

    if ($action === 'order') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (!$name || !$phone || !$address) {
            $error = 'Пожалуйста, заполните все поля формы заказа.';
        } elseif (empty($_SESSION['cart'])) {
            $error = 'Добавьте товары в корзину перед оформлением заказа.';
        } else {
            try {
                if (!is_dir(__DIR__ . '/data')) {
                    mkdir(__DIR__ . '/data', 0777, true);
                }
                $pdo = new PDO('sqlite:' . DB_PATH);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->exec('CREATE TABLE IF NOT EXISTS orders (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    customer_name TEXT NOT NULL,
                    phone TEXT NOT NULL,
                    address TEXT NOT NULL,
                    items TEXT NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )');

                $stmt = $pdo->prepare('INSERT INTO orders (customer_name, phone, address, items) VALUES (:name, :phone, :address, :items)');
                $stmt->execute([
                    ':name' => $name,
                    ':phone' => $phone,
                    ':address' => $address,
                    ':items' => json_encode($_SESSION['cart'], JSON_UNESCAPED_UNICODE),
                ]);

                $_SESSION['cart'] = [];
                $message = 'Спасибо! Ваш заказ принят, оператор свяжется с вами в ближайшее время.';
            } catch (Exception $e) {
                $error = 'Ошибка при сохранении заказа. Попробуйте позже.';
            }
        }
    }
}

function getCartTotal(array $cart): int
{
    return array_reduce($cart, fn ($total, $item) => $total + ($item['price'] ?? 0), 0);
}

?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Доставка алкоголя в СПб круглосуточно с быстрой доставкой по всему городу. Вино, водка, виски, ром, пиво, коньяк и шампанское с доставкой домой.">
    <title>Доставка алкоголя в СПб круглосуточно | ALCO Express</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="hero">
        <div class="container hero__content">
            <h1>Доставка алкоголя в СПб круглосуточно</h1>
            <p>ALCO Express — ваш надежный сервис доставки алкогольных напитков в Санкт-Петербурге 24/7. Быстро, удобно и законно.</p>
            <a class="button button--primary" href="#catalog">Перейти в каталог</a>
        </div>
    </header>

    <nav class="top-nav">
        <div class="container top-nav__content">
            <span class="logo">ALCO Express</span>
            <div class="contact-mini">
                <a href="tel:+78120000000">+7 (812) 000-00-00</a>
                <span>Круглосуточно</span>
            </div>
        </div>
    </nav>

    <main>
        <section class="container features" id="advantages">
            <h2>Почему выбирают нашу доставку алкоголя в СПб</h2>
            <div class="features__grid">
                <article class="feature-card">
                    <h3>Моментальный запуск доставки</h3>
                    <p>Среднее время доставки по Санкт-Петербургу — 45 минут. Вы получаете напитки быстро и без лишних ожиданий.</p>
                </article>
                <article class="feature-card">
                    <h3>Оригинальная продукция</h3>
                    <p>Мы работаем только с сертифицированными поставщиками и гарантируем подлинность каждого напитка.</p>
                </article>
                <article class="feature-card">
                    <h3>Круглосуточная служба поддержки</h3>
                    <p>Операторы доступны 24/7 — помогут подобрать напитки и оформят заказ за вас.</p>
                </article>
            </div>
        </section>

        <section class="seo-text" id="about">
            <div class="container">
                <h2>ALCO Express — доставка алкоголя в СПб</h2>
                <p>Ищете, где заказать доставку алкоголя в СПб? Мы помогаем праздникам случаться в любой день недели и в любое время суток. В нашем каталоге — популярные позиции вина, водки, виски, рома, пива, коньяка и шампанского. Мы соблюдаем все требования законодательства: реализуем продукцию только совершеннолетним клиентам и строго контролируем возраст при передаче заказа. Оформляйте доставку алкоголя в Санкт-Петербурге круглосуточно и выбирайте напитки, которые подойдут к вашему событию, — от камерных вечеринок до больших корпоративов.</p>
            </div>
        </section>

        <section class="container catalog" id="catalog">
            <h2>Каталог напитков</h2>
            <?php foreach ($products as $category => $items): ?>
                <div class="catalog__category">
                    <h3><?= htmlspecialchars($category) ?></h3>
                    <div class="catalog__grid">
                        <?php foreach ($items as $product): ?>
                            <article class="product-card">
                                <h4><?= htmlspecialchars($product['name']) ?></h4>
                                <p class="product-card__description"><?= htmlspecialchars($product['description']) ?></p>
                                <p class="product-card__price"><?= number_format($product['price'], 0, ',', ' ') ?> ₽</p>
                                <form method="post">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['id']) ?>">
                                    <button type="submit" class="button">Добавить в корзину</button>
                                </form>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="container cart" id="cart">
            <h2>Корзина</h2>
            <?php if ($message): ?>
                <div class="alert alert--success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert--error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!empty($_SESSION['cart'])): ?>
                <ul class="cart__list">
                    <?php foreach ($_SESSION['cart'] as $item): ?>
                        <li class="cart__item">
                            <span><?= htmlspecialchars($item['name']) ?></span>
                            <span><?= number_format($item['price'], 0, ',', ' ') ?> ₽</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="cart__total">Итого: <?= number_format(getCartTotal($_SESSION['cart']), 0, ',', ' ') ?> ₽</div>
                <form method="post" class="cart__clear-form">
                    <input type="hidden" name="action" value="clear_cart">
                    <button type="submit" class="button button--secondary">Очистить корзину</button>
                </form>
            <?php else: ?>
                <p>Корзина пока пуста. Добавьте напитки из каталога.</p>
            <?php endif; ?>
        </section>

        <section class="container order" id="order">
            <h2>Оформление заказа</h2>
            <form method="post" class="order-form">
                <input type="hidden" name="action" value="order">
                <label>
                    <span>Имя</span>
                    <input type="text" name="name" placeholder="Ваше имя" required>
                </label>
                <label>
                    <span>Телефон</span>
                    <input type="tel" name="phone" placeholder="+7 (___) ___-__-__" required>
                </label>
                <label>
                    <span>Адрес доставки</span>
                    <textarea name="address" rows="3" placeholder="Улица, дом, квартира" required></textarea>
                </label>
                <button type="submit" class="button button--primary">Оформить заказ</button>
                <p class="order-form__note">Оформляя заказ, вы подтверждаете, что вам исполнилось 18 лет.</p>
            </form>
        </section>

        <section class="contacts" id="contacts">
            <div class="container contacts__content">
                <h2>Контакты</h2>
                <div class="contacts__grid">
                    <div>
                        <h3>Телефон</h3>
                        <a href="tel:+78120000000">+7 (812) 000-00-00</a>
                    </div>
                    <div>
                        <h3>Email</h3>
                        <a href="mailto:info@alcoexpress.ru">info@alcoexpress.ru</a>
                    </div>
                    <div>
                        <h3>Адрес склада</h3>
                        <p>Санкт-Петербург, наб. Обводного канала, 120</p>
                    </div>
                    <div>
                        <h3>Соцсети</h3>
                        <p><a href="#">VK</a> · <a href="#">Telegram</a></p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container footer__content">
            <p>© <?= date('Y') ?> ALCO Express. Доставка алкоголя в СПб круглосуточно.</p>
            <a href="#advantages">Наши преимущества</a>
        </div>
    </footer>
</body>
</html>
