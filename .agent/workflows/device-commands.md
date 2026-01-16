---
description: Device command features based on Java pushdemo implementation
---

# Device Command Features (ADMS Push SDK)

## Available Device Commands

### Device Control Commands
| Command | Description | Endpoint |
|---------|-------------|----------|
| `INFO` | Get device information | POST /api/device-commands |
| `CHECK` | Check for new data / trigger sync | POST /api/device-commands/batch |
| `REBOOT` | Reboot the device | POST /api/device-commands/batch |
| `RELOAD OPTIONS` | Reload device configuration | POST /api/device-commands/batch |

### Data Operation Commands
| Command | Description | Endpoint |
|---------|-------------|----------|
| `SYNC` | Sync all users to device | POST /api/device-commands/sync |
| `CLEAR LOG` | Clear attendance logs on device | POST /api/device-commands/batch |
| `CLEAR PHOTO` | Clear attendance photos on device | POST /api/device-commands/batch |
| `CLEAR DATA` | Clear all data on device | POST /api/device-commands/batch |
| `LOG` | Request device to send logs | POST /api/device-commands/batch |

### Query Commands
| Command | Description | Endpoint |
|---------|-------------|----------|
| `QUERY ATTLOG` | Query attendance logs with date range | POST /api/device-commands/query-attlog |
| `QUERY ATTPHOTO` | Query attendance photos with date range | POST /api/device-commands/query-attphoto |
| `VERIFY ATTLOG` | Verify/proofread attendance logs | POST /api/device-commands/verify-attlog |

### Access Control Commands
| Command | Description | Endpoint |
|---------|-------------|----------|
| `AC_UNLOCK` | Unlock door | POST /api/device-commands/batch |
| `AC_UNALARM` | Cancel alarm | POST /api/device-commands/batch |

### Advanced Commands
| Command | Description | Endpoint |
|---------|-------------|----------|
| `SHELL {cmd}` | Execute shell command on device | POST /api/device-commands/batch |
| `SET OPTION {key=value}` | Set device parameter | POST /api/device-commands/batch |
| `GetFile {path}` | Download file from device | POST /api/device-commands/get-file |
| `PutFile` | Upload file to device | POST /api/device-commands/put-file |
| `ENROLL_FP` | Remote fingerprint enrollment | POST /api/device-commands/enroll-fp |

## API Examples

### Batch Command (Multiple Devices)
```bash
curl -X POST http://localhost:8080/api/device-commands/batch \
  -H "Content-Type: application/json" \
  -d '{
    "device_sns": ["ABC123", "DEF456"],
    "command": "REBOOT"
  }'
```

### Sync Users to Devices
```bash
curl -X POST http://localhost:8080/api/device-commands/sync \
  -H "Content-Type: application/json" \
  -d '{
    "device_sns": ["ABC123", "DEF456"]
  }'
```

### Query Attendance Logs
```bash
curl -X POST http://localhost:8080/api/device-commands/query-attlog \
  -H "Content-Type: application/json" \
  -d '{
    "device_sns": ["ABC123"],
    "start_time": "2026-01-01",
    "end_time": "2026-01-14"
  }'
```

### Upload User to Device
```bash
curl -X POST http://localhost:8080/api/device-commands/upload-user \
  -H "Content-Type: application/json" \
  -d '{
    "device_sn": "ABC123",
    "employee_id": 1
  }'
```

### Remote Fingerprint Enrollment
```bash
curl -X POST http://localhost:8080/api/device-commands/enroll-fp \
  -H "Content-Type: application/json" \
  -d '{
    "device_sn": "ABC123",
    "pin": "001",
    "finger_id": 0,
    "retry_times": 3,
    "overwrite": 0
  }'
```

### Shell Command
```bash
curl -X POST http://localhost:8080/api/device-commands/batch \
  -H "Content-Type: application/json" \
  -d '{
    "device_sns": ["ABC123"],
    "command": "SHELL",
    "params": {"cmd": "reboot"}
  }'
```

### Set Device Option
```bash
curl -X POST http://localhost:8080/api/device-commands/batch \
  -H "Content-Type: application/json" \
  -d '{
    "device_sns": ["ABC123"],
    "command": "SET OPTION",
    "params": {"option": "LockHeld=5"}
  }'
```

## Frontend Usage

The device list page (`/devices`) now includes:

### Row Actions (per device)
When clicking the menu button on each device row, you can:
- **Copy SN** - Copy device serial number
- **View Details** - Go to device detail page
- **Edit Device** - Edit device configuration
- **Sync All Users** - Upload all employees to this device
- **Upload Employees** - Select specific employees to upload
- **Get Info** - Request device information
- **Check/Sync** - Check for updates and sync
- **Reboot** - Reboot the device
- **Clear Attendance Log** - Clear logs on device
- **Clear Attendance Photo** - Clear photos on device
- **Unlock Door** - Unlock door access control
- **Delete Device** - Remove device

### Batch Actions (multiple devices)
When selecting multiple devices, a "Batch Actions" dropdown appears with:
- **Upload All Employees** - Sync all employees to selected devices
- **Sync All Users** - Same as upload all employees
- **Reboot** - Reboot all selected devices
- **Check/Sync** - Check and sync all selected devices
- **Get Info** - Get info from all selected devices
- **Clear Log** - Clear logs on all selected devices
- **Clear Photo** - Clear photos on all selected devices
- **Unlock Door** - Unlock doors on all selected devices

### Upload Employees Modal
The Upload Employees modal allows you to:
1. **Upload All Employees** - Quick button to sync all employees
2. **Select Specific Employees** - Check individual employees to upload
3. Shows employee name and NIK for easy identification

## Files Modified

- `backend/app/services/DeviceCommandService.php` - New service class with all device command methods
- `backend/app/core/Router.php` - New API endpoints for batch operations
- `frontend/app/composables/useApi.ts` - API functions for new endpoints
- `frontend/app/pages/devices/index.vue` - Enhanced UI with row actions, batch operations, and Upload Employees modal
