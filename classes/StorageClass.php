<?php
/*
 * AI Contribution: 70%
 * Independent Contribution: 30%
 *
 * AI-assisted sections:
 * - Reads the database size, MySQL's own files and logs, and the stored photograph bytes, then turns that into used, left, and a full warning.
 *
 * Independent thought and direction:
 * - The photographs sit in MySQL, on the same disk as the rest of the shop data. I wanted her to see how much of that disk is left without opening the host account.
 * - The site cannot read the host disk meter, so this figure is a close estimate from the database itself.
 */

require_once __DIR__ . '/../core/db_class.php';

/**
 * Close estimate of the MySQL disk that holds the shop data and uploaded photographs.
 * The host volume meter is not readable from the site.
 */
class StorageClass extends Database
{
    public const WARN_PERCENT = 80;
    public const FULL_PERCENT = 95;

    /** Hobby MySQL volumes start at 5 GB. Override with ASK_STORAGE_GB if the volume is resized. */
    public static function capacityBytes()
    {
        $raw = getenv('ASK_STORAGE_GB');
        $gb = (is_string($raw) && is_numeric(trim($raw))) ? (float) trim($raw) : 5.0;
        if ($gb <= 0) {
            $gb = 5.0;
        }
        return (int) round($gb * 1000 * 1000 * 1000);
    }

    public static function label($bytes)
    {
        $bytes = max(0, (int) $bytes);
        if ($bytes >= 1000 * 1000 * 1000) {
            $n = $bytes / (1000 * 1000 * 1000);
            $text = (abs($n - round($n)) < 0.05)
                ? (string) (int) round($n)
                : number_format($n, 1, '.', '');
            return $text . ' GB';
        }
        if ($bytes >= 1000 * 1000) {
            $n = $bytes / (1000 * 1000);
            return ($n >= 10 ? number_format($n, 0, '.', '') : number_format($n, 1, '.', '')) . ' MB';
        }
        if ($bytes >= 1000) {
            return number_format($bytes / 1000, 0, '.', '') . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * Everything MySQL keeps on the disk: data files (the shop's and its own),
     * the redo log, and the binary logs that record each change, uploads included.
     * Returns 0 if the data files cannot be read, so the table sizes are used.
     */
    private function serverBytes()
    {
        try {
            $files = $this->fetchOne(
                'SELECT COALESCE(SUM(TOTAL_EXTENTS * EXTENT_SIZE), 0) AS used FROM information_schema.FILES'
            );
            $total = (int) ($files['used'] ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
        if ($total === 0) {
            return 0;
        }

        try {
            $redo = $this->fetchOne('SELECT @@innodb_redo_log_capacity AS used');
            $total += (int) ($redo['used'] ?? 0);
        } catch (Throwable $e) {
            // Older MySQL has no such setting.
        }

        try {
            foreach ($this->fetchAll('SHOW BINARY LOGS') as $log) {
                $total += (int) ($log['File_size'] ?? 0);
            }
        } catch (Throwable $e) {
            // Binary logging is off, or this account may not list the logs.
        }

        return $total;
    }

    /**
     * @return array{
     *   used:int,left:int,capacity:int,percent:float,level:string,
     *   photos:int,photo_count:int,
     *   used_label:string,left_label:string,capacity_label:string,photos_label:string,percent_label:string
     * }
     */
    public function snapshot()
    {
        $capacity = self::capacityBytes();
        $schema = 0;
        $mediaTable = 0;
        $photos = 0;
        $photoCount = 0;

        try {
            $row = $this->fetchOne(
                'SELECT COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) AS used
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()'
            );
            $schema = (int) ($row['used'] ?? 0);

            $media = $this->fetchOne(
                'SELECT COALESCE(DATA_LENGTH + INDEX_LENGTH, 0) AS used
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                's',
                ['askphotos_media']
            );
            $mediaTable = (int) ($media['used'] ?? 0);
        } catch (Throwable $e) {
            $schema = 0;
            $mediaTable = 0;
        }

        try {
            require_once __DIR__ . '/MediaClass.php';
            (new MediaClass())->ensureTable();
            $photoRow = $this->fetchOne(
                'SELECT COUNT(*) AS n, COALESCE(SUM(LENGTH(bytes)), 0) AS used FROM askphotos_media'
            );
            $photoCount = (int) ($photoRow['n'] ?? 0);
            $photos = (int) ($photoRow['used'] ?? 0);
        } catch (Throwable $e) {
            $photos = 0;
            $photoCount = 0;
        }

        $used = $schema;
        if ($photos > $mediaTable) {
            $used = max(0, $schema - $mediaTable) + $photos;
        }
        $used = max($used, $photos, $this->serverBytes());

        $left = max(0, $capacity - $used);
        $percent = $capacity > 0 ? min(100, round(100 * $used / $capacity, 1)) : 0.0;
        $level = 'ok';
        if ($percent >= self::FULL_PERCENT || $left < 50 * 1000 * 1000) {
            $level = 'full';
        } elseif ($percent >= self::WARN_PERCENT) {
            $level = 'warn';
        }

        $percentLabel = $percent < 1 && $used > 0
            ? '<1%'
            : ((string) (int) round($percent)) . '%';

        return [
            'used' => $used,
            'left' => $left,
            'capacity' => $capacity,
            'percent' => $percent,
            'level' => $level,
            'photos' => $photos,
            'photo_count' => $photoCount,
            'used_label' => self::label($used),
            'left_label' => self::label($left),
            'capacity_label' => self::label($capacity),
            'photos_label' => self::label($photos),
            'percent_label' => $percentLabel,
        ];
    }

    /** True when the estimated disk still has room for this many new bytes. */
    public function roomFor($bytes)
    {
        try {
            $snap = $this->snapshot();
        } catch (Throwable $e) {
            return true;
        }
        $need = max(0, (int) $bytes) + (2 * 1000 * 1000);
        return $snap['left'] > $need;
    }
}
