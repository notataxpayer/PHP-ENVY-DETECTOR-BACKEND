<?php
// Kode sebelum refaktorisasi (mengandung Feature Envy)
class ShoppingItem {
    public string $name;
    public float $price;
    public float $tax;

    public function __construct(string $name, float $price, float $tax = 1.0) {
        $this->name = $name;
        $this->price = $price;
        $this->tax = $tax;
    }
}

class OrderBad {
    // Feature Envy: Menghitung total tagihan dengan mengakses atribut ShoppingItem (price, tax)
    // Fix: seharusnya logika perhitungan dipindahkan ke kelas ShoppingItem
    public function getBillTotal(array $items): float {
        $total = 0.0;
        foreach ($items as $item) {
            $total += $item->price * $item->tax;
        }
        return $total;
    }

    // Feature Envy: Menghasilkan string struk dengan mengakses atribut ShoppingItem (name, price, tax)
    // Fix: seharusnya logika ini dipindahkan ke kelas ShoppingItem
    public function getReceiptString(array $items): string {
        $lines = [];
        foreach ($items as $item) {
            $lines[] = "{$item->name}: " . ($item->price * $item->tax);
        }
        return implode("\n", $lines);
    }

    // Feature Envy: Membuat string struk, bergantung pada metode di atas
    // Fix: lebih baik pisahkan ke metode di ShoppingItem atau ekstrak bagian perhitungan
    public function createReceipt(array $items): string {
        $bill = $this->getBillTotal($items);
        $receiptLines = $this->getReceiptString($items);
        return "Receipt\n$receiptLines\nTotal: $bill";
    }

    // Feature Envy: Mengakses atribut ShoppingItem (name) untuk daftar nama item
    // Fix: bisa tetap di sini, tidak bergantung data luar (tidak perlu refaktor)
    public function getItemNames(array $items): array {
        $names = [];
        foreach ($items as $item) {
            $names[] = $item->name;
        }
        return $names;
    }

    // Feature Envy: Menemukan item termahal berdasarkan harga * pajak
    // Fix: seharusnya logika ini dipindahkan ke kelas ShoppingItem (misal buat metode perbandingan)
    public function mostExpensiveItem(array $items) {
        $maxValue = 0.0;
        $maxItem = null;
        foreach ($items as $item) {
            $value = $item->price * $item->tax;
            if ($value > $maxValue) {
                $maxValue = $value;
                $maxItem = $item;
            }
        }
        return $maxItem;
    }
}
?> 
