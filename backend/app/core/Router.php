<?php
// backend/app/core/Router.php

$uri = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];

// Helper to get JSON Body
function getJsonBody() {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

// Helper: Convert any data to array for JSON serialization (handles Model objects)
function toJSON($data) {
    if (is_array($data)) {
        return array_map('toJSON', $data);
    }
    if (is_object($data) && method_exists($data, 'toArray')) {
        return $data->toArray();
    }
    return $data;
}

// Helper for JSON response
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    return json_encode(toJSON($data));
}

// Parse URI
$path = parse_url($uri, PHP_URL_PATH);
if (strpos($path, '/api') === 0) {
    $path = substr($path, 4);
}

$query = parse_url($uri, PHP_URL_QUERY);
parse_str($query ?? '', $queryParams);

header('Content-Type: application/json');

// Load Models
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Device.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Attendance.php';
require_once __DIR__ . '/../models/Department.php';
require_once __DIR__ . '/../models/Position.php';
require_once __DIR__ . '/../models/DeviceCommand.php';
require_once __DIR__ . '/../models/BioTemplate.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../models/Role.php';

// --- Routes ---

// --- Routes ---

// ========== USERS (Access Management) ==========
if ($path === '/users' && $method === 'GET') {
    $userModel = new \App\Models\User();
    $users = $userModel->all();
    
    // Include role
    $roleModel = new \App\Models\Role();
    foreach ($users as $user) {
        unset($user->password); // Hide password
        if (!empty($user->role_id)) {
            $user->role = $roleModel->find($user->role_id);
        }
    }
    echo jsonResponse($users);
    exit;
}

if ($path === '/users' && $method === 'POST') {
    $data = getJsonBody();
    $userModel = new \App\Models\User();
    
    // Hash password if provided
    if (!empty($data['password'])) {
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
    }
    
    $check = $userModel->query()->where('email', $data['email'] ?? '')->first();
    if ($check) {
         echo jsonResponse(['message' => 'Email already exists'], 409);
         exit;
    }

    $user = $userModel->create($data);
    unset($user->password);
    echo jsonResponse($user, 201);
    exit;
}

if (preg_match('/^\/users\/(\d+)$/', $path, $matches) && $method === 'PUT') {
    $id = $matches[1];
    $data = getJsonBody();
    $userModel = new \App\Models\User();
    
    $user = $userModel->find($id);
    if ($user) {
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        } else {
            unset($data['password']); // Don't overwrite with empty
        }
        $user->update($data);
        unset($user->password);
        echo jsonResponse($user);
    } else {
         echo jsonResponse(['message' => 'User not found'], 404);
    }
    exit;
}

