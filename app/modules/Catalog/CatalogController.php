<?php
namespace App\Modules\Catalog;

use Core\Database;

final class CatalogController
{
    public function index(): void
    {
        $pdo = Database::pdo();
        $cats = $pdo->query('SELECT * FROM categories ORDER BY sort_order')->fetchAll();
        $items = $pdo->query(
            'SELECT m.*, c.name_vi category_vi, c.name_en category_en
             FROM menu_items m JOIN categories c ON c.category_id = m.category_id
             ORDER BY c.sort_order, m.sort_order'
        )->fetchAll();
        $ings = $pdo->query('SELECT * FROM ingredients ORDER BY (stock_qty <= min_qty) DESC, name')->fetchAll();
        $recipes = $pdo->query(
            'SELECT r.*, m.name_vi item_vi, i.name ing_name, i.unit
             FROM recipe r JOIN menu_items m ON m.item_id = r.item_id JOIN ingredients i ON i.ingredient_id = r.ingredient_id
             ORDER BY m.sort_order'
        )->fetchAll();
        layout('catalog/index', ['title' => t('nav.menu'), 'cats' => $cats, 'items' => $items, 'ings' => $ings, 'recipes' => $recipes]);
    }

    public function saveItem(): void
    {
        csrf_check();
        $pdo = Database::pdo();
        $id = int_input('item_id', 0);
        $data = [
            (int)input('category_id', 1),
            mb_strtoupper((string)input('code', '')),
            (string)input('name_vi', ''),
            (string)input('name_en', ''),
            (float)input('price', 0),
            (float)input('cost_price', 0),
            (string)input('unit', 'phần'),
            input('is_available') ? 1 : 0,
        ];
        if ($data[1] === '' || $data[2] === '') {
            flash('error', 'Mã món và tên món không được để trống.');
            redirect('/menu');
        }
        if ($id > 0) {
            $pdo->prepare('UPDATE menu_items SET category_id = ?, code = ?, name_vi = ?, name_en = ?, price = ?, cost_price = ?, unit = ?, is_available = ? WHERE item_id = ?')
                ->execute([...$data, $id]);
            flash('success', 'Đã cập nhật món ' . $data[2]);
        } else {
            $pdo->prepare('INSERT INTO menu_items (category_id, code, name_vi, name_en, price, cost_price, unit, is_available, sort_order) VALUES (?,?,?,?,?,?,?,?,(SELECT COALESCE(MAX(sort_order),0)+1 FROM menu_items mi))')
                ->execute($data);
            flash('success', 'Đã thêm món ' . $data[2]);
        }
        redirect('/menu');
    }

    public function deleteItem(string $id): void
    {
        csrf_check();
        $pdo = Database::pdo();
        $used = $pdo->prepare('SELECT COUNT(*) FROM sale_items WHERE item_id = ?');
        $used->execute([(int)$id]);
        if ((int)$used->fetchColumn() > 0) {
            $pdo->prepare('UPDATE menu_items SET is_available = 0 WHERE item_id = ?')->execute([(int)$id]);
            flash('warn', 'Món đã có giao dịch nên được chuyển sang trạng thái ngừng bán thay vì xoá.');
        } else {
            $pdo->prepare('DELETE FROM menu_items WHERE item_id = ?')->execute([(int)$id]);
            flash('success', 'Đã xoá món khỏi thực đơn.');
        }
        redirect('/menu');
    }

    public function saveStock(): void
    {
        csrf_check();
        $pdo = Database::pdo();
        $id = int_input('ingredient_id', 0);
        if ($id > 0) {
            $pdo->prepare('UPDATE ingredients SET stock_qty = ?, min_qty = ?, unit_cost = ?, expiry_date = ? WHERE ingredient_id = ?')
                ->execute([(float)input('stock_qty', 0), (float)input('min_qty', 0), (float)input('unit_cost', 0), (string)input('expiry_date', '') ?: null, $id]);
            flash('success', 'Đã cập nhật tồn kho nguyên vật liệu.');
        } else {
            $name = (string)input('name', '');
            if ($name !== '') {
                $pdo->prepare('INSERT INTO ingredients (name, unit, stock_qty, min_qty, unit_cost, expiry_date) VALUES (?,?,?,?,?,?)')
                    ->execute([$name, (string)input('unit', 'kg'), (float)input('stock_qty', 0), (float)input('min_qty', 0), (float)input('unit_cost', 0), (string)input('expiry_date', '') ?: null]);
                flash('success', 'Đã thêm nguyên vật liệu ' . $name);
            }
        }
        redirect('/menu');
    }
}