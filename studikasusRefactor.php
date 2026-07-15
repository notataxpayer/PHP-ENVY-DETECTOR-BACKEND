<?php
// // Kode setelah refaktorisasi (tanpa Feature Envy)
class ShoppingItemRefactored {
    public string $name;
    public float $price;
    public float $tax;

    public function __construct(string $name, float $price, float $tax = 1.0) {
        $this->name = $name;
        $this->price = $price;
        $this->tax = $tax;
    }

    // Tidak Envy: logika perhitungan tagihan dipindahkan ke kelas ini
    public function getTotalPrice(): float {
        return $this->price * $this->tax;
    }

    // Tidak Envy: membuat baris struk untuk item ini
    public function getReceiptLine(): string {
        $total = $this->getTotalPrice();
        return "{$this->name}: $total";
    }
}

class OrderGood {
    // Tidak Envy: menggunakan ShoppingItemRefactored->getTotalPrice() (logika dipindahkan)
    public function getBillTotal(array $items): float {
        $total = 0.0;
        foreach ($items as $item) {
            $total += $item->getTotalPrice();
        }
        return $total;
    }

    // Tidak Envy: menggunakan ShoppingItemRefactored->getReceiptLine() (logika dipindahkan)
    public function getReceiptString(array $items): string {
        $lines = [];
        foreach ($items as $item) {
            $lines[] = $item->getReceiptLine();
        }
        return implode("\n", $lines);
    }

    // Tidak Envy: membuat struk dengan memanfaatkan metode lain
    public function createReceipt(array $items): string {
        $bill = $this->getBillTotal($items);
        $receiptLines = $this->getReceiptString($items);
        return "Receipt\n$receiptLines\nTotal: $bill";
    }

    // Tidak Envy: menambah item ke daftar (tidak bergantung kelas lain)
    public function addItem(array &$items, ShoppingItemRefactored $item): void {
        $items[] = $item;
    }

    // Tidak Envy: menghitung jumlah item tanpa bergantung atribut kelas lain
    public function itemCount(array $items): int {
        return count($items);
    }
}
?>