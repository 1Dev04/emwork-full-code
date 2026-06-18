<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PayrollService
{
    /**
     * คำนวณและบันทึก Payroll
     * แก้จุดที่ 1: Floating Point → ใช้ bcmath (ไม่เพี้ยน)
     * แก้จุดที่ 2: SQL Injection → Eloquent Parameterized Query
     * แก้จุดที่ 3: Race Condition → DB Transaction + lockForUpdate()
     */
    public function processPayroll(int $empId, string $baseSalary, string $otHours): string
    {
        // ── แก้จุดที่ 1: Floating Point ──────────────────────────────
        // ใช้ bcmath ทำงานกับ string-based decimal ไม่มี float error
        $scale = 2; // ทศนิยม 2 ตำแหน่ง (บาท)

        $sso     = bcmul($baseSalary, '0.05', $scale);
        $dailyRate  = bcdiv($baseSalary, '30', 10);
        $hourlyRate = bcdiv($dailyRate, '8', 10);
        $otRate     = bcmul($hourlyRate, '1.5', 10);
        $otPay      = bcmul($otHours, $otRate, $scale);
        $gross      = bcadd($baseSalary, $otPay, $scale);
        $net        = bcsub($gross, $sso, $scale);

        // ── แก้จุดที่ 2 & 3: SQL Injection + Race Condition ──────────
        DB::transaction(function () use ($empId, $net) {

            // lockForUpdate() → SELECT ... FOR UPDATE
            // ป้องกัน Race Condition: process อื่นต้องรอ lock คืน
            $employee = DB::table('salaries')
                ->where('emp_id', $empId)
                ->lockForUpdate()   // Row Lock
                ->first();

            if (!$employee) {
                throw new RuntimeException("Employee ID {$empId} not found");
            }

            // Parameterized Query → ป้องกัน SQL Injection ทันที
            DB::table('salaries')
                ->where('emp_id', $empId)   // Binding อัตโนมัติ
                ->increment('balance', (float) $net);
        });

        Log::info('[Payroll] Processed', [
            'emp_id' => $empId,
            'net'    => $net,
        ]);

        return $net;
    }
}