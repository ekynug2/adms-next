<?php
namespace App\Models;

require_once __DIR__ . '/../core/Model.php';
use Model;

/**
 * Attendance Model - Raw Event Log
 * 
 * Setiap punch dari device disimpan sebagai satu record.
 * Clock-in/clock-out harian dihitung via query grouping:
 * 
 * SELECT employee_id, DATE(log_time) AS work_date,
 *        MIN(log_time) AS clock_in, MAX(log_time) AS clock_out
 * FROM attendances
 * WHERE DATE(log_time) = CURDATE()
 * GROUP BY employee_id, DATE(log_time);
 */
class Attendance extends Model
{
    protected $table = 'attendances';
    protected $fillable = [
        'employee_id',
        'device_sn',
        'log_time',      // timestamp dari device
        'status',        // 'in', 'out', 'unknown'
        'verify_method', // fp / face / pin / card
        'raw_payload',   // payload mentah ADMS untuk debug
        'created_at',
        'updated_at'
    ];

    // ...

    public static function getDailySummary($employeeId, $date)
    {
        $pdo = \Database::getInstance()->getConnection();
        $stmt = $pdo->prepare("
            SELECT 
                employee_id,
                DATE(log_time) AS work_date,
                MIN(log_time) AS clock_in,
                MAX(log_time) AS clock_out,
                COUNT(*) AS punch_count
            FROM attendances
            WHERE employee_id = :employee_id 
              AND DATE(log_time) = :date
            GROUP BY employee_id, DATE(log_time)
        ");
        $stmt->execute([
            ':employee_id' => $employeeId,
            ':date' => $date
        ]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public static function getAllDailySummaries($date)
    {
        $pdo = \Database::getInstance()->getConnection();
        $stmt = $pdo->prepare("
            SELECT 
                a.employee_id,
                e.nik,
                e.first_name,
                e.last_name,
                DATE(a.log_time) AS work_date,
                MIN(a.log_time) AS clock_in,
                MAX(a.log_time) AS clock_out,
                TIME(MIN(a.log_time)) AS clock_in_time,
                TIME(MAX(a.log_time)) AS clock_out_time,
                COUNT(*) AS punch_count
            FROM attendances a
            JOIN employees e ON a.employee_id = e.id
            WHERE DATE(a.log_time) = :date
            GROUP BY a.employee_id, DATE(a.log_time)
            ORDER BY MIN(a.log_time)
        ");
        $stmt->execute([':date' => $date]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function getSummariesByDateRange($dateFrom, $dateTo, $employeeId = null)
    {
        $pdo = \Database::getInstance()->getConnection();

        $sql = "
            SELECT 
                a.employee_id,
                e.nik,
                e.first_name,
                e.last_name,
                DATE(a.log_time) AS work_date,
                MIN(a.log_time) AS clock_in,
                MAX(a.log_time) AS clock_out,
                TIME(MIN(a.log_time)) AS clock_in_time,
                TIME(MAX(a.log_time)) AS clock_out_time,
                COUNT(*) AS punch_count
            FROM attendances a
            JOIN employees e ON a.employee_id = e.id
            WHERE DATE(a.log_time) BETWEEN :date_from AND :date_to
        ";

        $params = [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo
        ];

        if ($employeeId) {
            $sql .= " AND a.employee_id = :employee_id";
            $params[':employee_id'] = $employeeId;
        }

        $sql .= " GROUP BY a.employee_id, DATE(a.log_time) ORDER BY DATE(a.log_time) DESC, MIN(a.log_time)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
