<?php
session_start();

class MenuItem {
    private $name;
    private $price;
    
    public function __construct($name, $price) {
        $this->name = $name;
        $this->price = $price;
    }
    public function getName() { return $this->name; }
    public function getPrice() { return $this->price; }
}

abstract class Customer {
    protected $name;
    public function __construct($name) { $this->name = $name; }
    public function getName() { return $this->name; }
    abstract public function getDiscount();
}

class RegularCustomer extends Customer {
    public function getDiscount() { return 0; }
}

class MemberCustomer extends Customer {
    public function getDiscount() { return 0.1; }
}

class Order {
    private $item;
    private $qty;

    public function __construct($item, $qty) {
        $this->item = $item;
        $this->qty = $qty;
    }

    public function getTotal() {
        return $this->item->getPrice() * $this->qty;
    }

    public function toString() {
        return $this->item->getName() . " x {$this->qty} = Rp" .
               number_format($this->getTotal(), 0, ',', '.');
    }
}

class CafeSystem {
    public $menu = [];
    public $queue = [];
    public $stack = [];

    public function addMenu($m) { $this->menu[] = $m; }

    public function enqueueCustomer($c) { $this->queue[] = $c; }

    public function dequeueCustomer() {
        return empty($this->queue) ? null : array_shift($this->queue);
    }

    public function addHistory($order) {
        $this->stack[] = $order;
    }

    public function undoHistory() {
        return empty($this->stack) ? null : array_pop($this->stack);
    }
}

if (!isset($_SESSION['cafe'])) {
    $cafe = new CafeSystem();
    $cafe->addMenu(new MenuItem("Americano", 20000));
    $cafe->addMenu(new MenuItem("Latte", 25000));
    $cafe->addMenu(new MenuItem("Mocha", 30000));
    $cafe->addMenu(new MenuItem("Matcha", 22000));
    $_SESSION['cafe'] = serialize($cafe);
}

$cafe = unserialize($_SESSION['cafe']);
$output = "";

if (isset($_POST['add_customer'])) {
    $name = $_POST['cust_name'];
    $type = $_POST['cust_type'];

    $cust = ($type == "member") ? new MemberCustomer($name)
                                : new RegularCustomer($name);

    $cafe->enqueueCustomer($cust);
    $output = "<b>$name</b> masuk antrian!";
}

if (isset($_POST['order'])) {
    if (empty($cafe->queue)) {
        $output = "Antrian kosong!";
    } else {
        $menu = $cafe->menu[$_POST['menu_index']];
        $qty = intval($_POST['qty']);
        $cust = $cafe->queue[0];

        $order = new Order($menu, $qty);

        $discount = $order->getTotal() * $cust->getDiscount();
        $final = $order->getTotal() - $discount;

        $cafe->addHistory($order->toString());

        $output = "<b>Pesanan untuk {$cust->getName()}</b><br>" .
                  $order->toString() . "<br>" .
                  "Diskon: Rp" . number_format($discount, 0, ',', '.') . "<br>" .
                  "<b>Total Bayar: Rp" . number_format($final, 0, ',', '.') . "</b>";
    }
}

if (isset($_POST['undo'])) {
    $last = $cafe->undoHistory();
    $output = $last ? "Undo: $last" : "Riwayat kosong!";
}

if (isset($_POST['next'])) {
    $next = $cafe->dequeueCustomer();
    $output = $next ? "Customer berikutnya: <b>{$next->getName()}</b>" : "Antrian kosong!";
}

$_SESSION['cafe'] = serialize($cafe);

?>
<!DOCTYPE html>
<html>
<head>
    <title>CafeKita Fun</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1 class="title">☕ CafeKita — Kelompok 13 🎉</h1>

<div class="container">

    <!-- Tambah Customer -->
    <div class="card">
        <h2>Tambah Customer</h2>
        <form method="post">
            <input type="text" name="cust_name" placeholder="Nama" required>
            <select name="cust_type">
                <option value="regular">Regular</option>
                <option value="member">Member (Diskon)</option>
            </select>
            <button name="add_customer" class="btn primary">Tambah</button>
        </form>
    </div>

    <!-- Pemesanan -->
    <div class="card">
        <h2>Pesan Menu</h2>
        <form method="post">
            <select name="menu_index">
                <?php foreach ($cafe->menu as $i => $m): ?>
                    <option value="<?= $i ?>">
                        <?= $m->getName() ?> - Rp<?= number_format($m->getPrice(),0,',','.') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="qty" value="1" min="1">
            <button name="order" class="btn success">Proses Pesanan</button>
        </form>
    </div>

    <!-- Output -->
    <div class="card output">
        <h2>Output</h2>
        <?= $output ?>
    </div>

    <!-- Antrian -->
    <div class="card big">
        <h2>Antrian Customer (Queue)</h2>
        <ol>
            <?php foreach ($cafe->queue as $c): ?>
                <li><?= $c->getName() ?></li>
            <?php endforeach; ?>
        </ol>
        <form method="post">
            <button name="next" class="btn warn">Panggil Berikutnya</button>
        </form>
    </div>

    <!-- Riwayat -->
    <div class="card big">
        <h2>Riwayat Pesanan (Stack)</h2>
        <ul>
            <?php foreach (array_reverse($cafe->stack) as $s): ?>
                <li><?= $s ?></li>
            <?php endforeach; ?>
        </ul>
        <form method="post">
            <button name="undo" class="btn danger">Undo</button>
        </form>
    </div>

</div>

</body>
</html>
