<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** MySQL/MariaDB projections: source rows remain authoritative; signed decimal deltas are atomic. */
class StoredStatistics
{
    public static function orders(string $r): array
    {
        $paid = "$r.payment_status = 'paid'";
        $col = "($paid AND $r.status = 'collected')";
        $no = "($paid AND $r.status = 'no_show')";
        $settled = "($paid AND $r.status IN ('collected','no_show'))";

        return [
            'total_orders' => '1', 'orders_count' => "IF($paid,1,0)",
            'collected_count' => "IF($col,1,0)", 'no_show_count' => "IF($no,1,0)",
            'ongoing_count' => "IF($paid AND $r.status='confirmed',1,0)",
            'refunded_count' => "IF($r.payment_status='refund_due' AND $r.refunded_at IS NOT NULL,1,0)",
            'refund_count' => "IF($r.payment_status='refund_due' AND $r.refunded_at IS NULL,1,0)",
            'ordered_quantity' => "IF($paid,$r.quantity,0)",
            'total_spent' => "IF($paid,IF($r.status='collected',$r.subtotal,$r.advance_amount),0)",
            'savings_total' => "IF($col AND $r.savings_snapshot_known=1,$r.savings_amount,0)",
            'advance_total' => "IF($paid,$r.advance_amount,0)",
            'cash_total' => "IF($col,$r.due_amount,0)",
            'sales_total' => "IF($settled,IF($col,$r.subtotal,$r.advance_amount),0)",
            'food_sales_total' => "IF($col,$r.subtotal,0)",
            'commission_base_total' => "IF($settled,$r.subtotal,0)",
            'weighted_rate_total' => "IF($settled,$r.subtotal*$r.commission_percent,0)",
            'settled_advance_total' => "IF($settled,$r.advance_amount,0)",
            'pending_advance_total' => "IF($paid AND $r.status='confirmed',$r.advance_amount,0)",
            'pending_cash_due_total' => "IF($paid AND $r.status='confirmed',$r.due_amount,0)",
            'unassigned_orders_count' => "IF($settled AND $r.restaurant_payout_id IS NULL,1,0)",
            'commission_total' => "IF($settled,$r.commission_amount,0)",
            'refund_due_total' => "IF($r.payment_status='refund_due' AND $r.refunded_at IS NULL,$r.advance_amount,0)",
            'refunded_total' => "IF($r.payment_status='refund_due' AND $r.refunded_at IS NOT NULL,$r.advance_amount,0)",
            'unassigned_payout_total' => "IF($settled AND $r.restaurant_payout_id IS NULL,$r.advance_amount-$r.commission_amount,0)",
        ];
    }

