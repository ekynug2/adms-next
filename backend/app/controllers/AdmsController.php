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
class Request {
    public function query($key = null, $default = null) {
        if ($key === null) return $_GET;
        return $_GET[$key] ?? $default;
    }
    
    public function input($key = null, $default = null) {
        // Mocking generic input (query or body)
        // For ADMS, mostly params are in query or simple body parsing.
        return $this->query($key, $default);
    }
    
    public function has($key) {
        return isset($_GET[$key]);
    }
    
    public function ip() {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
    
    public function all() {
        return $_GET;
    }

    public function getContent() {
        return file_get_contents('php://input');
    }
}

class AdmsController
{
    // Helper logger
    private function log($message, $data = []) {
        $logMsg = "[ADMS] " . $message . (!empty($data) ? " | Data: " . json_encode($data) : "");
        error_log($logMsg);
        
        // Optional: Log to file
        $logDir = __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir)) mkdir($logDir, 0777, true);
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
                    'state' => 1
                ]
            );

            // Update details
            $updateData = [
                'last_activity' => date('Y-m-d H:i:s'),
                'ip_address' => $request->ip(),
            ];

            if ($request->has('pushver')) $updateData['push_version'] = $request->query('pushver');
            if ($request->has('language')) $updateData['dev_language'] = $request->query('language');
            if ($request->has('FWVersion')) $updateData['fw_ver'] = $request->query('FWVersion');
            if ($request->has('UserCount')) $updateData['user_count'] = $request->query('UserCount');
            if ($request->has('FPCount')) $updateData['fp_count'] = $request->query('FPCount');
            if ($request->has('FaceCount')) $updateData['face_count'] = $request->query('FaceCount');
            if ($request->has('TransactionCount')) $updateData['transaction_count'] = $request->query('TransactionCount');

            $device->update($updateData);

            return "Registry=1\nRegistryCode=1\nServerVersion=1.0\n";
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

        $this->log("Data Push SN: $sn | Table: $table");

        if (!$sn) return "Error";

        $device = Device::where('sn', $sn)->first();
        if ($device) {
            // Update Activity
            $device->update([
                'ip_address' => $request->ip(),
                'last_activity' => date('Y-m-d H:i:s')
            ]);
            
            // Check department (optional logic, kept simple for now)
            // if (!$device->department_id) { ... }
            
            // Parse Options/Stats from URL or Body
            $body = $request->getContent();
            $options = $request->query('options');
            
            if ($table == 'options' || isset($_GET['options']) || strpos($body, 'UserCount=') !== false) {
                // Parse params
                // Simple parsing logic
            }
        } else {
            // Auto register if missing?
            $device = Device::create([
                'sn' => $sn,
                'ip_address' => $request->ip(),
                'last_activity' => date('Y-m-d H:i:s'),
                'alias' => 'Auto ' . $sn
            ]);
        }

        // ============================================
        // ATTLOG - Attendance Logs
        // ============================================
        if ($table == 'ATTLOG') {
            $body = $request->getContent();
            $lines = explode("\n", $body);
            $count = 0;
            
            foreach ($lines as $line) {
                if (empty(trim($line))) continue;
                
                // Format: ID\tTime\tStatus\tVerify
                // 1	2023-10-10 08:00:00	1	15
                $parts = preg_split('/\s+/', trim($line));
                if (count($parts) >= 2) {
                    $pin = $parts[0];
                    $time = $parts[1] . ' ' . ($parts[2] ?? '00:00:00'); // Check if date & time are split or joined? Usually TAB separated: ID<TAB>YYYY-MM-DD HH:MM:SS<TAB>...
                    
                    // Re-parse with TAB if possible
                    $tabParts = explode("\t", trim($line));
                    if (count($tabParts) >= 2) {
                        $pin = $tabParts[0];
                        $time = $tabParts[1];
                        $status = $tabParts[2] ?? 0;
                        $verify = $tabParts[3] ?? 0;
                    } else {
                        // Fallback simple space split
                        $pin = $parts[0];
                        // Assuming standard format YYYY-MM-DD HH:MM:SS which has a space
                        $time = $parts[1] . ' ' . $parts[2];
                        $status = $parts[3] ?? 0;
                        $verify = $parts[4] ?? 0;
                    }

                    // Map status to strings
                    $statusStr = 'check_in';
                    if ($status == 0) $statusStr = 'check_in'; // Check In
                    else if ($status == 1) $statusStr = 'check_out'; // Check Out
                    else if ($status == 4) $statusStr = 'overtime_in';
                    else if ($status == 5) $statusStr = 'overtime_out';

                    // Find Employee
                    $employee = Employee::where('nik', $pin)->first();
                    $employeeId = $employee ? $employee->id : null;

                    // Insert if not exists
                    // We check strict uniqueness: employee_id + timestamp
                    $exists = Attendance::where('employee_id', $employeeId)
                        ->where('timestamp', $time)
                        ->first();
                        
                    if (!$exists && $employeeId) {
                        Attendance::create([
                            'employee_id' => $employeeId,
                            'device_id' => $device->id,
                            'timestamp' => $time,
                            'status' => $statusStr,
                            'verification_mode' => $verify
                        ]);
                        $count++;
                    }
                }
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
                 if (empty(trim($line))) continue;
                 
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
                             foreach($subParts as $sp) {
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
                         
                         $employee = Employee::where('nik', $pin)->first();
                         if ($employee) {
                             $updates = [];
                             if ($name) $updates['first_name'] = $name;
                             $updates['device_privilege'] = $privilege;
                             $employee->update($updates);
                         } else {
                             Employee::create([
                                 'nik' => $pin,
                                 'first_name' => $name ?? 'Device User ' . $pin,
                                 'device_privilege' => $privilege,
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
        
        if (!$sn) return "Error";

        $allCommands = DeviceCommand::where('device_sn', $sn)->get();
        
        // Filter pending (trans_time is null or empty)
        $commands = [];
        foreach ($allCommands as $cmd) {
            if (empty($cmd->trans_time)) {
                $commands[] = $cmd;
            }
        }

        if (empty($commands)) return "OK";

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
