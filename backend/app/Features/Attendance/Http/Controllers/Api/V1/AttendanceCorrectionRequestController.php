<?php

namespace App\Features\Attendance\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Features\Attendance\Http\Requests\StoreCorrectionRequestRequest;
use App\Features\Attendance\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use Illuminate\Http\JsonResponse;

class AttendanceCorrectionRequestController extends BaseApiController
{
    /**
     * Employee requests correction for attendance
     * Marks attendance.needs_review = true and stores employee explanation
     */
    public function store(StoreCorrectionRequestRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $attendance = Attendance::findOrFail($validated['attendance_id']);

        if ($attendance->employee?->user_id !== $request->user()->id
            && ! $request->user()->hasAnyRole(['owner', 'admin', 'hr', 'payroll'])) {
            abort(403);
        }

        // Check if attendance is locked
        if ($attendance->is_locked) {
            return $this->forbiddenResponse('Attendance record is locked and cannot be modified');
        }

        // Update attendance with correction request
        $attendance->update([
            'needs_review' => true,
            'correction_reason' => $validated['reason'],
        ]);

        return $this->successResponse(
            new AttendanceResource($attendance->fresh(['employee.user'])),
            'Correction request submitted successfully'
        );
    }
}