    public static function definitions(): array
    {
        return [
            'orders' => ['fields' => ['user_id', 'restaurant_id', 'food_listing_id', 'payment_status', 'status', 'quantity', 'subtotal', 'advance_amount', 'due_amount', 'savings_amount', 'savings_snapshot_known', 'commission_amount', 'commission_percent', 'refunded_at', 'restaurant_payout_id', 'pickup_date'], 'targets' => [
                ['users', 'user_id', self::orders('R')], ['restaurants', 'restaurant_id', self::orders('R')], ['food_listings', 'food_listing_id', self::orders('R')], ['platform_statistics', null, self::orders('R')],
            ]],
            'ratings' => ['fields' => ['user_id', 'restaurant_id', 'rating'], 'targets' => [
                ['users', 'user_id', ['reviews_count' => '1']],
                ['restaurants', 'restaurant_id', array_merge(['rating_sum' => 'R.rating', 'rating_count' => '1'], array_combine(array_map(fn ($n) => 'rating_'.$n.'_count', range(1, 5)), array_map(fn ($n) => "IF(R.rating=$n,1,0)", range(1, 5))))],
            ]],
            'restaurant_followers' => ['fields' => ['user_id', 'restaurant_id'], 'targets' => [
                ['users', 'user_id', ['following_count' => '1']], ['restaurants', 'restaurant_id', ['followers_count' => '1']],
            ]],
            'all_transactions' => ['fields' => ['amount', 'store_amount'], 'targets' => [
                ['platform_statistics', null, ['gateway_fee_total' => 'IF(R.store_amount IS NULL,0,R.amount-R.store_amount)', 'unknown_fee_count' => 'IF(R.store_amount IS NULL,1,0)']],
            ]],
            'restaurant_payouts' => ['fields' => ['status', 'total_amount', 'carried_to_payout_id'], 'targets' => [
                ['platform_statistics', null, [
                    'payout_pending_total' => "IF(R.status='pending',R.total_amount,0)", 'payout_pending_count' => "IF(R.status='pending',1,0)",
                    'payout_carried_total' => "IF(R.status='carried' AND R.carried_to_payout_id IS NULL,R.total_amount,0)", 'payout_carried_count' => "IF(R.status='carried' AND R.carried_to_payout_id IS NULL,1,0)",
                    'payout_paid_total' => "IF(R.status='paid',R.total_amount,0)", 'payout_paid_count' => "IF(R.status='paid',1,0)",
                ]],
            ]],
            'users' => ['fields' => ['deleted_at', 'is_blocked'], 'targets' => [
                ['platform_statistics', null, ['users_total' => 'IF(R.deleted_at IS NULL,1,0)', 'users_active' => 'IF(R.deleted_at IS NULL AND R.is_blocked=0,1,0)', 'users_blocked' => 'IF(R.deleted_at IS NULL AND R.is_blocked=1,1,0)']],
            ]],
            'restaurants' => ['fields' => ['deleted_at', 'is_blocked', 'status'], 'targets' => [
                ['platform_statistics', null, ['shops_active' => "IF(R.deleted_at IS NULL AND R.is_blocked=0 AND R.status='approved',1,0)", 'shops_pending' => "IF(R.deleted_at IS NULL AND R.status='pending',1,0)", 'shops_blocked' => 'IF(R.deleted_at IS NULL AND R.is_blocked=1,1,0)']],
            ]],
            'food_listings' => ['fields' => ['restaurant_id', 'is_draft', 'deleted_at', 'status', 'original_price', 'discounted_price'], 'targets' => [
                ['restaurants', 'restaurant_id', self::listingFields()], ['platform_statistics', null, self::listingFields()],
            ]],
        ];
    }

    private static function listingFields(): array
    {
        return ['listings_count' => 'IF(R.deleted_at IS NULL AND R.is_draft=0,1,0)',
            'active_listings_count' => "IF(R.deleted_at IS NULL AND R.is_draft=0 AND R.status='active',1,0)",
            'sold_out_listings_count' => "IF(R.deleted_at IS NULL AND R.is_draft=0 AND R.status='sold_out',1,0)",
            'expired_listings_count' => "IF(R.deleted_at IS NULL AND R.is_draft=0 AND R.status='expired',1,0)",
            'discount_rate_total' => "IF(R.deleted_at IS NULL AND R.is_draft=0 AND R.status='active' AND R.original_price>0,ROUND((R.original_price-R.discounted_price)/R.original_price*100,6),0)",
            'discount_rate_count' => "IF(R.deleted_at IS NULL AND R.is_draft=0 AND R.status='active' AND R.original_price>0,1,0)"];
    }

    public static function columns(): array
    {
        $out = [];
        foreach (self::definitions() as $def) {
            foreach ($def['targets'] as [$table,$fk,$expr]) {
                foreach ($expr as $col => $e) {
                    $out[$table][$col] = in_array($col, ['weighted_rate_total', 'discount_rate_total'], true) ? 'precision' : (str_contains($col, 'count') || in_array($col, ['total_orders', 'rating_sum', 'users_total', 'users_active', 'users_blocked', 'shops_active', 'shops_pending', 'shops_blocked']) ? 'integer' : 'money');
                }
            }
        }

        return $out;
    }

