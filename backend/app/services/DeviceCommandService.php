<?php
/**
 * Device Command Service
 * Based on Java pushdemo's DeviceCommandManager and DevCmdUtil
 * 
 * This service provides methods to create device commands similar to the Java implementation.
 */

namespace App\Services;

require_once __DIR__ . '/../models/DeviceCommand.php';
require_once __DIR__ . '/../models/Device.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/BioTemplate.php';

use App\Models\DeviceCommand;
use App\Models\Device;
use App\Models\Employee;
use App\Models\BioTemplate;

class DeviceCommandService
{
    /**
     * Device Commands Constants (from Java Constants.java)
     */
    const CMD_CHECK = 'CHECK';
    const CMD_REBOOT = 'REBOOT';
    const CMD_INFO = 'INFO';
    const CMD_CLEAR_DATA = 'CLEAR DATA';
    const CMD_CLEAR_LOG = 'CLEAR LOG';
    const CMD_CLEAR_PHOTO = 'CLEAR PHOTO';
    const CMD_LOG = 'LOG';
    const CMD_AC_UNLOCK = 'AC_UNLOCK';
    const CMD_AC_UNALARM = 'AC_UNALARM';
    const CMD_RELOAD_OPTIONS = 'RELOAD OPTIONS';

    // Templates
    const CMD_SHELL = 'SHELL %s';
    const CMD_SET_OPTION = 'SET OPTION %s';
    const CMD_DATA_UPDATE_USERINFO = 'DATA UPDATE USERINFO PIN=%s	Name=%s	Pri=%s	Passwd=%s	Card=%s	Grp=%s	TZ=%s	Category=%s';
    const CMD_DATA_DELETE_USERINFO = 'DATA DELETE USERINFO PIN=%s';
    const CMD_DATA_UPDATE_FINGER = 'DATA UPDATE FINGERTMP PIN=%s	FID=%s	Size=%s	Valid=%s	TMP=%s';
    const CMD_DATA_UPDATE_FACE = 'DATA UPDATE FACE PIN=%s	FID=%s	Size=%s	Valid=%s	TMP=%s';
    const CMD_DATA_UPDATE_USERPIC = 'DATA UPDATE USERPIC PIN=%s	Size=%s	Content=%s';
    const CMD_DATA_UPDATE_BIOPHOTO = 'DATA UPDATE BIOPHOTO PIN=%s	Type=%s	Size=%s	Content=%s';
    const CMD_DATA_DELETE_FINGER = 'DATA DELETE FINGERTMP PIN=%s	FID=%s';
    const CMD_DATA_DELETE_FACE = 'DATA DELETE FACE PIN=%s	FID=%s';
    const CMD_DATA_DELETE_USERPIC = 'DATA DELETE USERPIC PIN=%s';
    const CMD_DATA_QUERY_ATTLOG = 'DATA QUERY ATTLOG StartTime=%s	EndTime=%s';
    const CMD_DATA_QUERY_ATTPHOTO = 'DATA QUERY ATTPHOTO StartTime=%s	EndTime=%s';
    const CMD_DATA_QUERY_USERINFO = 'DATA QUERY USERINFO PIN=%s';
    const CMD_DATA_QUERY_FINGERTMP = 'DATA QUERY FINGERTMP PIN=%s	FID=%s';
    const CMD_DATA_QUERY_FINGERTMP_ALL = 'DATA QUERY FINGERTMP PIN=%s';
    const CMD_ENROLL_FP = 'ENROLL_FP PIN=%s	FID=%s	RETRY=%s	OVERWRITE=%s';
    const CMD_GET_FILE = 'GetFile %s';
    const CMD_PUT_FILE = 'PutFile %s	%s';
    const CMD_VERIFY_SUM_ATTLOG = 'VERIFY SUM ATTLOG StartTime=%s	EndTime=%s';
    const CMD_CLEAR_USERINFO = 'CLEAR ALL USERINFO';

    private $commandModel;
    private $deviceModel;
    private $employeeModel;

    public function __construct()
    {
        $this->commandModel = new DeviceCommand();
        $this->deviceModel = new Device();
        $this->employeeModel = new Employee();
    }

