<?php

namespace App\Services\Reports;

/**
 * Columns the warehouse disclosure report can show.
 *
 * The array order is the order columns appear in the report, whatever order
 * the user picked them in. Columns marked `default` are the report's original
 * layout and are shown when the user has not chosen any columns.
 */
final class WarehouseReportColumns
{
    /**
     * @return array<string, array{label: string, default: bool, group: string, total: bool}>
     */
    public static function all(): array
    {
        return [
            'sequence' => ['label' => 'تسلسل', 'default' => true, 'group' => 'item', 'total' => false],
            'bound_number' => ['label' => 'رقم البيان', 'default' => true, 'group' => 'item', 'total' => false],
            'description' => ['label' => 'وصف البضاعة', 'default' => true, 'group' => 'item', 'total' => false],
            'product_name' => ['label' => 'اسم الصنف', 'default' => false, 'group' => 'item', 'total' => false],
            'barcode' => ['label' => 'الباركود', 'default' => false, 'group' => 'item', 'total' => false],
            'batch_number' => ['label' => 'رقم الدفعة (BN)', 'default' => false, 'group' => 'item', 'total' => false],
            'unit_measure' => ['label' => 'وحدة القياس', 'default' => false, 'group' => 'item', 'total' => false],
            'location' => ['label' => 'موقع التخزين', 'default' => false, 'group' => 'item', 'total' => false],
            'quantity' => ['label' => 'الكمية', 'default' => true, 'group' => 'quantities', 'total' => true],
            'remaining_quantity' => ['label' => 'المتبقي', 'default' => true, 'group' => 'quantities', 'total' => true],
            'outbound_quantity' => ['label' => 'الكمية المُخرجة', 'default' => false, 'group' => 'quantities', 'total' => true],
            'other_quantity' => ['label' => "الكمية الأخرى (Other\u{00A0}Qty)", 'default' => false, 'group' => 'quantities', 'total' => true],
            'remaining_other_quantity' => ['label' => 'المتبقي من الكمية الأخرى', 'default' => false, 'group' => 'quantities', 'total' => true],
            'custom_value' => ['label' => 'القيمة الجمركية عند الإدخال', 'default' => false, 'group' => 'values', 'total' => true],
            'remaining_custom_value' => ['label' => 'القيمة الجمركية', 'default' => true, 'group' => 'values', 'total' => true],
            'gross_weight' => ['label' => 'الوزن القائم عند الإدخال', 'default' => false, 'group' => 'values', 'total' => true],
            'remaining_gross_weight' => ['label' => 'الوزن القائم', 'default' => true, 'group' => 'values', 'total' => true],
            'net_weight' => ['label' => 'الوزن الصافي عند الإدخال', 'default' => false, 'group' => 'values', 'total' => true],
            'remaining_net_weight' => ['label' => 'الوزن الصافي المتبقي', 'default' => false, 'group' => 'values', 'total' => true],
            'cpm' => ['label' => 'CPM', 'default' => false, 'group' => 'values', 'total' => true],
            'custom_tariff_code' => ['label' => 'رمز التعرفة الجمركية', 'default' => false, 'group' => 'customs', 'total' => false],
            'inbound_date' => ['label' => 'ت.إدخال', 'default' => true, 'group' => 'dates', 'total' => false],
            'manifest_date' => ['label' => 'تاريخ البيان', 'default' => false, 'group' => 'dates', 'total' => false],
            'last_outbound_date' => ['label' => 'ت.إخراج', 'default' => true, 'group' => 'dates', 'total' => false],
            'expiry_date' => ['label' => 'ت.إنتهاء', 'default' => true, 'group' => 'dates', 'total' => false],
            'manifest_bound_number' => ['label' => 'الرقم', 'default' => true, 'group' => 'customs', 'total' => false],
            'manifest_type_number' => ['label' => 'نوع البيان', 'default' => true, 'group' => 'customs', 'total' => false],
            'manifest_year' => ['label' => 'سنة', 'default' => true, 'group' => 'customs', 'total' => false],
            'customs_entry_center' => ['label' => 'مركز', 'default' => true, 'group' => 'customs', 'total' => false],
            'country' => ['label' => 'بلد المنشأ', 'default' => false, 'group' => 'customs', 'total' => false],
            'clearance_company' => ['label' => 'شركة التخليص', 'default' => false, 'group' => 'customs', 'total' => false],
        ];
    }

    /**
     * Headings for grouping the columns in the column picker.
     *
     * @return array<string, string>
     */
    public static function groups(): array
    {
        return [
            'item' => __('Item details'),
            'quantities' => __('Quantities'),
            'values' => __('Values & weights'),
            'dates' => __('Dates'),
            'customs' => __('Customs declaration'),
        ];
    }

    /** @return list<string> */
    public static function defaults(): array
    {
        return array_keys(array_filter(self::all(), fn (array $column): bool => $column['default']));
    }

    /**
     * Turn the requested column keys (comma-separated string or array) into a
     * list of known keys in report order. Falls back to the defaults when
     * nothing valid was requested.
     *
     * @param  string|array<int, string>|null  $requested
     * @return list<string>
     */
    public static function resolve(string|array|null $requested): array
    {
        $requestedKeys = is_array($requested)
            ? $requested
            : explode(',', (string) $requested);
        $requestedKeys = array_map('trim', $requestedKeys);

        $selected = array_values(array_filter(
            array_keys(self::all()),
            fn (string $key): bool => in_array($key, $requestedKeys, true),
        ));

        return $selected === [] ? self::defaults() : $selected;
    }

    /** @return list<string> */
    public static function totalled(): array
    {
        return array_keys(array_filter(self::all(), fn (array $column): bool => $column['total']));
    }
}