    public static function ledgerError(): ?int
    {
        $r = DB::selectOne("SELECT P.id FROM restaurant_payouts P LEFT JOIN (
            SELECT restaurant_payout_id AS payout_id,COUNT(*) AS c,SUM(advance_amount) AS adv,SUM(commission_amount) AS comm,
                SUM(CASE WHEN status='collected' THEN due_amount ELSE 0 END) AS cash,
                SUM(CASE WHEN status='collected' THEN subtotal ELSE advance_amount END) AS sales,
                SUM(CASE WHEN payment_status<>'paid' OR status NOT IN ('collected','no_show') THEN 1 ELSE 0 END) AS invalid
            FROM orders WHERE restaurant_payout_id IS NOT NULL GROUP BY restaurant_payout_id
        ) O ON O.payout_id=P.id WHERE P.status NOT IN ('pending','paid','carried','settled') OR (P.status='settled' AND P.total_amount<>0) OR COALESCE(O.invalid,0)>0
            OR P.orders_count<>COALESCE(O.c,0) OR ABS(P.advance_total-COALESCE(O.adv,0))>0.005
            OR ABS(P.commission_amount-COALESCE(O.comm,0))>0.005 OR ABS(P.cash_total-COALESCE(O.cash,0))>0.005
            OR ABS(P.sales-COALESCE(O.sales,0))>0.005 OR ABS(P.amount-(COALESCE(O.adv,0)-COALESCE(O.comm,0)))>0.005
            OR ABS(P.total_amount-P.amount-P.carried_in)>0.005 LIMIT 1");
        if ($r) {
            return (int) $r->id;
        }
        $carry = DB::selectOne("SELECT P.id FROM restaurant_payouts P LEFT JOIN (
            SELECT carried_to_payout_id AS target,SUM(total_amount) AS carry FROM restaurant_payouts WHERE carried_to_payout_id IS NOT NULL GROUP BY carried_to_payout_id
        ) C ON C.target=P.id LEFT JOIN restaurant_payouts N ON N.id=P.carried_to_payout_id
        WHERE ABS(P.carried_in-COALESCE(C.carry,0))>0.005 OR (P.carried_to_payout_id IS NOT NULL AND
            (P.status<>'carried' OR N.id IS NULL OR N.restaurant_id<>P.restaurant_id OR N.week_start<=P.week_start)) LIMIT 1");
        if ($carry) {
            return (int) $carry->id;
        }
        $orphan = DB::selectOne('SELECT O.restaurant_payout_id AS id FROM orders O LEFT JOIN restaurant_payouts P ON P.id=O.restaurant_payout_id WHERE O.restaurant_payout_id IS NOT NULL AND P.id IS NULL LIMIT 1');

        return $orphan ? (int) $orphan->id : null;
    }

    public static function dropTriggers(): void
    {
        foreach (self::definitions() as $source => $d) {
            foreach (['insert', 'update', 'delete'] as $event) {
                DB::unprepared('DROP TRIGGER IF EXISTS kc_'.$source.'_'.$event);
            }
        }
    }

