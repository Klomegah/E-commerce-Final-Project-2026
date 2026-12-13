<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - Admin totals: paid revenue, orders over time, top prints, size, country, and service.
 *
 * Independent thought and direction:
 * - CrownCare had dashboard counts for orders and bookings. I wanted the same kind of view for prints, presets, and services.
 * - I checked the figures against orders I had actually paid in test, not only against an empty chart.
 */

require_once __DIR__ . '/../core/db_class.php';

/*
 * Reporting for the admin Analytics page. Revenue counts paid orders and
 * bookings only, dated by when they were paid, and leaves out anything
 * cancelled, refunded or declined.
 */
class AnalyticsClass extends Database
{
    private const PAID_ORDER = "o.paid_at IS NOT NULL AND o.status NOT IN ('cancelled', 'refunded')";
    private const PAID_BOOKING = "b.paid_at IS NOT NULL AND b.status NOT IN ('cancelled', 'declined')";

    public function summary($since)
    {
        $o = $this->fetchOne(
            'SELECT COUNT(*) AS orders, COALESCE(SUM(COALESCE(o.total_ghs, o.total)), 0) AS revenue
             FROM askphotos_orders o WHERE ' . self::PAID_ORDER . ' AND o.paid_at >= ?',
            's', [$since]
        );
        $units = $this->fetchOne(
            'SELECT COALESCE(SUM(i.qty), 0) AS n FROM askphotos_order_items i JOIN askphotos_orders o ON o.order_id = i.order_id
             WHERE ' . self::PAID_ORDER . ' AND o.paid_at >= ?',
            's', [$since]
        );
        $b = $this->fetchOne(
            'SELECT COUNT(*) AS bookings, COALESCE(SUM(b.amount), 0) AS revenue
             FROM askphotos_bookings b WHERE ' . self::PAID_BOOKING . ' AND b.paid_at >= ?',
            's', [$since]
        );
        $enq = $this->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(paid_at IS NOT NULL) AS paid
             FROM askphotos_bookings WHERE created_at >= ?",
            's', [$since]
        );
        $refunds = $this->fetchOne(
            "SELECT COUNT(*) AS n, COALESCE(SUM(COALESCE(total_ghs, total)), 0) AS amount FROM askphotos_orders
             WHERE status = 'refunded' AND paid_at >= ?",
            's', [$since]
        );
        $abandoned = $this->fetchOne(
            "SELECT COUNT(*) AS n FROM askphotos_orders WHERE status = 'failed' AND created_at >= ?",
            's', [$since]
        );

