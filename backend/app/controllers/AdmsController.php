<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\BioTemplate;
use App\Models\AuditLog;
use App\Models\Position;

// Simple Request helper class to mimic Laravel's Request
class Request
{
    public function query($key = null, $default = null)
    {
        if ($key === null)
            return $_GET;
        return $_GET[$key] ?? $default;
    }

    public function input($key = null, $default = null)
    {
        // Mocking generic input (query or body)
        // For ADMS, mostly params are in query or simple body parsing.
        return $this->query($key, $default);
    }

    public function has($key)
    {
        return isset($_GET[$key]);
    }

    public function ip()
    {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public function all()
    {
        return $_GET;
    }

    public function getContent()
    {
        return file_get_contents('php://input');
    }
}

class AdmsController
{
    // Helper logger
    private function log($message, $data = [])
    {
        $logMsg = "[ADMS] " . $message . (!empty($data) ? " | Data: " . json_encode($data) : "");
        error_log($logMsg);

        // Optional: Log to file
        $logDir = __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir))
            mkdir($logDir, 0777, true);
        file_put_contents($logDir . '/adms.log', "[" . date('Y-m-d H:i:s') . "] " . $logMsg . PHP_EOL, FILE_APPEND);
    }

    /**
     * Handshake / Registry
     * URL: /iclock/cdata?SN=...&options=all&pushver=...
     */
    public function registry()
    {
        $request = new Request();
        $sn = $request->query('SN');

        $this->log("Device Registry SN: $sn");

        if ($sn) {
            $device = Device::firstOrCreate(
                ['sn' => $sn],
                [
                    'ip_address' => $request->ip(),
                    'last_activity' => date('Y-m-d H:i:s'),
                    'push_version' => $request->query('pushver'),
                    'dev_language' => $request->query('language'),
                    'alias' => 'New Device ' . $sn,
                    'state' => 1,
                    // Default configs
                    'trans_times' => '00:00;14:00',
                    'trans_interval' => 1,
                    'log_stamp' => 0,
                    'op_stamp' => 0,
                    'photo_stamp' => 0,
                    'realtime' => 1
                ]
            );

            if ($device->state === 0) {
                return "Error";
            }

            // Update details
            $updateData = [
                'last_activity' => date('Y-m-d H:i:s'),
                'ip_address' => $request->ip(),
            ];

            if ($request->has('pushver'))
                $updateData['push_version'] = $request->query('pushver');
            if ($request->has('language'))
                $updateData['dev_language'] = $request->query('language');
            if ($request->has('FWVersion'))
                $updateData['fw_ver'] = $request->query('FWVersion');
            if ($request->has('UserCount'))
                $updateData['user_count'] = $request->query('UserCount');
            if ($request->has('FPCount'))
                $updateData['fp_count'] = $request->query('FPCount');
            if ($request->has('FaceCount'))
                $updateData['face_count'] = $request->query('FaceCount');
            if ($request->has('TransactionCount'))
                $updateData['transaction_count'] = $request->query('TransactionCount');

            $device->update($updateData);

            // Proper ADMS Response
            $resp = "Registry=1\n";
            $resp .= "RegistryCode=1\n";
            $resp .= "ServerVersion=1.0\n";
            $resp .= "LogStamp=" . ($device->log_stamp ?? 0) . "\n";
            $resp .= "OpStamp=" . ($device->op_stamp ?? 0) . "\n";
            $resp .= "PhotoStamp=" . ($device->photo_stamp ?? 0) . "\n";
            $resp .= "TransTimes=" . ($device->trans_times ?? '00:00;14:00') . "\n";
            $resp .= "TransInterval=" . ($device->trans_interval ?? 1) . "\n";
            $resp .= "Realtime=" . ($device->realtime ?? 1) . "\n";
            $resp .= "Encrypt=0\n";

            // If timezone is set
            if (!empty($device->timezone)) {
                $resp .= "TimeZone=" . $device->timezone . "\n";
            }

            return $resp;
        }

        return "Error";
    }

    /**
     * Push Data (Attendance Logs, Users, etc)
     * URL: /iclock/cdata
     */
    public function cdata()
    {
        $request = new Request();
        $sn = $request->query('SN');
        $table = $request->query('table');

        $body = $request->getContent();
        $uri = $_SERVER['REQUEST_URI'] ?? 'UNKNOWN';

        $this->log("Data Push SN: $sn | Table: " . ($table ?: 'EMPTY') . " | URI: $uri");
        // Log body snippet
        $this->log("Body Snippet: " . substr(str_replace(["\r", "\n"], ' ', $body), 0, 100));

        if (!$sn)
            return "Error";

        $device = Device::query()->where('sn', $sn)->first();
        if ($device) {
            // Update Activity
            $device->update([
                'ip_address' => $request->ip(),
                'last_activity' => date('Y-m-d H:i:s')
            ]);

            // Parse Options/Stats from URL or Body
            $body = $request->getContent();
            $options = $request->query('options');

            if ($table == 'options' || $request->has('options') || strpos($body, 'UserCount=') !== false) {
                // Return config similar to registry to keep device synced
                $resp = "Registry=1\n";
                $resp .= "RegistryCode=1\n";
                $resp .= "ServerVersion=1.0\n";
                $resp .= "LogStamp=" . ($device->log_stamp ?? 0) . "\n";
                $resp .= "OpStamp=" . ($device->op_stamp ?? 0) . "\n";
                $resp .= "PhotoStamp=" . ($device->photo_stamp ?? 0) . "\n";
                $resp .= "TransTimes=" . ($device->trans_times ?? '00:00;14:00') . "\n";
                $resp .= "TransInterval=" . ($device->trans_interval ?? 1) . "\n";
                $resp .= "Realtime=" . ($device->realtime ?? 1) . "\n";
                $resp .= "Encrypt=0\n";

                if (!empty($device->timezone)) {
                    $resp .= "TimeZone=" . $device->timezone . "\n";
                }

                return $resp;
            }

            // ============================================
            // SECURITY CHECK: Device must have department_id to push employee/attendance data
            // ============================================
            if (!$device->department_id) {
                if ($table == 'ATTLOG' || $table == 'OPERLOG' || $table == 'USERINFO') {
                    $this->log("Device $sn rejected: No department assigned. Cannot push $table data.");
                    // Return OK to prevent device from retrying, but don't process data
                    // Device needs to be configured with department first
                    return "OK:0"; // 0 records processed
                }
            }
        } else {
            // Auto register if missing with default configs
            // Note: department_id is NULL so it won't be able to push data until configured
            $device = Device::create([
                'sn' => $sn,
                'ip_address' => $request->ip(),
                'last_activity' => date('Y-m-d H:i:s'),
                'alias' => 'Auto ' . $sn,
                'trans_times' => '00:00;14:00',
                'trans_interval' => 1,
                'timezone' => '7', // Default to WIB
                'realtime' => 1,
                'state' => 1
                // department_id remains NULL - must be configured before accepting data
            ]);

            $this->log("Device $sn auto-registered. Department must be set before accepting data.");

            // Return registry command to force full sync
            return "Registry=1\nRegistryCode=1\nServerVersion=1.0\nTransInterval=1\n";
        }

        // ============================================
        // ATTLOG - Attendance Logs (Raw Events)
        // Setiap punch disimpan sebagai record terpisah
        // Clock-in/clock-out dihitung via grouping query
        // ============================================
        if ($table == 'ATTLOG') {
            $body = $request->getContent();
            $lines = explode("\n", $body);
            $count = 0;

            foreach ($lines as $line) {
                if (empty(trim($line)))
                    continue;

                // Format: PIN\tTime\tStatus\tVerify
                // Example: 1	2023-10-10 08:00:00	0	15
                $tabParts = explode("\t", trim($line));

                if (count($tabParts) >= 2) {
                    $pin = $tabParts[0];
                    $logTimeRaw = $tabParts[1];
                    $statusCode = intval($tabParts[2] ?? 0);
                    $verifyCode = intval($tabParts[3] ?? 0);
                } else {
                    // Fallback: space-separated
                    $parts = preg_split('/\s+/', trim($line));
                    if (count($parts) < 3)
                        continue;

                    $pin = $parts[0];
                    $logTimeRaw = $parts[1] . ' ' . $parts[2];
                    $statusCode = intval($parts[3] ?? 0);
                    $verifyCode = intval($parts[4] ?? 0);
                }

                // Normalize Date Format (Device might send d-m-Y but DB expects Y-m-d)
                // Try catch generic formats
                $logTime = date('Y-m-d H:i:s', strtotime($logTimeRaw));

                // Map status code ke ENUM
                // 0 = Check In, 1 = Check Out, others = unknown
                $status = 'unknown';
                if ($statusCode == 0)
                    $status = 'in';
                else if ($statusCode == 1)
                    $status = 'out';

                // Map verify code ke method
                // 0=Password, 1=Fingerprint, 2=Card, 15=Face
                $verifyMethod = 'unknown';
                switch ($verifyCode) {
                    case 0:
                        $verifyMethod = 'pin';
                        break;
                    case 1:
                        $verifyMethod = 'fp';
                        break;
                    case 2:
                        $verifyMethod = 'card';
                        break;
                    case 15:
                        $verifyMethod = 'face';
                        break;
                    default:
                        $verifyMethod = 'other';
                        break;
                }

                // Find Employee by NIK (PIN)
                $employee = Employee::query()->where('nik', $pin)->first();
                if (!$employee) {
                    $this->log("Employee not found for NIK/PIN: $pin");
                    continue;
                }

                // Check for duplicate: same employee + same log_time
                // $exists = Attendance::query()->where('employee_id', $employee->id)
                //     ->where('log_time', $logTime)
                //     ->first();

                // if ($exists) {
                //     $this->log("Duplicate attendance ignored: PIN=$pin, time=$logTime");
                //     continue;
                // }

                // Create raw attendance log
                Attendance::create([
                    'employee_id' => $employee->id,
                    'device_sn' => $sn,
                    'log_time' => $logTime,
                    'status' => $status,
                    'verify_method' => $verifyMethod,
                    'raw_payload' => $line // simpan payload mentah untuk debug
                ]);

                $this->log("Attendance logged: PIN=$pin, time=$logTime, status=$status, verify=$verifyMethod");
                $count++;
            }

            return "OK:$count";
        }

        // ============================================
        // OPERLOG / USERINFO
        // ============================================
        if ($table == 'OPERLOG' || $table == 'USERINFO') {
            $body = $request->getContent();
            $lines = explode("\n", $body);
            $count = 0;

            foreach ($lines as $line) {
                if (empty(trim($line)))
                    continue;

                // USER format: USER PIN=1 Name=... Pri=... Cards=...
                if (strpos($line, 'USER') !== false || strpos($line, 'PIN=') !== false) {
                    // Parse Key=Values
                    $data = [];
                    $parts = explode("\t", trim($line));
                    foreach ($parts as $p) {
                        if (strpos($p, '=') !== false) {
                            [$k, $v] = explode('=', $p, 2);
                            $data[trim($k)] = trim($v);
                        } else {
                            // Space separated fallback
                            $subParts = explode(' ', $p);
                            foreach ($subParts as $sp) {
                                if (strpos($sp, '=') !== false) {
                                    [$k, $v] = explode('=', $sp, 2);
                                    $data[trim($k)] = trim($v);
                                }
                            }
                        }
                    }

                    $pin = $data['PIN'] ?? $data['Pin'] ?? null;
                    if (!$pin && strpos($line, 'PIN=') !== false) {
                        // Regex fallback
                        preg_match('/PIN=(\d+)/', $line, $matches);
                        $pin = $matches[1] ?? null;
                    }

                    if ($pin) {
                        $name = $data['Name'] ?? null;
                        $privilege = $data['Pri'] ?? $data['Privilege'] ?? 0;

                        $employee = Employee::query()->where('nik', $pin)->first();
                        if ($employee) {
                            $updates = [];
                            if ($name)
                                $updates['first_name'] = $name;
                            $updates['device_privilege'] = $privilege;
                            $employee->update($updates);
                        } else {
                            // Create new employee with device's department
                            Employee::create([
                                'nik' => $pin,
                                'first_name' => $name ?? 'Device User ' . $pin,
                                'device_privilege' => $privilege,
                                'department_id' => $device->department_id, // Inherit device's department
                                'position_id' => 1 // Default position
                            ]);
                        }
                        $count++;
                    }
                }
            }
            return "OK:$count";
        }

        return "OK";
    }

    /**
     * Get Request (Device asking for commands)
     * URL: /iclock/getrequest
     */
    public function getrequest()
    {
        $request = new Request();
        $sn = $request->query('SN');

        $this->log("Get Request SN: $sn | URI: " . ($_SERVER['REQUEST_URI'] ?? ''));

        if (!$sn)
            return "Error";

        $device = Device::query()->where('sn', $sn)->first();
        if (!$device || $device->state === 0) {
            return "Error";
        }

        // Update Activity
        $device->update([
            'ip_address' => $request->ip(),
            'last_activity' => date('Y-m-d H:i:s')
        ]);

        $allCommands = DeviceCommand::query()->where('device_sn', $sn)->get();

        // Filter pending (trans_time is null or empty)
        $commands = [];
        foreach ($allCommands as $cmd) {
            if (empty($cmd->trans_time)) {
                $commands[] = $cmd;
            }
        }

        if (empty($commands))
            return "OK";

        $buffer = "";
        foreach ($commands as $cmd) {
            // Format: C:ID:CONTENT
            $buffer .= "C:" . $cmd->id . ":" . $cmd->content . "\n";
        }

        return $buffer;
    }

    /**
     * Device Command Feedback
     * URL: /iclock/devicecmd
     */
    public function devicecmd()
    {
        $request = new Request();
        $content = $request->getContent(); // POST body

        // ID=1&Return=0
        parse_str($content, $data);

        if (isset($data['ID'])) {
            $cmd = DeviceCommand::find($data['ID']);
            if ($cmd) {
                // Update command status
                $cmd->update([
                    'trans_time' => date('Y-m-d H:i:s'),
                    'return_value' => $data['Return'] ?? '0'
                ]);
            }
        }

        return "OK";
    }
}