    public static function installTriggers(): void
    {
        self::dropTriggers();
        foreach (self::definitions() as $source => $def) {
            foreach (['insert', 'update', 'delete'] as $event) {
                $body = '';
                if ($event === 'update') {
                    $body .= 'IF NOT ('.implode(' AND ', array_map(fn ($f) => "OLD.`$f` <=> NEW.`$f`", $def['fields'])).') THEN ';
                }
                foreach ($def['targets'] as [$table,$fk,$expr]) {
                    if ($event === 'update') {
                        $delta = self::updateDelta($table, $fk, $expr);
                        $body .= $fk ? "IF OLD.$fk <=> NEW.$fk THEN $delta ELSE ".self::deltaSql($table, $fk, $expr, 'OLD', -1).self::deltaSql($table, $fk, $expr, 'NEW', 1).' END IF; ' : $delta;
                    } else {
                        $body .= self::deltaSql($table, $fk, $expr, $event === 'insert' ? 'NEW' : 'OLD', $event === 'insert' ? 1 : -1);
                    }
                }
                if ($source === 'orders') {
                    if ($event === 'update') {
                        $body .= 'IF OLD.restaurant_id <=> NEW.restaurant_id AND OLD.pickup_date <=> NEW.pickup_date THEN '.self::dailyUpdate().' ELSE '.self::dailyDelta('OLD', -1).self::dailyDelta('NEW', 1).' END IF; ';
                    } else {
                        $body .= self::dailyDelta($event === 'insert' ? 'NEW' : 'OLD', $event === 'insert' ? 1 : -1);
                    }
                }
                if ($source === 'ratings') {
                    $refs = $event === 'insert' ? ['NEW'] : ($event === 'delete' ? ['OLD'] : ['OLD', 'NEW']);
                    foreach ($refs as $ref) {
                        $body .= "UPDATE restaurants SET rating=IF(rating_count>0,ROUND(rating_sum/rating_count,1),0) WHERE id=$ref.restaurant_id; ";
                    }
                }
                if ($event !== 'delete') {
                    if ($event === 'update') {
                        $notifyFields = match ($source) {
                            'orders' => ['payment_status', 'status', 'refunded_at'],'restaurant_payouts' => ['status', 'total_amount'],'food_listings' => ['status'],default => []
                        };
                        if ($notifyFields) {
                            $body .= 'IF NOT ('.implode(' AND ', array_map(fn ($f) => "OLD.$f <=> NEW.$f", $notifyFields)).') THEN ';
                        }
                    }
                    if ($source === 'orders') {
                        $body .= "IF NEW.payment_status IN ('paid','refund_due') THEN INSERT IGNORE INTO user_notifications (user_id,event_key,title,message,created_at,updated_at) VALUES (NEW.user_id,CONCAT('order-',NEW.id,'-',NEW.payment_status,'-',NEW.status,'-',IF(NEW.refunded_at IS NULL,'unrefunded','refunded')),'অর্ডার আপডেট',CONCAT('অর্ডার #',NEW.id,' — ',NEW.payment_status,' / ',NEW.status,IF(NEW.refunded_at IS NULL,'',' — রিফান্ড সম্পন্ন')),NOW(),NOW()); END IF; ";
                    }
                    if ($source === 'orders') {
                        $body .= "IF NEW.payment_status='paid' THEN ".self::notification('new_order', "CONCAT('order-paid-',NEW.id)", 'NEW.restaurant_id', 'নতুন পরিশোধিত অর্ডার', "CONCAT('অর্ডার #',NEW.id,' — ',NEW.food_name)").' END IF; ';
                    }
                    if ($source === 'restaurant_payouts') {
                        $body .= "IF NEW.total_amount>0 AND NEW.status IN ('pending','carried','paid') THEN ".self::notification('payout_update', "CONCAT('payout-',NEW.id,'-',NEW.status)", 'NEW.restaurant_id', 'পেআউট আপডেট', "CONCAT('পেআউট #',NEW.id,' — ',NEW.status,' — ৳',NEW.total_amount)").' END IF; ';
                    }
                    if ($source === 'food_listings') {
                        $body .= "IF NEW.restaurant_id IS NOT NULL AND NEW.status IN ('sold_out','expired') THEN ".self::notification('listing_alert', "CONCAT('listing-',NEW.id,'-',NEW.status)", 'NEW.restaurant_id', 'লিস্টিং আপডেট', "CONCAT(NEW.name,' — ',NEW.status)").' END IF; ';
                    }
                }
                if ($event === 'update') {
                    if (! empty($notifyFields)) {
                        $body .= 'END IF; ';
                    }
                    $body .= 'END IF; ';
                }
                DB::unprepared('CREATE TRIGGER kc_'.$source.'_'.$event.' AFTER '.strtoupper($event).' ON `'.$source.'` FOR EACH ROW BEGIN '.$body.' END');
            }
        }
    }

    private static function notification(string $type, string $key, string $owner, string $title, string $message): string
    {
        return "IF COALESCE((SELECT JSON_UNQUOTE(JSON_EXTRACT(notification_preferences, '$.$type')) FROM restaurants WHERE id=$owner),'true') <> 'false' THEN INSERT IGNORE INTO restaurant_notifications (restaurant_id,event_key,type,title,message,created_at,updated_at) VALUES ($owner,$key,'$type','$title',$message,NOW(),NOW()); END IF; ";
    }

    private static function deltaSql(string $table, ?string $fk, array $expr, string $ref, int $sign): string
    {
        $set = [];
        foreach ($expr as $col => $e) {
            $set[] = "`$col` = `$col` ".($sign > 0 ? '+' : '-').' ('.str_replace('R.', $ref.'.', $e).')';
        }

        return "UPDATE `$table` SET ".implode(',', $set).' WHERE id='.($fk ? "$ref.$fk" : '1').'; ';
    }