        return [
            'print_revenue' => (float) $o['revenue'],
            'orders' => (int) $o['orders'],
            'avg_order' => $o['orders'] ? (float) $o['revenue'] / $o['orders'] : 0,
            'units' => (int) $units['n'],
            'service_revenue' => (float) $b['revenue'],
            'paid_bookings' => (int) $b['bookings'],
            'enquiries' => (int) $enq['total'],
            'conversion' => $enq['total'] ? round(100 * $enq['paid'] / $enq['total']) : 0,
            'refunds' => (int) $refunds['n'],
            'refund_amount' => (float) $refunds['amount'],
            'abandoned' => (int) $abandoned['n'],
        ];
    }

    /** Revenue per period for prints and services. $unit is 'day' or 'month'. */
    public function revenueSeries($since, $unit)
    {
        $fmt = $unit === 'day' ? '%Y-%m-%d' : '%Y-%m';
        $prints = $this->fetchAll(
            "SELECT DATE_FORMAT(o.paid_at, '$fmt') AS period, SUM(COALESCE(o.total_ghs, o.total)) AS amount, COUNT(*) AS n
             FROM askphotos_orders o WHERE " . self::PAID_ORDER . ' AND o.paid_at >= ? GROUP BY period',
            's', [$since]
        );
        $services = $this->fetchAll(
            "SELECT DATE_FORMAT(b.paid_at, '$fmt') AS period, SUM(b.amount) AS amount
             FROM askphotos_bookings b WHERE " . self::PAID_BOOKING . ' AND b.paid_at >= ? GROUP BY period',
            's', [$since]
        );

        $series = [];
        $cursor = new DateTime($since);
        $end = new DateTime();
        $step = $unit === 'day' ? 'P1D' : 'P1M';
        $phpFmt = $unit === 'day' ? 'Y-m-d' : 'Y-m';
        if ($unit === 'month') {
            $cursor->modify('first day of this month');
        }
        while ($cursor <= $end) {
            $series[$cursor->format($phpFmt)] = ['prints' => 0.0, 'services' => 0.0, 'orders' => 0];
            $cursor->add(new DateInterval($step));
        }
        foreach ($prints as $r) {
            if (isset($series[$r['period']])) {
                $series[$r['period']]['prints'] = (float) $r['amount'];
                $series[$r['period']]['orders'] = (int) $r['n'];
            }
        }
        foreach ($services as $r) {
            if (isset($series[$r['period']])) {
                $series[$r['period']]['services'] = (float) $r['amount'];
            }
        }
        return $series;
    }

    public function topPrints($since, $limit = 8)
    {
        return $this->fetchAll(
            'SELECT i.print_title, i.print_code, SUM(i.qty) AS units,
                    SUM(i.qty * i.unit_price * (COALESCE(o.total_ghs, o.total) / NULLIF(o.total, 0))) AS revenue
             FROM askphotos_order_items i JOIN askphotos_orders o ON o.order_id = i.order_id
             WHERE ' . self::PAID_ORDER . ' AND o.paid_at >= ?
             GROUP BY i.print_code, i.print_title ORDER BY revenue DESC LIMIT ?',
            'si', [$since, (int) $limit]
        );
    }

    /** Units and revenue grouped by medium, size or frame. */
    public function breakdown($since, $by)
    {
        if ($by === 'size') {
            return $this->sizeBreakdown($since);
        }
        $expr = [
            'medium' => "TRIM(SUBSTRING_INDEX(i.variant_label, '·', -1))",
            'frame' => 'i.frame',
        ][$by];
        return $this->fetchAll(
            "SELECT $expr AS label, SUM(i.qty) AS units,
                    SUM(i.qty * i.unit_price * (COALESCE(o.total_ghs, o.total) / NULLIF(o.total, 0))) AS revenue
             FROM askphotos_order_items i JOIN askphotos_orders o ON o.order_id = i.order_id
             WHERE " . self::PAID_ORDER . ' AND o.paid_at >= ?
             GROUP BY label ORDER BY revenue DESC',
            's', [$since]
        );
    }

    /** Catalog sizes first (A1, A2, …), then any older sold labels. */
    public function sizeBreakdown($since)
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS askphotos_print_sizes (
                size_id INT AUTO_INCREMENT PRIMARY KEY,
                label VARCHAR(40) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                UNIQUE KEY uq_size_label (label)
            ) ENGINE=InnoDB"
        );
        $catalog = $this->fetchAll(
            'SELECT label FROM askphotos_print_sizes WHERE is_active = 1 ORDER BY sort_order ASC, label ASC'
        );
        $sold = $this->fetchAll(
            "SELECT COALESCE(NULLIF(v.size_label, ''), TRIM(SUBSTRING_INDEX(i.variant_label, '·', 1))) AS label,
                    SUM(i.qty) AS units,
                    SUM(i.qty * i.unit_price * (COALESCE(o.total_ghs, o.total) / NULLIF(o.total, 0))) AS revenue
             FROM askphotos_order_items i
             JOIN askphotos_orders o ON o.order_id = i.order_id
             LEFT JOIN askphotos_print_variants v ON v.variant_id = i.variant_id
             WHERE " . self::PAID_ORDER . ' AND o.paid_at >= ?
             GROUP BY label',
            's', [$since]
        );
        $by = [];
        foreach ($sold as $row) {
            $by[(string) $row['label']] = $row;
        }
        $rows = [];
        $seen = [];
        foreach ($catalog as $size) {
            $label = (string) $size['label'];
            $seen[$label] = true;
            $hit = $by[$label] ?? null;
            $rows[] = [
                'label' => $label,
                'units' => (int) ($hit['units'] ?? 0),
                'revenue' => (float) ($hit['revenue'] ?? 0),
            ];
        }
        foreach ($by as $label => $hit) {
            if ($label === '' || isset($seen[$label])) {
                continue;
            }
            $rows[] = [
                'label' => $label,
                'units' => (int) $hit['units'],
                'revenue' => (float) $hit['revenue'],
            ];
        }
        return $rows;
    }

    public function byArea($since)
    {
        return $this->fetchAll(
            'SELECT o.ship_city AS label, COUNT(*) AS units, SUM(COALESCE(o.total_ghs, o.total)) AS revenue FROM askphotos_orders o
             WHERE ' . self::PAID_ORDER . ' AND o.paid_at >= ? GROUP BY o.ship_city ORDER BY units DESC',
            's', [$since]
        );
    }

    public function byService($since)
    {
        return $this->fetchAll(
            'SELECT b.service_name AS label, COUNT(*) AS enquiries, SUM(b.paid_at IS NOT NULL) AS paid,
                    COALESCE(SUM(CASE WHEN ' . self::PAID_BOOKING . ' THEN b.amount END), 0) AS revenue
             FROM askphotos_bookings b WHERE b.created_at >= ? GROUP BY b.service_name ORDER BY revenue DESC, enquiries DESC',
            's', [$since]
        );
    }

    public function editionsProgress()
    {
        return $this->fetchAll(
            "SELECT title, code, edition_size, editions_sold FROM askphotos_prints
             WHERE edition_type = 'limited' AND is_active = 1 ORDER BY editions_sold / edition_size DESC"
        );
    }
}