    /**
     * Create a new command for a device
     */
    private function createCommand(string $deviceSn, string $content): DeviceCommand
    {
        return $this->commandModel->create([
            'device_sn' => $deviceSn,
            'content' => $content,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Create INFO command - Get device information
     */
    public function createInfoCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_INFO);
    }

    /**
     * Create CHECK command - Check for new data/sync
     * @param bool $clearStamp Whether to reset device timestamps
     */
    public function createCheckCommand(string $deviceSn, bool $clearStamp = false): DeviceCommand
    {
        if ($clearStamp) {
            // Reset stamps in device record
            $device = Device::query()->where('sn', $deviceSn)->first();
            if ($device) {
                $device->update([
                    'log_stamp' => '0',
                    'op_stamp' => '0',
                    'photo_stamp' => '0'
                ]);
            }
        }
        return $this->createCommand($deviceSn, self::CMD_CHECK);
    }

    /**
     * Create REBOOT command
     */
    public function createRebootCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_REBOOT);
    }

    /**
     * Create batch REBOOT commands for multiple devices
     */
    public function createRebootCommandBatch(array $deviceSns): array
    {
        $commands = [];
        foreach ($deviceSns as $sn) {
            $commands[] = $this->createRebootCommand($sn);
        }
        return $commands;
    }

    /**
     * Create CLEAR DATA command - Clear all data on device
     */
    public function createClearDataCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_CLEAR_DATA);
    }

    /**
     * Create CLEAR LOG command - Clear attendance logs on device
     */
    public function createClearLogCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_CLEAR_LOG);
    }

    /**
     * Create batch CLEAR LOG commands
     */
    public function createClearLogCommandBatch(array $deviceSns): array
    {
        $commands = [];
        foreach ($deviceSns as $sn) {
            $commands[] = $this->createClearLogCommand($sn);
        }
        return $commands;
    }

    /**
     * Create CLEAR PHOTO command - Clear attendance photos on device
     */
    public function createClearPhotoCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_CLEAR_PHOTO);
    }

    /**
     * Create LOG command - Request device to send logs
     */
    public function createLogCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_LOG);
    }

    /**
     * Create batch LOG commands
     */
    public function createLogCommandBatch(array $deviceSns): array
    {
        $commands = [];
        foreach ($deviceSns as $sn) {
            $commands[] = $this->createLogCommand($sn);
        }
        return $commands;
    }

    /**
     * Create AC_UNLOCK command - Unlock door
     */
    public function createUnlockCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_AC_UNLOCK);
    }

    /**
     * Create batch UNLOCK commands
     */
    public function createUnlockCommandBatch(array $deviceSns): array
    {
        $commands = [];
        foreach ($deviceSns as $sn) {
            $commands[] = $this->createUnlockCommand($sn);
        }
        return $commands;
    }

    /**
     * Create AC_UNALARM command - Cancel alarm
     */
    public function createUnalarmCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_AC_UNALARM);
    }

    /**
     * Create RELOAD OPTIONS command - Refresh device parameters
     */
    public function createReloadOptionsCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_RELOAD_OPTIONS);
    }

    /**
     * Create batch RELOAD OPTIONS commands
     */
    public function createReloadOptionsCommandBatch(array $deviceSns): array
    {
        $commands = [];
        foreach ($deviceSns as $sn) {
            $commands[] = $this->createReloadOptionsCommand($sn);
        }
        return $commands;
    }

    /**
     * Create SHELL command - Execute shell command on device
     */
    public function createShellCommand(string $deviceSn, string $shellCmd): DeviceCommand
    {
        $content = sprintf(self::CMD_SHELL, $shellCmd);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create batch SHELL commands
     */
    public function createShellCommandBatch(array $deviceSns, string $shellCmd): array
    {
        $commands = [];
        foreach ($deviceSns as $sn) {
            $commands[] = $this->createShellCommand($sn, $shellCmd);
        }
        return $commands;
    }

    /**
     * Create SET OPTION command - Set device parameter
     * @param string $option Format: key=value
     */
    public function createSetOptionCommand(string $deviceSn, string $option): DeviceCommand
    {
        $content = sprintf(self::CMD_SET_OPTION, $option);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create batch SET OPTION commands
     */
    public function createSetOptionCommandBatch(array $deviceSns, string $option): array
    {
        $commands = [];
        foreach ($deviceSns as $sn) {
            $commands[] = $this->createSetOptionCommand($sn, $option);
        }
        return $commands;
    }

    /**
     * Create UPDATE USERINFO command
     */
    public function createUpdateUserInfoCommand(string $deviceSn, array $userData): DeviceCommand
    {
        $content = sprintf(
            self::CMD_DATA_UPDATE_USERINFO,
            $userData['pin'] ?? '',
            $userData['name'] ?? '',
            $userData['privilege'] ?? '0',
            $userData['password'] ?? '',
            $userData['card'] ?? '',
            $userData['group'] ?? '1',
            $userData['tz'] ?? '',
            $userData['category'] ?? ''
        );
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create DELETE USERINFO command
     */
    public function createDeleteUserInfoCommand(string $deviceSn, string $pin): DeviceCommand
    {
        $content = sprintf(self::CMD_DATA_DELETE_USERINFO, $pin);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create UPDATE FINGERTMP command
     */
    public function createUpdateFingerCommand(string $deviceSn, array $templateData): DeviceCommand
    {
        $content = sprintf(
            self::CMD_DATA_UPDATE_FINGER,
            $templateData['pin'] ?? '',
            $templateData['fid'] ?? '0',
            $templateData['size'] ?? '0',
            $templateData['valid'] ?? '1',
            $templateData['tmp'] ?? ''
        );
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create DELETE FINGERTMP command
     */
    public function createDeleteFingerCommand(string $deviceSn, string $pin, string $fid): DeviceCommand
    {
        $content = sprintf(self::CMD_DATA_DELETE_FINGER, $pin, $fid);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create UPDATE FACE command
     */
    public function createUpdateFaceCommand(string $deviceSn, array $templateData): DeviceCommand
    {
        $content = sprintf(
            self::CMD_DATA_UPDATE_FACE,
            $templateData['pin'] ?? '',
            $templateData['fid'] ?? '0',
            $templateData['size'] ?? '0',
            $templateData['valid'] ?? '1',
            $templateData['tmp'] ?? ''
        );
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create DELETE FACE command
     */
    public function createDeleteFaceCommand(string $deviceSn, string $pin, string $fid): DeviceCommand
    {
        $content = sprintf(self::CMD_DATA_DELETE_FACE, $pin, $fid);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create UPDATE USERPIC command
     */
    public function createUpdateUserPicCommand(string $deviceSn, string $pin, int $size, string $content): DeviceCommand
    {
        $cmdContent = sprintf(self::CMD_DATA_UPDATE_USERPIC, $pin, $size, $content);
        return $this->createCommand($deviceSn, $cmdContent);
    }

    /**
     * Create DELETE USERPIC command
     */
    public function createDeleteUserPicCommand(string $deviceSn, string $pin): DeviceCommand
    {
        $content = sprintf(self::CMD_DATA_DELETE_USERPIC, $pin);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create QUERY ATTLOG command - Query attendance logs from device
     */
    public function createQueryAttLogCommand(string $deviceSn, string $startTime, string $endTime): DeviceCommand
    {
        $content = sprintf(self::CMD_DATA_QUERY_ATTLOG, $startTime, $endTime);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create batch QUERY ATTLOG commands
     */
    public function createQueryAttLogCommandBatch(array $deviceSns, string $startTime, string $endTime): array
    {
        $commands = [];
        foreach ($deviceSns as $sn) {
            $commands[] = $this->createQueryAttLogCommand($sn, $startTime, $endTime);
        }
        return $commands;
    }

    /**
     * Create QUERY ATTPHOTO command - Query attendance photos from device
     */
    public function createQueryAttPhotoCommand(string $deviceSn, string $startTime, string $endTime): DeviceCommand
    {
        $content = sprintf(self::CMD_DATA_QUERY_ATTPHOTO, $startTime, $endTime);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create QUERY USERINFO command
     */
    public function createQueryUserInfoCommand(string $deviceSn, string $pin): DeviceCommand
    {
        $content = sprintf(self::CMD_DATA_QUERY_USERINFO, $pin);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create QUERY FINGERTMP command
     */
    public function createQueryFingerTmpCommand(string $deviceSn, string $pin, ?string $fid = null): DeviceCommand
    {
        if ($fid === null) {
            $content = sprintf(self::CMD_DATA_QUERY_FINGERTMP_ALL, $pin);
        } else {
            $content = sprintf(self::CMD_DATA_QUERY_FINGERTMP, $pin, $fid);
        }
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create ENROLL_FP command - Remote fingerprint enrollment
     */
    public function createEnrollFpCommand(
        string $deviceSn,
        string $pin,
        int $fingerId = 0,
        int $retryTimes = 3,
        int $overwrite = 0
    ): DeviceCommand {
        $content = sprintf(self::CMD_ENROLL_FP, $pin, $fingerId, $retryTimes, $overwrite);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create GetFile command - Download file from device
     */
    public function createGetFileCommand(string $deviceSn, string $filePath): DeviceCommand
    {
        $content = sprintf(self::CMD_GET_FILE, $filePath);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create PutFile command - Upload file to device
     */
    public function createPutFileCommand(string $deviceSn, string $srcFile, string $destFile): DeviceCommand
    {
        $content = sprintf(self::CMD_PUT_FILE, $srcFile, $destFile);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create VERIFY SUM ATTLOG command - Auto check attendance records
     */
    public function createVerifyAttLogCommand(string $deviceSn, string $startTime, string $endTime): DeviceCommand
    {
        $content = sprintf(self::CMD_VERIFY_SUM_ATTLOG, $startTime, $endTime);
        return $this->createCommand($deviceSn, $content);
    }

    /**
     * Create CLEAR ALL USERINFO command
     */
    public function createClearUserInfoCommand(string $deviceSn): DeviceCommand
    {
        return $this->createCommand($deviceSn, self::CMD_CLEAR_USERINFO);
    }

    /**
     * Sync all user data to device
     * This replicates Java's syncDevice method
     */
    public function syncDevice(string $deviceSn): array
    {
        $commands = [];

        // First clear user info on device
        $commands[] = $this->createClearUserInfoCommand($deviceSn);

        // Get active employees and send UPDATE commands
        $employees = $this->employeeModel->where('is_active', 1)->get();
        foreach ($employees as $employee) {
            // Create user info command
            $commands[] = $this->createUpdateUserInfoCommand($deviceSn, [
                'pin' => $employee->nik ?? $employee->id,
                'name' => $employee->first_name . ' ' . ($employee->last_name ?? ''),
                'privilege' => $employee->device_privilege ?? 0,
                'password' => '',
                'card' => $employee->card_no ?? '',
                'group' => '1',
                'tz' => '',
                'category' => ''
            ]);

            // Get biometric templates for this employee
            $bioTemplates = BioTemplate::query()
                ->where('employee_nik', $employee->nik)
                ->get();

            foreach ($bioTemplates as $template) {
                if ($template->type == 1) { // Fingerprint
                    $commands[] = $this->createUpdateFingerCommand($deviceSn, [
                        'pin' => $employee->nik ?? $employee->id,
                        'fid' => $template->no,
                        'size' => strlen($template->template),
                        'valid' => $template->valid ?? 1,
                        'tmp' => $template->template
                    ]);
                } elseif ($template->type == 2) { // Face
                    $commands[] = $this->createUpdateFaceCommand($deviceSn, [
                        'pin' => $employee->nik ?? $employee->id,
                        'fid' => $template->no,
                        'size' => strlen($template->template),
                        'valid' => $template->valid ?? 1,
                        'tmp' => $template->template
                    ]);
                }
            }
        }

        return $commands;
    }

    /**
     * Sync batch devices
     */
    public function syncDeviceBatch(array $deviceSns): array
    {
        $allCommands = [];
        foreach ($deviceSns as $sn) {
            $allCommands = array_merge($allCommands, $this->syncDevice($sn));
        }
        return $allCommands;
    }

    /**
     * Upload employee to specific device
     */
    public function uploadEmployeeToDevice(string $deviceSn, int $employeeId): array
    {
        $commands = [];
        $employee = $this->employeeModel->find($employeeId);

        if (!$employee) {
            return $commands;
        }

        // Create user info command
        $commands[] = $this->createUpdateUserInfoCommand($deviceSn, [
            'pin' => $employee->nik ?? $employee->id,
            'name' => $employee->first_name . ' ' . ($employee->last_name ?? ''),
            'privilege' => $employee->device_privilege ?? 0,
            'password' => '',
            'card' => $employee->card_no ?? '',
            'group' => '1',
            'tz' => '',
            'category' => ''
        ]);

        // Get biometric templates
        $bioTemplates = BioTemplate::query()
            ->where('employee_nik', $employee->nik)
            ->get();

        foreach ($bioTemplates as $template) {
            if ($template->type == 1) { // Fingerprint
                $commands[] = $this->createUpdateFingerCommand($deviceSn, [
                    'pin' => $employee->nik ?? $employee->id,
                    'fid' => $template->no,
                    'size' => strlen($template->template),
                    'valid' => $template->valid ?? 1,
                    'tmp' => $template->template
                ]);
            } elseif ($template->type == 2) { // Face
                $commands[] = $this->createUpdateFaceCommand($deviceSn, [
                    'pin' => $employee->nik ?? $employee->id,
                    'fid' => $template->no,
                    'size' => strlen($template->template),
                    'valid' => $template->valid ?? 1,
                    'tmp' => $template->template
                ]);
            }
        }

        return $commands;
    }

    /**
     * Delete executed commands (commands with return value)
     */
    public function deleteExecutedCommands(): int
    {
        // This would need raw SQL support - simplified version
        $commands = DeviceCommand::query()->get();
        $deleted = 0;

        foreach ($commands as $cmd) {
            if (!empty($cmd->trans_time) || !empty($cmd->return_value)) {
                DeviceCommand::query()->where('id', $cmd->id)->delete();
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Get pending commands for a device
     */
    public function getPendingCommands(string $deviceSn): array
    {
        $commands = DeviceCommand::query()
            ->where('device_sn', $deviceSn)
            ->orderBy('created_at', 'ASC')
            ->get();

        // Filter pending (trans_time is null)
        return array_filter($commands, function ($cmd) {
            return empty($cmd->trans_time);
        });
    }
}