    /** One atomic delta avoids rewriting unrelated counters/indexes on payout assignment. */
    private static function updateDelta(string $table, ?string $fk, array $expr): string
    {
        $set = [];
        $equal = [];
        foreach ($expr as $col => $e) {
            $old = str_replace('R.', 'OLD.', $e);
            $new = str_replace('R.', 'NEW.', $e);
            $set[] = "`$col`=`$col`+(CAST(($new) AS DECIMAL(30,6))-CAST(($old) AS DECIMAL(30,6)))";
            $equal[] = "($old) <=> ($new)";
        }

        return 'IF NOT ('.implode(' AND ', $equal).") THEN UPDATE `$table` SET ".implode(',', $set).' WHERE id='.($fk ? "NEW.$fk" : '1').'; END IF; ';
    }

    private static function dailyUpdate(): string
    {
        $old = self::orders('OLD');
        $new = self::orders('NEW');
        $columns = implode(',', array_keys($new));
        $values = [];
        $equal = [];
        foreach ($new as $col => $e) {
            $values[] = "CAST(($e) AS DECIMAL(30,6))-CAST((".$old[$col].') AS DECIMAL(30,6))';
            $equal[] = "($e) <=> (".$old[$col].')';
        }
        $updates = implode(',', array_map(fn ($c) => "`$c`=`$c`+VALUES(`$c`)", array_keys($new)));
        $sql = '';
        foreach (['NEW.restaurant_id', '0'] as $owner) {
            $sql .= "INSERT INTO daily_order_statistics (restaurant_id,day,$columns) VALUES ($owner,NEW.pickup_date,".implode(',', $values).") ON DUPLICATE KEY UPDATE $updates; ";
        }

        return 'IF NOT ('.implode(' AND ', $equal).') THEN '.$sql.' END IF; ';
    }

    private static function dailyDelta(string $ref, int $sign): string
    {
        $expr = self::orders($ref);
        $columns = implode(',', array_keys($expr));
        $values = implode(',', array_map(fn ($e) => "($e)*($sign)", $expr));
        $updates = implode(',', array_map(fn ($c) => "`$c`=`$c`+VALUES(`$c`)", array_keys($expr)));
        $sql = '';
        foreach (["$ref.restaurant_id", '0'] as $owner) {
            $sql .= "INSERT INTO daily_order_statistics (restaurant_id,day,$columns) VALUES ($owner,$ref.pickup_date,$values) ON DUPLICATE KEY UPDATE $updates; ";
        }

        return $sql;
    }

    /** Run only with checkout, callbacks and scheduled jobs paused. */
    public static function rebuild(): void
    {
        foreach (self::definitions() as $source => $def) {
            foreach ($def['targets'] as [$target,$fk,$expr]) {
                $select = implode(',', array_map(fn ($col, $e) => "COALESCE(SUM($e),0) AS `$col`", array_keys($expr), array_values($expr)));
                $set = implode(',', array_map(fn ($c) => "T.`$c`=COALESCE(S.`$c`,0)", array_keys($expr)));
                $sub = 'SELECT '.($fk ? "R.$fk AS owner," : '')."$select FROM `$source` R".($fk ? " GROUP BY R.$fk" : '');
                DB::statement("UPDATE `$target` T LEFT JOIN ($sub) S ON ".($fk ? 'T.id=S.owner' : 'T.id=1')." SET $set".($fk ? '' : ' WHERE T.id=1'));
            }
        }
        DB::statement('UPDATE restaurants SET rating=IF(rating_count>0,ROUND(rating_sum/rating_count,1),0)');
        DB::table('daily_order_statistics')->delete();
        $expr = self::orders('R');
        $cols = implode(',', array_keys($expr));
        $sum = implode(',', array_map(fn ($e) => "SUM($e)", $expr));
        DB::statement("INSERT INTO daily_order_statistics (restaurant_id,day,$cols) SELECT restaurant_id,pickup_date,$sum FROM orders R GROUP BY restaurant_id,pickup_date");
        DB::statement("INSERT INTO daily_order_statistics (restaurant_id,day,$cols) SELECT 0,pickup_date,$sum FROM orders R GROUP BY pickup_date");
    }
}