if (preg_match('/^\/users\/(\d+)$/', $path, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    $userModel = new \App\Models\User();
    $userModel->delete($id);
    echo jsonResponse(['message' => 'User deleted']);
    exit;
}

// ========== ROLES ==========
if ($path === '/roles' && $method === 'GET') {
    $roleModel = new \App\Models\Role();
    echo jsonResponse($roleModel->all());
    exit;
}

if ($path === '/roles' && $method === 'POST') {
    $data = getJsonBody();
    $roleModel = new \App\Models\Role();
    $role = $roleModel->create($data);
    echo jsonResponse($role, 201);
    exit;
}

if (preg_match('/^\/roles\/(\d+)$/', $path, $matches) && $method === 'PUT') {
    $id = $matches[1];
    $data = getJsonBody();
    $roleModel = new \App\Models\Role();
    
    $role = $roleModel->find($id);
    if ($role) {
        $role->update($data);
        echo jsonResponse($role);
    }
    exit;
}

if (preg_match('/^\/roles\/(\d+)$/', $path, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    $roleModel = new \App\Models\Role();
    $roleModel->delete($id);
    echo jsonResponse(['message' => 'Role deleted']);
    exit;
}


// AUTH
if ($path === '/auth/register' && $method === 'POST') {
    require_once __DIR__ . '/../controllers/AuthController.php';
    $controller = new \App\Http\Controllers\AuthController();
    echo $controller->register(getJsonBody());
    exit;
}

if ($path === '/auth/login' && $method === 'POST') {
    require_once __DIR__ . '/../controllers/AuthController.php';
    $controller = new \App\Http\Controllers\AuthController();
    echo $controller->login(getJsonBody());
    exit;
}

// DASHBOARD STATS
if ($path === '/dashboard/stats' && $method === 'GET') {
    $deviceModel = new \App\Models\Device();
    $employeeModel = new \App\Models\Employee();
    $attendanceModel = new \App\Models\Attendance();
    
    $devices = $deviceModel->all();
    $totalDevices = count($devices);
    
    // Count online devices (last activity within 5 minutes)
    $onlineDevices = 0;
    $now = time();
    foreach ($devices as $device) {
        if (!empty($device->last_activity)) {
            $lastActivity = strtotime($device->last_activity);
            if (($now - $lastActivity) < 300) { // 5 minutes
                $onlineDevices++;
            }
        }
    }
    
    $employees = $employeeModel->all();
    $totalEmployees = count($employees);
    
    // Today's attendance
    $today = date('Y-m-d');
    $attendances = $attendanceModel->where('DATE(timestamp)', $today)->get();
    $attendanceToday = count($attendances);
    
    echo jsonResponse([
        'total_devices' => $totalDevices,
        'online_devices' => $onlineDevices,
        'total_employees' => $totalEmployees,
        'attendance_today' => $attendanceToday
    ]);
    exit;
}

// ========== DEVICES ==========
if ($path === '/devices' && $method === 'GET') {
    $deviceModel = new \App\Models\Device();
    $devices = $deviceModel->all();
    
    // Include department relation if available
    $departmentModel = new \App\Models\Department();
    foreach ($devices as $device) {
        if (!empty($device->department_id)) {
            $device->department = $departmentModel->find($device->department_id);
        }
    }
    
    echo jsonResponse($devices);
    exit;
}

if (preg_match('/^\/devices\/(\d+)$/', $path, $matches) && $method === 'GET') {
    $id = $matches[1];
    $deviceModel = new \App\Models\Device();
    $device = $deviceModel->find($id);
    
    if ($device) {
        echo jsonResponse($device);
    } else {
        echo jsonResponse(['message' => 'Device not found'], 404);
    }
    exit;
}

if ($path === '/devices' && $method === 'POST') {
    $data = getJsonBody();
    $deviceModel = new \App\Models\Device();
    
    $device = $deviceModel->create($data);
    echo jsonResponse($device, 201);
    exit;
}

if (preg_match('/^\/devices\/(\d+)$/', $path, $matches) && $method === 'PUT') {
    $id = $matches[1];
    $data = getJsonBody();
    $deviceModel = new \App\Models\Device();
    
    // For update, we need instant
    $device = $deviceModel->find($id);
    if ($device) {
        $device->update($data);
        echo jsonResponse($device);
    } else {
         echo jsonResponse(['message' => 'Device not found'], 404);
    }
    exit;
}

if (preg_match('/^\/devices\/(\d+)$/', $path, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    $deviceModel = new \App\Models\Device();
    
    $deviceModel->delete($id);
    echo jsonResponse(['message' => 'Device deleted']);
    exit;
}

// ========== EMPLOYEES ==========
if ($path === '/employees' && $method === 'GET') {
    $employeeModel = new \App\Models\Employee();
    $employees = $employeeModel->all();
    
    // Include position relation
    $positionModel = new \App\Models\Position();
    foreach ($employees as $employee) {
        if (!empty($employee->position_id)) {
            $employee->position = $positionModel->find($employee->position_id);
        }
    }
    
    echo jsonResponse($employees);
    exit;
}

if (preg_match('/^\/employees\/(\d+)$/', $path, $matches) && $method === 'GET') {
    $id = $matches[1];
    $employeeModel = new \App\Models\Employee();
    $employee = $employeeModel->find($id);
    
    if ($employee) {
        $positionModel = new \App\Models\Position();
        if (!empty($employee->position_id)) {
            $employee->position = $positionModel->find($employee->position_id);
        }
        echo jsonResponse($employee);
    } else {
        echo jsonResponse(['message' => 'Employee not found'], 404);
    }
    exit;
}

if ($path === '/employees' && $method === 'POST') {
    $data = getJsonBody();
    $employeeModel = new \App\Models\Employee();
    
    $employee = $employeeModel->create($data);
    echo jsonResponse($employee, 201);
    exit;
}

if (preg_match('/^\/employees\/(\d+)$/', $path, $matches) && $method === 'PUT') {
    $id = $matches[1];
    $data = getJsonBody();
    $employeeModel = new \App\Models\Employee();
    
    $employee = $employeeModel->find($id);
    if ($employee) {
        $employee->update($data);
        echo jsonResponse($employee);
    } else {
        echo jsonResponse(['message' => 'Employee not found'], 404);
    }
    exit;
}

if (preg_match('/^\/employees\/(\d+)$/', $path, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    $employeeModel = new \App\Models\Employee();
    
    $employeeModel->delete($id);
    echo jsonResponse(['message' => 'Employee deleted']);
    exit;
}

// ========== DEPARTMENTS ==========
if ($path === '/departments' && $method === 'GET') {
    $departmentModel = new \App\Models\Department();
    $departments = $departmentModel->all();
    
    // Include parent and device count
    $departmentModelHelper = new \App\Models\Department();
    $deviceModel = new \App\Models\Device();
    
    foreach ($departments as $department) {
        if (!empty($department->parent_id)) {
            $department->parent = $departmentModelHelper->find($department->parent_id);
        }
        // Count devices (approximate, since we don't have proper relationship object collection yet)
        $devs = $deviceModel->where('department_id', $department->id)->get();
        $department->devices = toJSON($devs); // Serialize now or let jsonResponse handle it
    }
    
    echo jsonResponse($departments);
    exit;
}

if (preg_match('/^\/departments\/(\d+)$/', $path, $matches) && $method === 'GET') {
    $id = $matches[1];
    $departmentModel = new \App\Models\Department();
    $department = $departmentModel->find($id);
    
    if ($department) {
        echo jsonResponse($department);
    } else {
        echo jsonResponse(['message' => 'Department not found'], 404);
    }
    exit;
}

if ($path === '/departments' && $method === 'POST') {
    $data = getJsonBody();
    $departmentModel = new \App\Models\Department();
    
    $department = $departmentModel->create($data);
    echo jsonResponse($department, 201);
    exit;
}

if (preg_match('/^\/departments\/(\d+)$/', $path, $matches) && $method === 'PUT') {
    $id = $matches[1];
    $data = getJsonBody();
    $departmentModel = new \App\Models\Department();
    
    $department = $departmentModel->find($id);
    if ($department) {
        $department->update($data);
        echo jsonResponse($department);
    }
    exit;
}

if (preg_match('/^\/departments\/(\d+)$/', $path, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    $departmentModel = new \App\Models\Department();
    
    $departmentModel->delete($id);
    echo jsonResponse(['message' => 'Department deleted']);
    exit;
}

// ========== POSITIONS ==========
if ($path === '/positions' && $method === 'GET') {
    $positionModel = new \App\Models\Position();
    $positions = $positionModel->all();
    
    // Include employee count
    $employeeModel = new \App\Models\Employee();
    foreach ($positions as $position) {
         $emps = $employeeModel->where('position_id', $position->id)->get();
         $position->employees = toJSON($emps);
    }
    
    echo jsonResponse($positions);
    exit;
}

if (preg_match('/^\/positions\/(\d+)$/', $path, $matches) && $method === 'GET') {
    $id = $matches[1];
    $positionModel = new \App\Models\Position();
    $position = $positionModel->find($id);
    
    if ($position) {
        echo jsonResponse($position);
    } else {
        echo jsonResponse(['message' => 'Position not found'], 404);
    }
    exit;
}

if ($path === '/positions' && $method === 'POST') {
    $data = getJsonBody();
    $positionModel = new \App\Models\Position();
    
    $position = $positionModel->create($data);
    echo jsonResponse($position, 201);
    exit;
}

if (preg_match('/^\/positions\/(\d+)$/', $path, $matches) && $method === 'PUT') {
    $id = $matches[1];
    $data = getJsonBody();
    $positionModel = new \App\Models\Position();
    
    $position = $positionModel->find($id);
    if ($position) {
        $position->update($data);
        echo jsonResponse($position);
    }
    exit;
}

if (preg_match('/^\/positions\/(\d+)$/', $path, $matches) && $method === 'DELETE') {
    $id = $matches[1];
    $positionModel = new \App\Models\Position();
    
    $positionModel->delete($id);
    echo jsonResponse(['message' => 'Position deleted']);
    exit;
}

// ========== ATTENDANCES ==========
if ($path === '/attendances' && $method === 'GET') {
    $query = \App\Models\Attendance::query();
    $employeeModel = new \App\Models\Employee();
    
    // Filter by date if provided
    if (!empty($queryParams['date_from']) && !empty($queryParams['date_to'])) {
        $query->where('timestamp', $queryParams['date_from'] . ' 00:00:00', '>=');
        $query->where('timestamp', $queryParams['date_to'] . ' 23:59:59', '<=');
    }
    
    // Filter by employee_id
    if (!empty($queryParams['employee_id'])) {
        $query->where('employee_id', $queryParams['employee_id']);
    }
    
    // Sort
    $query->orderBy('timestamp', 'DESC');
    
    // Limit results
    $perPage = !empty($queryParams['per_page']) ? (int)$queryParams['per_page'] : 100;
    $query->limit($perPage);
    
    $attendances = $query->get();
    
    // Include employee relation
    foreach ($attendances as $attendance) {
        if (!empty($attendance->employee_id)) {
            $attendance->employee = $employeeModel->find($attendance->employee_id);
        }
    }
    
    echo jsonResponse($attendances);
    exit;
}

if (preg_match('/^\/attendances\/(\d+)$/', $path, $matches) && $method === 'GET') {
    $id = $matches[1];
    $attendanceModel = new \App\Models\Attendance();
    $attendance = $attendanceModel->find($id);
    
    if ($attendance) {
        $employeeModel = new \App\Models\Employee();
        if (!empty($attendance->employee_id)) {
            $attendance->employee = $employeeModel->find($attendance->employee_id);
        }
        echo jsonResponse($attendance);
    } else {
        echo jsonResponse(['message' => 'Attendance not found'], 404);
    }
    exit;
}

// ========== DEVICE COMMANDS ==========
if ($path === '/device-commands' && $method === 'GET') {
    $query = \App\Models\DeviceCommand::query();
    
    // Filter by device_sn
    if (!empty($queryParams['device_sn'])) {
        $query->where('device_sn', $queryParams['device_sn']);
    }
    
    $commands = $query->orderBy('created_at', 'DESC')->get();
    
    // Filter by status (pending = trans_time is null)
    if (!empty($queryParams['status'])) {
        $commands = array_filter($commands, function($cmd) use ($queryParams) {
            if ($queryParams['status'] === 'pending') {
                return empty($cmd->trans_time);
            } else {
                return !empty($cmd->trans_time);
            }
        });
    }
    
    echo jsonResponse(array_values($commands));
    exit;
}

if ($path === '/device-commands' && $method === 'POST') {
    $data = getJsonBody();
    $commandModel = new \App\Models\DeviceCommand();
    
    $command = $commandModel->create([
        'device_sn' => $data['device_sn'] ?? '',
        'content' => $data['content'] ?? '',
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    echo jsonResponse($command, 201);
    exit;
}

// ========== AUDIT LOGS ==========
if ($path === '/audit-logs' && $method === 'GET') {
    $query = \App\Models\AuditLog::query();
    
    // Filter by module
    if (!empty($queryParams['module'])) {
        $query->where('module', $queryParams['module']);
    }
    
    // Filter by date
    if (!empty($queryParams['date_from']) && !empty($queryParams['date_to'])) {
        $query->where('event_time', $queryParams['date_from'] . ' 00:00:00', '>=');
        $query->where('event_time', $queryParams['date_to'] . ' 23:59:59', '<=');
    }
    
    // Sort
    $query->orderBy('event_time', 'DESC');
    $query->limit(200);
    
    $logs = $query->get();
    
    echo jsonResponse($logs);
    exit;
}

// ADMS / DEVICES (ZK Protocol)
if (strpos($path, '/iclock/cdata') === 0 || strpos($path, '/iclock/getrequest') === 0 || strpos($path, '/iclock/devicecmd') === 0 || strpos($path, '/iclock/registry') === 0 ) {
     require_once __DIR__ . '/../controllers/AdmsController.php';
     $controller = new \App\Http\Controllers\AdmsController();
     
     // Route specific ADMS methods
     if (strpos($path, 'getrequest') !== false) {
         echo $controller->getrequest();
     } elseif (strpos($path, 'devicecmd') !== false) {
         echo $controller->devicecmd();
     } elseif (strpos($path, 'registry') !== false) {
         echo $controller->registry();
     } else {
         echo $controller->cdata();
     }
     exit;
}


// 404
http_response_code(404);
echo json_encode(['message' => 'Endpoint not found', 'path' => $path]);
